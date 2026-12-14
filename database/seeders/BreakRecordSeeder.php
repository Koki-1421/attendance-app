<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Database\Seeder;

class BreakRecordSeeder extends Seeder
{
    /**
     * ダミーユーザーの勤怠に対応する休憩記録を生成する。
     */
    public function run(): void
    {
        $userIds = User::whereIn('email', [
            'user1@example.com',
            'user2@example.com',
            'user3@example.com',
        ])->pluck('id');

        $month = Carbon::today()->startOfMonth();

        AttendanceRecord::whereIn('user_id', $userIds)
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
