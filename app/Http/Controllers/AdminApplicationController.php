<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrectRequest;
use App\Models\AttendanceRecord;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AdminApplicationController extends Controller
{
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
