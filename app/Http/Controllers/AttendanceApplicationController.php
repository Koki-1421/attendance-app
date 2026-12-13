<?php

namespace App\Http\Controllers;

use App\Models\AttendanceCorrectRequest;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class AttendanceApplicationController extends Controller
{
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

        $formattedApplications = [];

        foreach ($applications as $application) {
            $formattedApplications[] = [
                'id' => $application->id,
                'approval_status' => $application->approval_status,
                'date' => $application->new_date->format('Y/m/d'),
                'comment' => $application->comment,
                'application_date' => $application
                    ->application_date->format('Y/m/d'),
            ];
        }

        return view('user.user-application-list', compact(
            'user',
            'formattedApplications'
        ));
    }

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
