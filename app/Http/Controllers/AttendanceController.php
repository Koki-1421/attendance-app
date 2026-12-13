<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceCorrectionRequest;
use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceController extends Controller
{
    /**
     * 当日の勤怠状況と打刻画面を表示する。
     *
     * @return View 勤怠打刻画面
     */
    public function index(): View
    {
        $user = Auth::user();

        $attendance = AttendanceRecord::with('breaks')
            ->where('user_id', $user->id)
            ->whereDate('date', today())
            ->first();

        if (! $attendance) {
            $status = '勤務外';
        } elseif ($attendance->clock_out !== null) {
            $status = '退勤済';
        } elseif ($attendance->breaks->contains(function ($break) {
            return $break->break_out === null;
        })) {
            $status = '休憩中';
        } else {
            $status = '出勤中';
        }

        $user->attendance_status = $status;

        $formattedDate = now()->locale('ja')->isoFormat('YYYY年M月D日(ddd)');
        $formattedTime = now()->format('H:i');

        return view('user.attendance-register', compact(
            'user',
            'formattedDate',
            'formattedTime'
        ));
    }

    /**
     * 出勤・退勤・休憩開始・休憩終了の打刻処理を行う。
     *
     * @param  Request  $request  打刻操作を含むリクエスト
     * @return RedirectResponse 勤怠打刻画面へのリダイレクト
     */
    public function store(Request $request): RedirectResponse
    {
        $user = Auth::user();
        $action = $request->input('action');

        // 今日の勤怠記録を取得
        $attendance = AttendanceRecord::where('user_id', $user->id)
            ->whereDate('date', today())
            ->first();

        // 出勤処理
        if ($action === 'clock_in') {
            if (! $attendance) {
                AttendanceRecord::create([
                    'user_id' => $user->id,
                    'date' => today()->toDateString(),
                    'clock_in' => now(),
                ]);
            }

            return redirect()->route('attendance.index');
        }

        // 勤怠記録がない、または退勤済みなら処理しない
        if (! $attendance || $attendance->clock_out !== null) {
            return redirect()->route('attendance.index');
        }

        // 終了していない休憩を取得
        $activeBreak = $attendance->breaks()
            ->whereNull('break_out')
            ->first();

        // 退勤処理
        if ($action === 'clock_out') {
            // 休憩中は退勤できない
            if (! $activeBreak) {
                $attendance->update([
                    'clock_out' => now(),
                ]);
            }
        }

        // 休憩開始処理
        if ($action === 'break_in') {
            // すでに休憩中なら新しい休憩を作らない
            if (! $activeBreak) {
                $attendance->breaks()->create([
                    'break_in' => now(),
                ]);
            }
        }

        // 休憩終了処理
        if ($action === 'break_out') {
            // 休憩中の場合だけ終了時刻を更新
            if ($activeBreak) {
                $activeBreak->update([
                    'break_out' => now(),
                ]);
            }
        }

        return redirect()->route('attendance.index');
    }

    /**
     * ログインユーザーの月次勤怠一覧を表示する。
     *
     * @param  Request  $request  表示対象月を含むリクエスト
     * @return View 月次勤怠一覧画面
     */
    public function list(Request $request): View
    {
        $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        $date = $request->filled('date')
            ? Carbon::parse($request->input('date'))->startOfMonth()
            : now()->startOfMonth();

        $previousMonth = $date->copy()
            ->subMonth()
            ->format('Y-m-d');

        $nextMonth = $date->copy()
            ->addMonth()
            ->format('Y-m-d');

        $user = Auth::user();

        $attendanceRecords = AttendanceRecord::with('breaks')
            ->where('user_id', $user->id)
            ->whereBetween('date', [
                $date->copy()->startOfMonth()->toDateString(),
                $date->copy()->endOfMonth()->toDateString(),
            ])
            ->orderBy('date')
            ->get();

        $attendanceRecords = $attendanceRecords->keyBy(function ($record) {
            return $record->date->format('Y-m-d');
        });

        $formattedAttendanceRecords = [];

        for ($day = 1; $day <= $date->daysInMonth; $day++) {
            $currentDate = $date->copy()->day($day);

            $attendanceRecord = $attendanceRecords->get(
                $currentDate->format('Y-m-d')
            );

            $totalBreakMinutes = 0;
            $totalBreakTime = null;
            $totalTime = null;

            if ($attendanceRecord) {
                // 休憩時間の合計を計算
                foreach ($attendanceRecord->breaks as $break) {
                    if ($break->break_in && $break->break_out) {
                        $totalBreakMinutes += (int) Carbon::parse($break->break_in)
                            ->diffInMinutes(Carbon::parse($break->break_out));
                    }
                }

                // 休憩時間を時:分に変換
                $totalBreakTime = sprintf(
                    '%02d:%02d',
                    intdiv($totalBreakMinutes, 60),
                    $totalBreakMinutes % 60
                );

                // 出勤・退勤時刻がある場合だけ実働時間を計算
                if ($attendanceRecord->clock_in && $attendanceRecord->clock_out) {
                    $workingMinutes = (int) Carbon::parse($attendanceRecord->clock_in)
                        ->diffInMinutes(Carbon::parse($attendanceRecord->clock_out))
                        - $totalBreakMinutes;

                    $totalTime = sprintf(
                        '%02d:%02d',
                        intdiv($workingMinutes, 60),
                        $workingMinutes % 60
                    );
                }
            }

            $formattedAttendanceRecords[] = [
                'id' => $attendanceRecord?->id,
                'date' => $currentDate->locale('ja')->isoFormat('MM/DD(ddd)'),
                'clock_in' => $attendanceRecord?->clock_in
                    ? Carbon::parse($attendanceRecord->clock_in)->format('H:i')
                    : '',
                'clock_out' => $attendanceRecord?->clock_out
                    ? Carbon::parse($attendanceRecord->clock_out)->format('H:i')
                    : '',
                'total_break_time' => $totalBreakTime,
                'total_time' => $totalTime,
            ];
        }

        return view('user.user-attendance-list', compact(
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }

    /**
     * ログインユーザーの勤怠詳細を表示する。
     * 承認待ちの修正申請がある場合は申請内容を表示する。
     *
     * @param  int  $id  勤怠記録ID
     * @return View 勤怠詳細画面
     */
    public function show(int $id): View
    {
        $user = Auth::user();

        $attendanceRecord = AttendanceRecord::with('breaks')
            ->where('user_id', $user->id)
            ->findOrFail($id);

        $application = $attendanceRecord
            ->attendanceCorrectRequests()
            ->with('proposalBreaks')
            ->where('approval_status', '承認待ち')
            ->latest('id')
            ->first();

        if ($application) {
            $clockIn = $application->new_clock_in;
            $clockOut = $application->new_clock_out;
            $comment = $application->comment;
            $breakRecords = $application->proposalBreaks;
        } else {
            $clockIn = $attendanceRecord->clock_in;
            $clockOut = $attendanceRecord->clock_out;
            $comment = $attendanceRecord->comment;
            $breakRecords = $attendanceRecord->breaks;
        }

        $breaks = [];

        foreach ($breakRecords as $break) {
            $breaks[] = [
                'break_in' => $break->break_in
                    ? Carbon::parse($break->break_in)->format('H:i')
                    : '',
                'break_out' => $break->break_out
                    ? Carbon::parse($break->break_out)->format('H:i')
                    : '',
            ];
        }

        $data = [
            'id' => $attendanceRecord->id,
            'year' => $attendanceRecord->date->format('Y年'),
            'date' => $attendanceRecord->date->format('n月j日'),
            'clock_in' => $clockIn
                ? Carbon::parse($clockIn)->format('H:i')
                : '',
            'clock_out' => $clockOut
                ? Carbon::parse($clockOut)->format('H:i')
                : '',
            'breaks' => $breaks,
            'comment' => $comment,
            'application' => $application,
        ];

        return view('user.user-detail', compact('user', 'data'));
    }

    /**
     * 勤怠記録の修正申請と申請用の休憩記録を登録する。
     *
     * @param  AttendanceCorrectionRequest  $request  検証済みの修正申請リクエスト
     * @param  int  $id  勤怠記録ID
     * @return RedirectResponse 勤怠詳細画面などへのリダイレクト
     */
    public function apply(
        AttendanceCorrectionRequest $request,
        int $id
    ): RedirectResponse {
        $user = Auth::user();
        $validated = $request->validated();

        $breakIns = $validated['new_break_in'] ?? [];
        $breakOuts = $validated['new_break_out'] ?? [];

        $indexes = array_unique(array_merge(
            array_keys($breakIns),
            array_keys($breakOuts)
        ));

        foreach ($indexes as $index) {
            $breakIn = $breakIns[$index] ?? null;
            $breakOut = $breakOuts[$index] ?? null;

            if (($breakIn === null) !== ($breakOut === null)) {
                return back()->withErrors([
                    "new_break_in.$index" => '休憩開始・終了時間を両方入力してください',
                ])->withInput();
            }
        }

        return DB::transaction(function () use (
            $user,
            $id,
            $validated,
            $breakIns,
            $breakOuts,
            $indexes
        ) {
            $attendanceRecord = AttendanceRecord::where('user_id', $user->id)
                ->lockForUpdate()
                ->findOrFail($id);

            $pendingApplication = $attendanceRecord
                ->attendanceCorrectRequests()
                ->where('approval_status', '承認待ち')
                ->exists();

            if ($pendingApplication) {
                return redirect()
                    ->route('attendance.show', ['id' => $id])
                    ->withErrors([
                        'application' => '承認待ちのため修正できません',
                    ]);
            }

            $application = $attendanceRecord
                ->attendanceCorrectRequests()
                ->create([
                    'user_id' => $user->id,
                    'new_date' => $attendanceRecord->date->toDateString(),
                    'new_clock_in' => $validated['new_clock_in'],
                    'new_clock_out' => $validated['new_clock_out'],
                    'comment' => $validated['comment'],
                    'approval_status' => '承認待ち',
                    'application_date' => now(),
                ]);

            foreach ($indexes as $index) {
                $breakIn = $breakIns[$index] ?? null;
                $breakOut = $breakOuts[$index] ?? null;

                if ($breakIn === null && $breakOut === null) {
                    continue;
                }

                $application->proposalBreaks()->create([
                    'break_in' => $breakIn,
                    'break_out' => $breakOut,
                ]);
            }

            return redirect()->route('attendance.show', ['id' => $id]);
        });
    }
}
