<?php

namespace Database\Seeders;

use App\Models\AttendanceRecord;
use App\Models\BreakRecord;
use Illuminate\Database\Seeder;

class BreakRecordSeeder extends Seeder
{
    public function run(): void
    {
        $breaks = [
            [
                'email' => 'user1@example.com',
                'date' => '2026-11-20',
                'break_in' => '12:00:00',
                'break_out' => '13:00:00',
            ],
            [
                'email' => 'user1@example.com',
                'date' => '2026-11-21',
                'break_in' => '12:15:00',
                'break_out' => '13:15:00',
            ],
            [
                'email' => 'user1@example.com',
                'date' => '2026-11-22',
                'break_in' => '12:00:00',
                'break_out' => '12:30:00',
            ],
            [
                'email' => 'user1@example.com',
                'date' => '2026-11-22',
                'break_in' => '15:00:00',
                'break_out' => '15:15:00',
            ],
            [
                'email' => 'user2@example.com',
                'date' => '2026-11-20',
                'break_in' => '13:00:00',
                'break_out' => '14:00:00',
            ],
        ];

        foreach ($breaks as $data) {
            $attendanceRecord = AttendanceRecord::whereHas('user', function ($query) use ($data) {
                $query->where('email', $data['email']);
            })
                ->whereDate('date', $data['date'])
                ->firstOrFail();

            BreakRecord::updateOrCreate(
                [
                    'attendance_record_id' => $attendanceRecord->id,
                    'break_in' => $data['break_in'],
                ],
                [
                    'break_out' => $data['break_out'],
                ]
            );
        }
    }
}
