<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Database\Seeder;

class AttendanceRecordSeeder extends Seeder
{
    public function run(): void
    {
        $userA = User::where('email', 'user1@example.com')->firstOrFail();
        $userB = User::where('email', 'user2@example.com')->firstOrFail();

        $records = [
            [
                'user_id' => $userA->id,
                'date' => '2026-11-20',
                'clock_in' => '09:00:00',
                'clock_out' => '18:00:00',
            ],
            [
                'user_id' => $userA->id,
                'date' => '2026-11-21',
                'clock_in' => '09:15:00',
                'clock_out' => '18:30:00',
            ],
            [
                'user_id' => $userA->id,
                'date' => '2026-11-22',
                'clock_in' => '08:50:00',
                'clock_out' => '17:45:00',
            ],
            [
                'user_id' => $userB->id,
                'date' => '2026-11-20',
                'clock_in' => '10:00:00',
                'clock_out' => '19:00:00',
            ],
        ];

        foreach ($records as $record) {
            AttendanceRecord::updateOrCreate(
                [
                    'user_id' => $record['user_id'],
                    'date' => $record['date'],
                ],
                [
                    'clock_in' => $record['clock_in'],
                    'clock_out' => $record['clock_out'],
                ]
            );
        }
    }
}
