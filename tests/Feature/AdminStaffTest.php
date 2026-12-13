<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminStaffTest extends TestCase
{
    use RefreshDatabase;

    private function loginAsAdmin(): User
    {
        $admin = User::factory()->create([
            'name' => 'テスト管理者',
            'email' => 'admin@example.com',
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
     * 14-1：全一般ユーザーの名前とメールアドレスが表示される。
     */
    public function test_all_staff_information_is_displayed(): void
    {
        $admin = $this->loginAsAdmin();

        $userA = User::factory()->create([
            'name' => 'テストユーザーA',
            'email' => 'user-a@example.com',
            'admin_status' => false,
        ]);

        $userB = User::factory()->create([
            'name' => 'テストユーザーB',
            'email' => 'user-b@example.com',
            'admin_status' => false,
        ]);

        $userC = User::factory()->create([
            'name' => 'テストユーザーC',
            'email' => 'user-c@example.com',
            'admin_status' => false,
        ]);

        $response = $this->get('/admin/staff/list');

        $response->assertOk()
            ->assertViewIs('admin.staff-list')
            ->assertViewHas(
                'users',
                function ($users) use ($userA, $userB, $userC) {
                    return $users->count() === 3
                        && $users->contains('id', $userA->id)
                        && $users->contains('id', $userB->id)
                        && $users->contains('id', $userC->id);
                }
            );

        foreach ([$userA, $userB, $userC] as $user) {
            $url = route('admin.staff.attendance.list', [
                'id' => $user->id,
            ]);

            $response->assertSeeInOrder([
                $user->name,
                $user->email,
            ]);

            $response->assertSee(
                'href="' . $url . '"',
                false
            );
        }

        $response->assertDontSee($admin->name)
            ->assertDontSee($admin->email);
    }

    /**
     * 14-2：選択したスタッフの勤怠情報が正確に表示される。
     */
    public function test_selected_staff_attendance_is_displayed(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 20, 0, 0, 'Asia/Tokyo')
        );

        $this->loginAsAdmin();

        $user = User::factory()->create([
            'name' => 'テストユーザーA',
            'admin_status' => false,
        ]);

        $otherUser = User::factory()->create([
            'name' => 'テストユーザーB',
            'admin_status' => false,
        ]);

        $recordA = $this->createAttendanceRecord(
            $user,
            '2026-12-10',
            '09:00:00',
            '18:00:00',
            [
                ['12:00:00', '13:00:00'],
            ]
        );

        $recordB = $this->createAttendanceRecord(
            $user,
            '2026-12-11',
            '08:30:00',
            '17:30:00',
            [
                ['12:00:00', '12:30:00'],
                ['15:00:00', '15:15:00'],
            ]
        );

        // 選択していないスタッフの勤怠情報。
        $this->createAttendanceRecord(
            $otherUser,
            '2026-12-10',
            '06:45:00',
            '15:45:00'
        );

        // 対象月以外の勤怠情報。
        $this->createAttendanceRecord(
            $user,
            '2026-11-10',
            '07:30:00',
            '16:30:00'
        );

        $url = route('admin.staff.attendance.list', [
            'id' => $user->id,
        ]);

        $this->get('/admin/staff/list')
            ->assertOk()
            ->assertSee('href="' . $url . '"', false);

        $response = $this->get($url);

        $response->assertOk()
            ->assertViewIs('admin.staff-attendance-list')
            ->assertSee('テストユーザーAさんの勤怠')
            ->assertSee('2026/12')
            ->assertViewHas('user', function ($viewUser) use ($user) {
                return $viewUser->id === $user->id;
            });

        $response->assertSeeInOrder([
            '12/10(木)',
            '09:00',
            '18:00',
            '01:00',
            '08:00',
        ]);

        $response->assertSeeInOrder([
            '12/11(金)',
            '08:30',
            '17:30',
            '00:45',
            '08:15',
        ]);

        $response->assertDontSee('06:45')
            ->assertDontSee('15:45')
            ->assertDontSee('07:30')
            ->assertDontSee('16:30')
            ->assertDontSee($otherUser->name);

        $response->assertViewHas(
            'formattedAttendanceRecords',
            function ($records) use ($recordA, $recordB) {
                $registeredRecords = collect($records)
                    ->whereNotNull('id');

                return count($records) === 31
                    && $registeredRecords->count() === 2
                    && $registeredRecords->contains('id', $recordA->id)
                    && $registeredRecords->contains('id', $recordB->id);
            }
        );

        $this->travelBack();
    }

    /**
     * 14-3：前月の勤怠情報が表示される。
     */
    public function test_previous_month_attendance_is_displayed(): void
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
            '2026-12-10',
            '09:15:00',
            '18:15:00'
        );

        $previousRecord = $this->createAttendanceRecord(
            $user,
            '2026-11-10',
            '07:30:00',
            '16:30:00',
            [
                ['12:00:00', '13:00:00'],
            ]
        );

        $url = route('admin.staff.attendance.list', [
            'id' => $user->id,
        ]);

        $this->get($url)
            ->assertOk()
            ->assertSee('2026/12')
            ->assertSee('href="?date=2026-11-01"', false);

        $this->get($url . '?date=2026-11-01')
            ->assertOk()
            ->assertSee($user->name . 'さんの勤怠')
            ->assertSee('2026/11')
            ->assertSeeInOrder([
                '11/10(火)',
                '07:30',
                '16:30',
                '01:00',
                '08:00',
            ])
            ->assertDontSee('09:15')
            ->assertDontSee('18:15')
            ->assertViewHas(
                'formattedAttendanceRecords',
                function ($records) use ($previousRecord) {
                    $registeredRecords = collect($records)
                        ->whereNotNull('id');

                    return count($records) === 30
                        && $registeredRecords->count() === 1
                        && $registeredRecords->first()['id']
                            === $previousRecord->id;
                }
            );

        $this->travelBack();
    }

    /**
     * 14-4：翌月の勤怠情報が表示される。
     */
    public function test_next_month_attendance_is_displayed(): void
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
            '2026-12-10',
            '09:15:00',
            '18:15:00'
        );

        $nextRecord = $this->createAttendanceRecord(
            $user,
            '2027-01-10',
            '10:30:00',
            '19:30:00',
            [
                ['13:00:00', '13:45:00'],
            ]
        );

        $url = route('admin.staff.attendance.list', [
            'id' => $user->id,
        ]);

        $this->get($url)
            ->assertOk()
            ->assertSee('2026/12')
            ->assertSee('href="?date=2027-01-01"', false);

        $this->get($url . '?date=2027-01-01')
            ->assertOk()
            ->assertSee($user->name . 'さんの勤怠')
            ->assertSee('2027/01')
            ->assertSeeInOrder([
                '01/10(日)',
                '10:30',
                '19:30',
                '00:45',
                '08:15',
            ])
            ->assertDontSee('09:15')
            ->assertDontSee('18:15')
            ->assertViewHas(
                'formattedAttendanceRecords',
                function ($records) use ($nextRecord) {
                    $registeredRecords = collect($records)
                        ->whereNotNull('id');

                    return count($records) === 31
                        && $registeredRecords->count() === 1
                        && $registeredRecords->first()['id']
                            === $nextRecord->id;
                }
            );

        $this->travelBack();
    }

    /**
     * 14-5：選択した勤怠情報の詳細画面へ遷移できる。
     */
    public function test_admin_can_open_staff_attendance_detail(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 20, 0, 0, 'Asia/Tokyo')
        );

        $this->loginAsAdmin();

        $user = User::factory()->create([
            'name' => 'テストユーザーA',
            'admin_status' => false,
        ]);

        $attendanceRecord = $this->createAttendanceRecord(
            $user,
            '2026-12-10',
            '09:00:00',
            '18:00:00',
            [
                ['12:00:00', '13:00:00'],
            ]
        );

        $otherRecord = $this->createAttendanceRecord(
            $user,
            '2026-12-11',
            '08:30:00',
            '17:30:00'
        );

        $listUrl = route('admin.staff.attendance.list', [
            'id' => $user->id,
        ]);

        $detailUrl = route('admin.attendance.show', [
            'id' => $attendanceRecord->id,
        ]);

        $otherDetailUrl = route('admin.attendance.show', [
            'id' => $otherRecord->id,
        ]);

        $this->get($listUrl)
            ->assertOk()
            ->assertSee('href="' . $detailUrl . '"', false)
            ->assertSee('href="' . $otherDetailUrl . '"', false);

        $this->get($detailUrl)
            ->assertOk()
            ->assertViewIs('admin.admin-detail')
            ->assertViewHas(
                'attendanceRecord',
                function ($data) use ($attendanceRecord) {
                    return $data['id'] === $attendanceRecord->id;
                }
            )
            ->assertSee('value="テストユーザーA"', false)
            ->assertSee('value="2026年"', false)
            ->assertSee('value="12月10日"', false)
            ->assertSee('value="09:00"', false)
            ->assertSee('value="18:00"', false)
            ->assertSee('value="12:00"', false)
            ->assertSee('value="13:00"', false)
            ->assertDontSee('value="12月11日"', false);

        $this->travelBack();
    }
}