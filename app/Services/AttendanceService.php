<?php

namespace App\Services;

use App\Models\AttendanceRecord;
use App\Models\BreakRecord;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Collection;

class AttendanceService
{
    /**
     * 終了済みの休憩時間を分単位で集計する。
     *
     * @param  AttendanceRecord  $attendanceRecord  対象の勤怠記録
     * @return int 合計休憩時間（分）
     */
    public function calculateBreakMinutes(
        AttendanceRecord $attendanceRecord
    ): int {
        return $attendanceRecord->breaks->sum(
            function (BreakRecord $break): int {
                if (! $break->break_in || ! $break->break_out) {
                    return 0;
                }

                return (int) Carbon::parse($break->break_in)
                    ->diffInMinutes(Carbon::parse($break->break_out));
            }
        );
    }

    /**
     * 休憩時間を除いた実働時間を分単位で計算する。
     *
     * @param  AttendanceRecord  $attendanceRecord  対象の勤怠記録
     * @param  int  $breakMinutes  合計休憩時間（分）
     * @return int|null 実働時間（分）。未退勤の場合はnull
     */
    public function calculateWorkingMinutes(
        AttendanceRecord $attendanceRecord,
        int $breakMinutes
    ): ?int {
        if (! $attendanceRecord->clock_in || ! $attendanceRecord->clock_out) {
            return null;
        }

        return (int) Carbon::parse($attendanceRecord->clock_in)
            ->diffInMinutes(Carbon::parse($attendanceRecord->clock_out))
            - $breakMinutes;
    }

    /**
     * 分単位の時間を時:分形式に変換する。
     *
     * @param  int  $minutes  変換対象の時間（分）
     * @return string 時:分形式の文字列
     */
    public function formatMinutes(int $minutes): string
    {
        return sprintf(
            '%02d:%02d',
            intdiv($minutes, 60),
            $minutes % 60
        );
    }

    /**
     * 指定月の全日付に対応する勤怠一覧を生成する。
     *
     * @param  Collection<int, AttendanceRecord>  $attendanceRecords  取得済みの勤怠記録
     * @param  Carbon  $date  表示対象月
     * @return array<int, array<string, mixed>> 表示用の月次勤怠一覧
     */
    public function formatMonthlyRecords(
        Collection $attendanceRecords,
        Carbon $date
    ): array {
        $recordsByDate = $attendanceRecords->keyBy(
            fn (AttendanceRecord $record): string => $record->date->format('Y-m-d')
        );

        return collect(range(1, $date->daysInMonth))
            ->map(function (int $day) use ($date, $recordsByDate): array {
                $currentDate = $date->copy()->day($day);

                $attendanceRecord = $recordsByDate->get(
                    $currentDate->format('Y-m-d')
                );

                $totalBreakTime = null;
                $totalTime = null;

                if ($attendanceRecord) {
                    $breakMinutes = $this->calculateBreakMinutes(
                        $attendanceRecord
                    );

                    $totalBreakTime = $this->formatMinutes($breakMinutes);

                    $workingMinutes = $this->calculateWorkingMinutes(
                        $attendanceRecord,
                        $breakMinutes
                    );

                    if ($workingMinutes !== null) {
                        $totalTime = $this->formatMinutes($workingMinutes);
                    }
                }

                return [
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
            })
            ->all();
    }
}
