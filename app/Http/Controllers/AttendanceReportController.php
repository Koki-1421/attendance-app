<?php

namespace App\Http\Controllers;

use App\Services\AttendanceReportService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class AttendanceReportController extends Controller
{
    /**
     * ログインユーザーの勤怠レポートを表示する。
     *
     * @param  Request  $request  リクエスト情報
     * @param  AttendanceReportService  $reportService  集計サービス
     * @return View レポート画面
     */
    public function index(
        Request $request,
        AttendanceReportService $reportService
    ): View {
        $date = Carbon::today();

        $records = $request->user()
            ->attendanceRecords()
            ->with('breaks')
            ->whereBetween('date', [
                $reportService->getPeriodStart($date)->toDateString(),
                $date->copy()->endOfMonth()->toDateString(),
            ])
            ->orderBy('date')
            ->get();

        $report = $reportService->generate($records, $date);

        return view('reports.index', [
            'summary' => $report['summary'],
            'monthlyTrend' => $report['monthly_trend'],
            'anomalies' => $report['anomalies'],
        ]);
    }
}
