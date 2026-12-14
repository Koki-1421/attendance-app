<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class AttendanceListTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 自分の勤怠情報がすべて表示される。
     */
    public function test_own_attendance_records_are_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 18, 0, 0, 'Asia/Tokyo')
        );

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $otherUser = User::factory()->create([
            'admin_status' => false,
        ]);

        $firstRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $firstRecord->breaks()->create([
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $secondRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-11',
            'clock_in' => '08:30:00',
            'clock_out' => '17:30:00',
        ]);

        $secondRecord->breaks()->create([
            'break_in' => '12:00:00',
            'break_out' => '12:45:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $otherUser->id,
            'date' => '2026-12-10',
            'clock_in' => '06:45:00',
            'clock_out' => '15:45:00',
        ]);

        $this->actingAs($user)
            ->get('/attendance/list')
            ->assertOk()
            ->assertSeeInOrder([
                '12/10(木)',
                '09:00',
                '18:00',
                '01:00',
                '08:00',
                '12/11(金)',
                '08:30',
                '17:30',
                '00:45',
                '08:15',
            ])
            ->assertDontSee('06:45')
            ->assertDontSee('15:45');

        $this->travelBack();
    }

    /**
     * 現在の月が表示される。
     */
    public function test_current_month_is_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 18, 0, 0, 'Asia/Tokyo')
        );

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($user)
            ->get('/attendance/list')
            ->assertOk()
            ->assertSee('2026/12')
            ->assertSee('12/01(火)')
            ->assertSee('12/31(木)');

        $this->travelBack();
    }

    /**
     * 前月の勤怠情報が表示される。
     */
    public function test_previous_month_attendance_is_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 18, 0, 0, 'Asia/Tokyo')
        );

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-11-10',
            'clock_in' => '07:30:00',
            'clock_out' => '16:30:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:15:00',
            'clock_out' => '18:15:00',
        ]);

        $this->actingAs($user)
            ->get('/attendance/list')
            ->assertOk()
            ->assertSee('href="?date=2026-11-01"', false);

        $this->get('/attendance/list?date=2026-11-01')
            ->assertOk()
            ->assertSee('2026/11')
            ->assertSeeInOrder([
                '11/10(火)',
                '07:30',
                '16:30',
            ])
            ->assertDontSee('09:15')
            ->assertDontSee('18:15');

        $this->travelBack();
    }

    /**
     * 翌月の勤怠情報が表示される。
     */
    public function test_next_month_attendance_is_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 18, 0, 0, 'Asia/Tokyo')
        );

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2027-01-10',
            'clock_in' => '10:30:00',
            'clock_out' => '19:30:00',
        ]);

        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:15:00',
            'clock_out' => '18:15:00',
        ]);

        $this->actingAs($user)
            ->get('/attendance/list')
            ->assertOk()
            ->assertSee('href="?date=2027-01-01"', false);

        $this->get('/attendance/list?date=2027-01-01')
            ->assertOk()
            ->assertSee('2027/01')
            ->assertSeeInOrder([
                '01/10(日)',
                '10:30',
                '19:30',
            ])
            ->assertDontSee('09:15')
            ->assertDontSee('18:15');

        $this->travelBack();
    }

    /**
     * 詳細ボタンから対象の勤怠詳細画面に遷移できる。
     */
    public function test_user_can_open_attendance_detail(): void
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

        $detailUrl = url('/attendance/detail/'.$attendanceRecord->id);

        $this->actingAs($user)
            ->get('/attendance/list')
            ->assertOk()
            ->assertSee('詳細')
            ->assertSee('href="'.$detailUrl.'"', false);

        $this->get($detailUrl)
            ->assertOk()
            ->assertViewIs('user.user-detail')
            ->assertViewHas('data', function ($data) use ($attendanceRecord) {
                return $data['id'] === $attendanceRecord->id;
            });

        $this->travelBack();
    }
}
