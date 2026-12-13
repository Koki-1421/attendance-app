<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrectRequest;
use App\Models\AttendanceRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminApplicationController extends Controller
{
    /**
     * 指定された修正申請の詳細を表示する。
     *
     * @param  int  $id  修正申請ID
     * @return View 管理者用修正申請詳細画面
     */
    public function show(int $id): View
    {
        $application = AttendanceCorrectRequest::with([
            'user',
            'proposalBreaks',
        ])->findOrFail($id);

        $user = $application->user;

        return view('admin.admin-application-detail', compact(
            'application',
            'user'
        ));
    }

    /**
     * 修正申請を承認し、申請内容を実際の勤怠記録に反映する。
     * 勤怠・休憩記録の更新と承認状態の変更を一括で行う。
     *
     * @param  int  $id  修正申請ID
     * @return RedirectResponse 修正申請詳細画面へのリダイレクト
     */
    public function approve(int $id): RedirectResponse
    {
        return DB::transaction(function () use ($id) {
            $application = AttendanceCorrectRequest::findOrFail($id);

            $attendanceRecord = AttendanceRecord::lockForUpdate()
                ->findOrFail($application->attendance_record_id);

            $application = AttendanceCorrectRequest::with('proposalBreaks')
                ->lockForUpdate()
                ->findOrFail($id);

            if ($application->approval_status !== '承認待ち') {
                return redirect()->route(
                    'admin.application.show',
                    ['id' => $id]
                );
            }

            $attendanceRecord->update([
                'clock_in' => $application->new_clock_in,
                'clock_out' => $application->new_clock_out,
                'comment' => $application->comment,
            ]);

            $attendanceRecord->breaks()->delete();

            foreach ($application->proposalBreaks as $break) {
                $attendanceRecord->breaks()->create([
                    'break_in' => $break->break_in,
                    'break_out' => $break->break_out,
                ]);
            }

            $application->update([
                'approval_status' => '承認済み',
            ]);

            return redirect()->route(
                'admin.application.show',
                ['id' => $id]
            );
        });
    }
}
