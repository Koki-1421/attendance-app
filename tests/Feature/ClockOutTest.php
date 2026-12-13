<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClockOutTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 退勤ボタンが正しく機能する。
     */
    public function test_user_can_clock_out(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 18, 0, 0, 'Asia/Tokyo')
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

        $this->actingAs($user)
            ->get('/attendance')
            ->assertOk()
            ->assertSee('出勤中')
            ->assertSee('value="clock_out"', false);

        $this->post('/attendance', [
            'action' => 'clock_out',
        ])->assertRedirect('/attendance');

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'user_id' => $user->id,
            'date' => '2026-12-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->assertDatabaseCount('attendance_records', 1);

        $this->get('/attendance')
            ->assertOk()
            ->assertSee('退勤済')
            ->assertDontSee('value="clock_out"', false);

        $this->travelBack();
    }

    /**
     * 打刻した退勤時刻が勤怠一覧画面に表示される。
     */
    public function test_clock_out_time_is_displayed_on_attendance_list(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 18, 0, 0, 'Asia/Tokyo')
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
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $this->actingAs($user)
            ->post('/attendance', [
                'action' => 'clock_out',
            ])->assertRedirect('/attendance');

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'clock_out' => '18:00:00',
        ]);

        $this->get('/attendance/list')
            ->assertOk()
            ->assertSee('18:00')
            ->assertSee('01:00')
            ->assertSee('08:00');

        $this->travelBack();
    }
}
