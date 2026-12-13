<?php

namespace App\Http\Controllers;

use App\Http\Requests\AttendanceCorrectionRequest;
use App\Models\AttendanceRecord;
use App\Models\BreakRecord;
use App\Models\ProposalBreak;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AttendanceDetailController extends Controller
{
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

        $breaks = $breakRecords->map(
            function (BreakRecord|ProposalBreak $break): array {
                return [
                    'break_in' => $break->break_in
                        ? Carbon::parse($break->break_in)->format('H:i')
                        : '',
                    'break_out' => $break->break_out
                        ? Carbon::parse($break->break_out)->format('H:i')
                        : '',
                ];
            }
        )->all();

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
        ): RedirectResponse {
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
                        'application' => '承認待ちのため修正はできません。',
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
