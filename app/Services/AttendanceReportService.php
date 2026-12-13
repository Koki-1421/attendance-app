<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Collection;

class AttendanceReportService
{
    private const MONTH_COUNT = 6;

    private const STANDARD_WORK_MINUTES = 480;

    private const LONG_WORK_MINUTES = 600;

    private const STANDARD_CLOCK_IN = '09:00:00';

    private const STANDARD_CLOCK_OUT = '18:00:00';

    public function __construct(
        private AttendanceService $attendanceService
    ) {}

    /**
     * レポートの集計開始日を取得する。
     */
    public function getPeriodStart(Carbon $date): Carbon
    {
        return $date->copy()
            ->startOfMonth()
            ->subMonths(self::MONTH_COUNT - 1);
    }

    /**
     * 勤怠記録からレポート用の統計情報を生成する。
     *
     * @param  EloquentCollection<int, AttendanceRecord>  $records
     * @param  Carbon  $date  集計基準日
     * @return array<string, array>
     */
    public function generate(
        EloquentCollection $records,
        Carbon $date
    ): array {
        $dailyRecords = $records->toBase()
            ->map(function (AttendanceRecord $record): array {
                $breakMinutes = $this->attendanceService
                    ->calculateBreakMinutes($record);

                $workMinutes = $this->attendanceService
                    ->calculateWorkingMinutes($record, $breakMinutes);

                return [
                    'date' => $record->date->format('Y-m-d'),
                    'month' => $record->date->format('Y-m'),
                    'clock_in' => $record->clock_in,
                    'clock_out' => $record->clock_out,
                    'work_minutes' => $workMinutes,
                    'overtime_minutes' => $workMinutes === null
                        ? 0
                        : max(
                            0,
                            $workMinutes - self::STANDARD_WORK_MINUTES
                        ),
                ];
            });

        $completedRecords = $dailyRecords->filter(
            fn (array $record): bool => $record['work_minutes'] !== null
        );

        return [
            'summary' => $this->summarize($completedRecords),
            'monthly_trend' => $this->monthlyTrend(
                $completedRecords,
                $date
            ),
            'anomalies' => $this->detectAnomalies(
                $dailyRecords,
                $date
            ),
        ];
    }

    /**
     * 総労働時間・総残業時間・平均労働時間を集計する。
     *
     * @return array<string, int>
     */
    private function summarize(Collection $records): array
    {
        return [
            'total_work_minutes' => (int) $records->sum(
                'work_minutes'
            ),
            'total_overtime_minutes' => (int) $records->sum(
                'overtime_minutes'
            ),
            'avg_work_minutes' => (int) (
                $records->avg('work_minutes') ?? 0
            ),
        ];
    }

    /**
     * 直近6ヶ月の年月別勤怠統計を生成する。
     *
     * @return array<int, array<string, mixed>>
     */
    private function monthlyTrend(
        Collection $records,
        Carbon $date
    ): array {
        $recordsByMonth = $records->groupBy('month');

        $start = $this->getPeriodStart($date);

        return collect(range(0, self::MONTH_COUNT - 1))
            ->map(function (int $offset) use (
                $start,
                $recordsByMonth
            ): array {
                $month = $start->copy()
                    ->addMonths($offset)
                    ->format('Y-m');

                $monthlyRecords = $recordsByMonth->get(
                    $month,
                    collect()
                );

                return [
                    'month' => $month,
                    'work_minutes' => (int) $monthlyRecords->sum(
                        'work_minutes'
                    ),
                    'overtime_minutes' => (int) $monthlyRecords->sum(
                        'overtime_minutes'
                    ),
                ];
            })
            ->all();
    }

    /**
     * 当月の遅刻・早退・長時間労働を集計する。
     *
     * @return array<string, int>
     */
    private function detectAnomalies(
        Collection $records,
        Carbon $date
    ): array {
        $currentMonth = $records->where(
            'month',
            $date->format('Y-m')
        );

        return [
            'late_count' => $currentMonth->filter(
                fn (array $record): bool => $record['clock_in'] !== null
                    && $record['clock_in'] > self::STANDARD_CLOCK_IN
            )->count(),

            'early_leave_count' => $currentMonth->filter(
                fn (array $record): bool => $record['clock_out'] !== null
                    && $record['clock_out'] < self::STANDARD_CLOCK_OUT
            )->count(),

            'long_work_count' => $currentMonth->filter(
                fn (array $record): bool => $record['work_minutes'] !== null
                    && $record['work_minutes'] > self::LONG_WORK_MINUTES
            )->count(),
        ];
    }
}
