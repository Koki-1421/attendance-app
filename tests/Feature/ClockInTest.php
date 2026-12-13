<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class ClockInTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 出勤ボタンが正しく機能する。
     */
    public function test_user_can_clock_in(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 9, 0, 0, 'Asia/Tokyo')
        );

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($user)
            ->get('/attendance')
            ->assertOk()
            ->assertSee('勤務外')
            ->assertSee('value="clock_in"', false);

        $response = $this->actingAs($user)
            ->post('/attendance', [
                'action' => 'clock_in',
            ]);

        $response->assertRedirect('/attendance');

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $user->id,
            'date' => '2026-12-13',
            'clock_in' => '09:00:00',
            'clock_out' => null,
        ]);

        $this->get('/attendance')
            ->assertOk()
            ->assertSee('出勤中');

        $this->travelBack();
    }

    /**
     * 退勤済みの場合、出勤ボタンが表示されず、
     * 再出勤することもできない。
     */
    public function test_user_cannot_clock_in_twice_on_same_day(): void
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

        $this->actingAs($user)
            ->get('/attendance')
            ->assertOk()
            ->assertSee('退勤済')
            ->assertDontSee('value="clock_in"', false);

        $this->post('/attendance', [
            'action' => 'clock_in',
        ])->assertRedirect('/attendance');

        $this->assertDatabaseCount('attendance_records', 1);

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $user->id,
            'date' => '2026-12-13',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->travelBack();
    }

    /**
     * 打刻した出勤時刻が勤怠一覧画面に表示される。
     */
    public function test_clock_in_time_is_displayed_on_attendance_list(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 9, 0, 0, 'Asia/Tokyo')
        );

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($user)
            ->post('/attendance', [
                'action' => 'clock_in',
            ])
            ->assertRedirect('/attendance');

        $this->get('/attendance/list')
            ->assertOk()
            ->assertSee('09:00');

        $this->travelBack();
    }
}
