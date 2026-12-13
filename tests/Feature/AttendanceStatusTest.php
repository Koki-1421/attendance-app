<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceStatusTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 当日の勤怠情報が存在しない場合、
     * 「勤務外」と表示される。
     */
    public function test_off_duty_status_is_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 18, 30, 0, 'Asia/Tokyo')
        );

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance');

        $response->assertOk();
        $response->assertSee('勤務外');

        $this->travelBack();
    }

    /**
     * 出勤済みで退勤・休憩をしていない場合、
     * 「出勤中」と表示される。
     */
    public function test_working_status_is_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 18, 30, 0, 'Asia/Tokyo')
        );

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-13',
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance');

        $response->assertOk();
        $response->assertSee('出勤中');

        $this->travelBack();
    }

    /**
     * 終了していない休憩が存在する場合、
     * 「休憩中」と表示される。
     */
    public function test_break_status_is_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 18, 30, 0, 'Asia/Tokyo')
        );

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-13',
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $attendanceRecord->breaks()->create([
            'break_in' => '18:00:00',
            'break_out' => null,
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance');

        $response->assertOk();
        $response->assertSee('休憩中');

        $this->travelBack();
    }

    /**
     * 退勤時刻が登録されている場合、
     * 「退勤済」と表示される。
     */
    public function test_finished_status_is_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 18, 30, 0, 'Asia/Tokyo')
        );

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $response = $this->actingAs($user)
            ->get('/attendance');

        $response->assertOk();
        $response->assertSee('退勤済');

        $this->travelBack();
    }
}
