<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\User;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AdminStaffController extends Controller
{
    /**
     * 一般ユーザーのスタッフ一覧を表示する。
     *
     * @return View スタッフ一覧画面
     */
    public function index(): View
    {
        $users = User::where('admin_status', false)->get();

        return view('admin.staff-list', compact('users'));
    }

    /**
     * 指定したスタッフの月次勤怠一覧を表示する。
     *
     * @param  Request  $request  表示対象月を含むリクエスト
     * @param  int  $id  対象スタッフのユーザーID
     * @param  AttendanceService  $attendanceService  共通勤怠処理
     * @return View スタッフ別月次勤怠一覧画面
     */
    public function attendanceList(
        Request $request,
        int $id,
        AttendanceService $attendanceService
    ): View {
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

        $formattedAttendanceRecords = $attendanceService->formatMonthlyRecords(
            $attendanceRecords,
            $date
        );

        return view('admin.staff-attendance-list', compact(
            'user',
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }
}
