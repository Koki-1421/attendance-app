<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminAttendanceController extends Controller
{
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
}