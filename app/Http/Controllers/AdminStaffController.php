<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminStaffController extends Controller
{
    public function index(): View
    {
        $users = User::where('admin_status', false)->get();

        return view('admin.staff-list', compact('users'));
    }

    public function attendanceList(Request $request, int $id): View
    {
        $request->validate([
            'date' => 'nullable|date_format:Y-m-d',
        ]);

        $user = User::where('admin_status', false)
            ->findOrFail($id);

        $date = $request->filled('date')
            ? Carbon::parse($request->input('date'))->startOfMonth()
            : now()->startOfMonth();

        $previousMonth = $date->copy()->subMonth()->format('Y-m-d');
        $nextMonth = $date->copy()->addMonth()->format('Y-m-d');

        $attendanceRecords = AttendanceRecord::with('breaks')
            ->where('user_id', $user->id)
            ->whereBetween('date', [
                $date->copy()->startOfMonth()->toDateString(),
                $date->copy()->endOfMonth()->toDateString(),
            ])
            ->orderBy('date')
            ->get();

        $attendanceRecords = $attendanceRecords->keyBy(
            function ($record) {
                return $record->date->format('Y-m-d');
            }
        );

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
                foreach ($attendanceRecord->breaks as $break) {
                    if ($break->break_in && $break->break_out) {
                        $totalBreakMinutes += (int) Carbon::parse(
                            $break->break_in
                        )->diffInMinutes(
                            Carbon::parse($break->break_out)
                        );
                    }
                }

                $totalBreakTime = sprintf(
                    '%02d:%02d',
                    intdiv($totalBreakMinutes, 60),
                    $totalBreakMinutes % 60
                );

                if ($attendanceRecord->clock_in && $attendanceRecord->clock_out) {
                    $workingMinutes = (int) Carbon::parse(
                        $attendanceRecord->clock_in
                    )->diffInMinutes(
                        Carbon::parse($attendanceRecord->clock_out)
                    ) - $totalBreakMinutes;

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

        return view('admin.staff-attendance-list', compact(
            'user',
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }
}
