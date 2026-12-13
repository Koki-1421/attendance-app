<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceCorrectionRequest;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminAttendanceController extends Controller
{
    /**
     * 指定日の一般ユーザーの勤怠一覧を表示する。
     *
     * @param  Request  $request  表示対象日を含むリクエスト
     * @return View 管理者用勤怠一覧画面
     */
    public function index(Request $request): View
    {
        $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        $date = $request->filled('date')
            ? Carbon::parse($request->input('date'))
            : today();

        $previousDay = $date->copy()->subDay()->format('Y-m-d');
        $nextDay = $date->copy()->addDay()->format('Y-m-d');

        $users = User::where('admin_status', false)->get();

        $attendanceRecords = AttendanceRecord::with('breaks')
            ->whereDate('date', $date)
            ->whereIn('user_id', $users->pluck('id'))
            ->get();

        foreach ($attendanceRecords as $attendance) {
            $totalBreakMinutes = 0;

            foreach ($attendance->breaks as $break) {
                if ($break->break_in && $break->break_out) {
                    $totalBreakMinutes += (int) Carbon::parse($break->break_in)
                        ->diffInMinutes(Carbon::parse($break->break_out));
                }
            }

            $attendance->total_break_time = sprintf(
                '%02d:%02d',
                intdiv($totalBreakMinutes, 60),
                $totalBreakMinutes % 60
            );

            $attendance->total_time = null;

            if ($attendance->clock_in && $attendance->clock_out) {
                $workingMinutes = (int) Carbon::parse($attendance->clock_in)
                    ->diffInMinutes(Carbon::parse($attendance->clock_out))
                    - $totalBreakMinutes;

                $attendance->total_time = sprintf(
                    '%02d:%02d',
                    intdiv($workingMinutes, 60),
                    $workingMinutes % 60
                );
            }
        }

        return view('admin.admin-attendance-list', compact(
            'date',
            'previousDay',
            'nextDay',
            'users',
            'attendanceRecords'
        ));
    }

    /**
     * 指定された勤怠記録の詳細を表示する。
     *
     * @param  int  $id  勤怠記録ID
     * @return View 管理者用勤怠詳細画面
     */
    public function show(int $id): View
    {
        $record = AttendanceRecord::with(['user', 'breaks'])
            ->findOrFail($id);

        $user = $record->user;

        $breaks = [];

        foreach ($record->breaks as $break) {
            $breaks[] = [
                'break_in' => $break->break_in
                    ? Carbon::parse($break->break_in)->format('H:i')
                    : '',
                'break_out' => $break->break_out
                    ? Carbon::parse($break->break_out)->format('H:i')
                    : '',
            ];
        }

        $attendanceRecord = [
            'id' => $record->id,
            'year' => $record->date->format('Y年'),
            'date' => $record->date->format('n月j日'),
            'clock_in' => $record->clock_in
                ? Carbon::parse($record->clock_in)->format('H:i')
                : '',
            'clock_out' => $record->clock_out
                ? Carbon::parse($record->clock_out)->format('H:i')
                : '',
            'breaks' => $breaks,
            'comment' => $record->comment,
        ];

        return view('admin.admin-detail', compact(
            'user',
            'attendanceRecord'
        ));
    }

    /**
     * 勤怠記録と休憩記録を管理者権限で直接更新する。
     *
     * @param  AttendanceCorrectionRequest  $request  検証済みの勤怠修正リクエスト
     * @param  int  $id  勤怠記録ID
     * @return RedirectResponse 勤怠詳細画面などへのリダイレクト
     */
    public function update(
        AttendanceCorrectionRequest $request,
        int $id
    ): RedirectResponse {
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
            $id,
            $validated,
            $breakIns,
            $breakOuts,
            $indexes
        ) {
            $attendanceRecord = AttendanceRecord::lockForUpdate()
                ->findOrFail($id);

            $attendanceRecord->update([
                'clock_in' => $validated['new_clock_in'],
                'clock_out' => $validated['new_clock_out'],
                'comment' => $validated['comment'],
            ]);

            $attendanceRecord->breaks()->delete();

            foreach ($indexes as $index) {
                $breakIn = $breakIns[$index] ?? null;
                $breakOut = $breakOuts[$index] ?? null;

                if ($breakIn === null && $breakOut === null) {
                    continue;
                }

                $attendanceRecord->breaks()->create([
                    'break_in' => $breakIn,
                    'break_out' => $breakOut,
                ]);
            }

            return redirect()->route(
                'admin.attendance.show',
                ['id' => $id]
            );
        });
    }
}
