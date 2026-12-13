<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrectRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AttendanceApplicationController extends Controller
{
    /**
     * ユーザーの権限に応じた修正申請一覧を表示する。
     * 管理者には全申請、一般ユーザーには自身の申請を表示する。
     *
     * @return View 修正申請一覧画面
     */
    public function index(): View
    {
        $user = Auth::user();

        if ($user->admin_status) {
            $applications = AttendanceCorrectRequest::with([
                'user',
                'attendanceRecord',
            ])
                ->latest('application_date')
                ->get();

            return view('admin.admin-application-list', compact(
                'applications'
            ));
        }

        $applications = $user
            ->attendanceCorrectRequests()
            ->latest('application_date')
            ->get();

        $formattedApplications = $applications->map(
            function (AttendanceCorrectRequest $application): array {
                return [
                    'id' => $application->id,
                    'approval_status' => $application->approval_status,
                    'date' => $application->new_date->format('Y/m/d'),
                    'comment' => $application->comment,
                    'application_date' => $application
                        ->application_date->format('Y/m/d'),
                ];
            }
        )->all();

        return view('user.user-application-list', compact(
            'user',
            'formattedApplications'
        ));
    }

    /**
     * 自身の修正申請に対応する勤怠詳細画面へ遷移する。
     *
     * @param  int  $id  修正申請ID
     * @return RedirectResponse 勤怠詳細画面へのリダイレクト
     */
    public function show(int $id): RedirectResponse
    {
        $user = Auth::user();

        $application = $user
            ->attendanceCorrectRequests()
            ->findOrFail($id);

        return redirect()->route('attendance.show', [
            'id' => $application->attendance_record_id,
        ]);
    }
}
