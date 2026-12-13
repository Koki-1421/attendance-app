<?php

namespace App\Http\Controllers;

use App\Models\AttendanceRecord;
use App\Models\BreakRecord;
use App\Services\AttendanceService;
use Carbon\Carbon;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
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
        } elseif ($attendance->breaks->contains(
            fn (BreakRecord $break): bool => $break->break_out === null
        )) {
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
     * @param  AttendanceService  $attendanceService  共通勤怠処理
     * @return View 月次勤怠一覧画面
     */
    public function list(
        Request $request,
        AttendanceService $attendanceService
    ): View {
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

        $formattedAttendanceRecords = $attendanceService->formatMonthlyRecords(
            $attendanceRecords,
            $date
        );

        return view('user.user-attendance-list', compact(
            'date',
            'previousMonth',
            'nextMonth',
            'formattedAttendanceRecords'
        ));
    }
}
