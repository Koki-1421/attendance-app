<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class BreakRecordSeeder extends Seeder
{
    /**
     * レポート検証用の休憩記録を生成する。
     */
    public function run(): void
    {
        $user = User::where('email', 'user1@example.com')
            ->firstOrFail();

        $month = Carbon::today()->startOfMonth();

        $user->attendanceRecords()
            ->whereBetween('date', [
                $month->copy()->subMonths(5)->toDateString(),
                $month->copy()->endOfMonth()->toDateString(),
            ])
            ->get()
            ->each(function (AttendanceRecord $record): void {
                $record->breaks()->updateOrCreate(
                    [
                        'break_in' => '12:00:00',
                    ],
                    [
                        'break_out' => '13:00:00',
                    ]
                );
            });
    }
}
