<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceListTest extends TestCase
{
    use RefreshDatabase;

    private function loginAsAdmin(): User
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $this->actingAs($admin);

        return $admin;
    }

    private function createAttendanceRecord(
        User $user,
        string $date,
        string $clockIn,
        string $clockOut,
        array $breaks = []
    ): AttendanceRecord {
        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);

        foreach ($breaks as $break) {
            $attendanceRecord->breaks()->create([
                'break_in' => $break[0],
                'break_out' => $break[1],
            ]);
        }

        return $attendanceRecord;
    }

    /**
     * 12-1：指定日の全一般ユーザーの勤怠情報が表示される。
     */
    public function test_all_users_attendance_is_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 20, 0, 0, 'Asia/Tokyo')
        );

        $admin = $this->loginAsAdmin();

        $userA = User::factory()->create([
            'name' => 'テストユーザーA',
            'admin_status' => false,
        ]);

        $userB = User::factory()->create([
            'name' => 'テストユーザーB',
            'admin_status' => false,
        ]);

        $userC = User::factory()->create([
            'name' => 'テストユーザーC',
            'admin_status' => false,
        ]);

        $recordA = $this->createAttendanceRecord(
            $userA,
            '2026-12-13',
            '09:00:00',
            '18:00:00',
            [
                ['12:00:00', '13:00:00'],
            ]
        );

        $recordB = $this->createAttendanceRecord(
            $userB,
            '2026-12-13',
            '08:30:00',
            '17:30:00',
            [
                ['12:00:00', '12:45:00'],
            ]
        );

        $recordC = $this->createAttendanceRecord(
            $userC,
            '2026-12-13',
            '10:00:00',
            '19:00:00',
            [
                ['12:00:00', '13:00:00'],
                ['15:00:00', '15:15:00'],
            ]
        );

        // 対象日以外の勤怠情報。
        $this->createAttendanceRecord(
            $userA,
            '2026-12-12',
            '07:00:00',
            '16:00:00'
        );

        // 管理者自身の勤怠情報。
        $this->createAttendanceRecord(
            $admin,
            '2026-12-13',
            '06:00:00',
            '15:00:00'
        );

        $response = $this->get('/admin/attendance/list');

        $response->assertOk()
            ->assertViewIs('admin.admin-attendance-list')
            ->assertViewHas('users', function ($users) {
                return $users->count() === 3;
            })
            ->assertViewHas(
                'attendanceRecords',
                function ($records) use ($recordA, $recordB, $recordC) {
                    return $records->count() === 3
                        && $records->contains('id', $recordA->id)
                        && $records->contains('id', $recordB->id)
                        && $records->contains('id', $recordC->id);
                }
            );

        $response->assertSeeInOrder([
            'テストユーザーA',
            '09:00',
            '18:00',
            '01:00',
            '08:00',
        ]);

        $response->assertSeeInOrder([
            'テストユーザーB',
            '08:30',
            '17:30',
            '00:45',
            '08:15',
        ]);

        $response->assertSeeInOrder([
            'テストユーザーC',
            '10:00',
            '19:00',
            '01:15',
            '07:45',
        ]);

        $response->assertDontSee('07:00')
            ->assertDontSee('16:00')
            ->assertDontSee('06:00');

        $this->travelBack();
    }

    /**
     * 12-2：現在の日付が表示される。
     */
    public function test_current_date_is_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 10, 0, 0, 'Asia/Tokyo')
        );

        $this->loginAsAdmin();

        $this->get('/admin/attendance/list')
            ->assertOk()
            ->assertSee('2026年12月13日の勤怠')
            ->assertSee('2026/12/13');

        $this->travelBack();
    }

    /**
     * 12-3：前日の勤怠情報が表示される。
     */
    public function test_previous_day_attendance_is_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 20, 0, 0, 'Asia/Tokyo')
        );

        $this->loginAsAdmin();

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->createAttendanceRecord(
            $user,
            '2026-12-13',
            '09:00:00',
            '18:00:00'
        );

        $previousRecord = $this->createAttendanceRecord(
            $user,
            '2026-12-12',
            '07:30:00',
            '16:30:00',
            [
                ['12:00:00', '13:00:00'],
            ]
        );

        $this->get('/admin/attendance/list')
            ->assertOk()
            ->assertSee('href="?date=2026-12-12"', false);

        $this->get('/admin/attendance/list?date=2026-12-12')
            ->assertOk()
            ->assertSee('2026年12月12日の勤怠')
            ->assertSee('2026/12/12')
            ->assertSeeInOrder([
                $user->name,
                '07:30',
                '16:30',
                '01:00',
                '08:00',
            ])
            ->assertDontSee('09:00')
            ->assertDontSee('18:00')
            ->assertViewHas(
                'attendanceRecords',
                function ($records) use ($previousRecord) {
                    return $records->count() === 1
                        && $records->first()->id === $previousRecord->id;
                }
            );

        $this->travelBack();
    }

    /**
     * 12-4：翌日の勤怠情報が表示される。
     */
    public function test_next_day_attendance_is_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 20, 0, 0, 'Asia/Tokyo')
        );

        $this->loginAsAdmin();

        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->createAttendanceRecord(
            $user,
            '2026-12-13',
            '09:00:00',
            '18:00:00'
        );

        $nextRecord = $this->createAttendanceRecord(
            $user,
            '2026-12-14',
            '10:30:00',
            '19:30:00',
            [
                ['13:00:00', '13:45:00'],
            ]
        );

        $this->get('/admin/attendance/list')
            ->assertOk()
            ->assertSee('href="?date=2026-12-14"', false);

        $this->get('/admin/attendance/list?date=2026-12-14')
            ->assertOk()
            ->assertSee('2026年12月14日の勤怠')
            ->assertSee('2026/12/14')
            ->assertSeeInOrder([
                $user->name,
                '10:30',
                '19:30',
                '00:45',
                '08:15',
            ])
            ->assertDontSee('09:00')
            ->assertDontSee('18:00')
            ->assertViewHas(
                'attendanceRecords',
                function ($records) use ($nextRecord) {
                    return $records->count() === 1
                        && $records->first()->id === $nextRecord->id;
                }
            );

        $this->travelBack();
    }
}
