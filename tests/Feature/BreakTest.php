<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class BreakTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 休憩入ボタンが正しく機能する。
     */
    public function test_user_can_start_break(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 12, 0, 0, 'Asia/Tokyo')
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
            ->assertSee('value="break_in"', false);

        $this->post('/attendance', [
            'action' => 'break_in',
        ])->assertRedirect('/attendance');

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_in' => '12:00:00',
            'break_out' => null,
        ]);

        $this->get('/attendance')
            ->assertOk()
            ->assertSee('休憩中');

        $this->travelBack();
    }

    /**
     * 休憩終了後、再び休憩入ボタンが表示される。
     */
    public function test_user_can_start_break_multiple_times(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 12, 0, 0, 'Asia/Tokyo')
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
            ->post('/attendance', [
                'action' => 'break_in',
            ])->assertRedirect('/attendance');

        $this->travelTo(
            Carbon::create(2026, 12, 13, 13, 0, 0, 'Asia/Tokyo')
        );

        $this->post('/attendance', [
            'action' => 'break_out',
        ])->assertRedirect('/attendance');

        $this->get('/attendance')
            ->assertOk()
            ->assertSee('出勤中')
            ->assertSee('value="break_in"', false);

        $this->travelTo(
            Carbon::create(2026, 12, 13, 15, 0, 0, 'Asia/Tokyo')
        );

        $this->post('/attendance', [
            'action' => 'break_in',
        ])->assertRedirect('/attendance');

        $this->assertDatabaseCount('breaks', 2);

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_in' => '15:00:00',
            'break_out' => null,
        ]);

        $this->travelBack();
    }

    /**
     * 休憩戻ボタンが正しく機能する。
     */
    public function test_user_can_end_break(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 13, 0, 0, 'Asia/Tokyo')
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

        $break = $attendanceRecord->breaks()->create([
            'break_in' => '12:00:00',
            'break_out' => null,
        ]);

        $this->actingAs($user)
            ->get('/attendance')
            ->assertOk()
            ->assertSee('休憩中')
            ->assertSee('value="break_out"', false);

        $this->post('/attendance', [
            'action' => 'break_out',
        ])->assertRedirect('/attendance');

        $this->assertDatabaseHas('breaks', [
            'id' => $break->id,
            'attendance_record_id' => $attendanceRecord->id,
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $this->assertDatabaseCount('breaks', 1);

        $this->get('/attendance')
            ->assertOk()
            ->assertSee('出勤中');

        $this->travelBack();
    }

    /**
     * 2回目の休憩でも休憩戻ボタンが表示され、
     * 正しく休憩を終了できる。
     */
    public function test_user_can_end_break_multiple_times(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 15, 0, 0, 'Asia/Tokyo')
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

        $firstBreak = $attendanceRecord->breaks()->create([
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $this->actingAs($user)
            ->post('/attendance', [
                'action' => 'break_in',
            ])->assertRedirect('/attendance');

        $this->get('/attendance')
            ->assertOk()
            ->assertSee('休憩中')
            ->assertSee('value="break_out"', false);

        $this->travelTo(
            Carbon::create(2026, 12, 13, 15, 15, 0, 'Asia/Tokyo')
        );

        $this->post('/attendance', [
            'action' => 'break_out',
        ])->assertRedirect('/attendance');

        $this->assertDatabaseHas('breaks', [
            'id' => $firstBreak->id,
            'attendance_record_id' => $attendanceRecord->id,
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_in' => '15:00:00',
            'break_out' => '15:15:00',
        ]);

        $this->assertDatabaseCount('breaks', 2);

        $this->get('/attendance')
            ->assertOk()
            ->assertSee('出勤中');

        $this->travelBack();
    }

    /**
     * 打刻した休憩情報が保存され、
     * 合計休憩時間が勤怠一覧に表示される。
     */
    public function test_break_time_is_displayed_on_attendance_list(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 12, 0, 0, 'Asia/Tokyo')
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
            ->post('/attendance', [
                'action' => 'break_in',
            ])->assertRedirect('/attendance');

        $this->travelTo(
            Carbon::create(2026, 12, 13, 13, 0, 0, 'Asia/Tokyo')
        );

        $this->post('/attendance', [
            'action' => 'break_out',
        ])->assertRedirect('/attendance');

        $this->travelTo(
            Carbon::create(2026, 12, 13, 15, 0, 0, 'Asia/Tokyo')
        );

        $this->post('/attendance', [
            'action' => 'break_in',
        ])->assertRedirect('/attendance');

        $this->travelTo(
            Carbon::create(2026, 12, 13, 15, 15, 0, 'Asia/Tokyo')
        );

        $this->post('/attendance', [
            'action' => 'break_out',
        ])->assertRedirect('/attendance');

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_in' => '15:00:00',
            'break_out' => '15:15:00',
        ]);

        $this->assertDatabaseCount('breaks', 2);

        $this->get('/attendance/list')
            ->assertOk()
            ->assertSee('01:15');

        $this->travelBack();
    }
}
