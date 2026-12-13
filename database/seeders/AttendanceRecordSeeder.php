<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;
use Illuminate\Support\Collection;

class AttendanceRecordSeeder extends Seeder
{
    private const PAST_MONTH_COUNT = 5;

    private const PAST_MONTH_WORKDAYS = 15;

    /**
     * レポート検証用の勤怠記録を生成する。
     */
    public function run(): void
    {
        $user = User::where('email', 'user1@example.com')
            ->firstOrFail();

        $currentMonth = Carbon::today()->startOfMonth();

        foreach (range(self::PAST_MONTH_COUNT, 1) as $offset) {
            $month = $currentMonth->copy()->subMonths($offset);

            $this->weekdays($month, self::PAST_MONTH_WORKDAYS)
                ->each(function (Carbon $date) use ($user): void {
                    $this->createRecord(
                        $user,
                        $date,
                        '09:00:00',
                        '18:00:00'
                    );
                });
        }

        $patterns = collect([
            ['clock_in' => '09:00:00', 'clock_out' => '18:00:00', 'days' => 10],
            ['clock_in' => '09:00:00', 'clock_out' => '20:00:00', 'days' => 3],
            ['clock_in' => '09:30:00', 'clock_out' => '18:00:00', 'days' => 2],
            ['clock_in' => '09:00:00', 'clock_out' => '17:00:00', 'days' => 1],
            ['clock_in' => '08:00:00', 'clock_out' => '21:00:00', 'days' => 1],
        ])->flatMap(
            fn (array $pattern): array => array_fill(
                0,
                $pattern['days'],
                $pattern
            )
        );

        $this->weekdays($currentMonth, $patterns->count())
            ->each(function (Carbon $date, int $index) use (
                $user,
                $patterns
            ): void {
                $pattern = $patterns->get($index);

                $this->createRecord(
                    $user,
                    $date,
                    $pattern['clock_in'],
                    $pattern['clock_out']
                );
            });

        $otherUsers = User::whereIn('email', [
            'user2@example.com',
            'user3@example.com',
        ])->get();

        foreach ($otherUsers as $otherUser) {
            $this->weekdays($currentMonth, self::PAST_MONTH_WORKDAYS)
                ->each(function (Carbon $date) use ($otherUser): void {
                    $this->createRecord(
                        $otherUser,
                        $date,
                        '09:00:00',
                        '18:00:00'
                    );
                });
        }
    }

    /**
     * 指定月の月初から必要な日数分の平日を取得する。
     *
     * @return Collection<int, Carbon>
     */
    private function weekdays(
        Carbon $month,
        int $count
    ): Collection {
        return collect(range(1, $month->daysInMonth))
            ->map(
                fn (int $day): Carbon => $month->copy()->day($day)
            )
            ->filter(
                fn (Carbon $date): bool => $date->isWeekday()
            )
            ->take($count)
            ->values();
    }

    /**
     * 指定日の勤怠記録を登録または更新する。
     */
    private function createRecord(
        User $user,
        Carbon $date,
        string $clockIn,
        string $clockOut
    ): void {
        AttendanceRecord::updateOrCreate(
            [
                'user_id' => $user->id,
                'date' => $date->toDateString(),
            ],
            [
                'clock_in' => $clockIn,
                'clock_out' => $clockOut,
            ]
        );
    }
}
