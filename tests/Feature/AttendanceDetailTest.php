<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 名前がログインユーザーの名前になっている。
     */
    public function test_logged_in_user_name_is_displayed(): void
    {
        $user = User::factory()->create([
            'name' => 'テストユーザーA',
            'admin_status' => false,
        ]);

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user)
            ->get('/attendance/detail/'.$attendanceRecord->id)
            ->assertOk()
            ->assertViewIs('user.user-detail')
            ->assertSee('テストユーザーA');
    }

    /**
     * 選択した勤怠情報の日付が表示される。
     */
    public function test_selected_attendance_date_is_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 18, 0, 0, 'Asia/Tokyo')
        );

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-13',
            'clock_in' => '08:30:00',
            'clock_out' => '17:30:00',
        ]);

        $this->actingAs($user)
            ->get('/attendance/detail/'.$attendanceRecord->id)
            ->assertOk()
            ->assertSee('2026年')
            ->assertSee('12月10日')
            ->assertDontSee('12月13日');

        $this->travelBack();
    }

    /**
     * 出勤・退勤時刻が正しく表示される。
     */
    public function test_clock_in_and_clock_out_times_are_displayed(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->actingAs($user)
            ->get('/attendance/detail/'.$attendanceRecord->id)
            ->assertOk()
            ->assertSee('value="09:00"', false)
            ->assertSee('value="18:00"', false)
            ->assertViewHas('data', function ($data) {
                return $data['clock_in'] === '09:00'
                    && $data['clock_out'] === '18:00';
            });
    }

    /**
     * 休憩情報が正しく表示される。
     */
    public function test_break_times_are_displayed(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $attendanceRecord->breaks()->create([
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $attendanceRecord->breaks()->create([
            'break_in' => '15:00:00',
            'break_out' => '15:15:00',
        ]);

        $this->actingAs($user)
            ->get('/attendance/detail/'.$attendanceRecord->id)
            ->assertOk()
            ->assertSee('value="12:00"', false)
            ->assertSee('value="13:00"', false)
            ->assertSee('value="15:00"', false)
            ->assertSee('value="15:15"', false)
            ->assertViewHas('data', function ($data) {
                return count($data['breaks']) === 2;
            });
    }
}
