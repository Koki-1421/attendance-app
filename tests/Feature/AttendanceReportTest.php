<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceReportTest extends TestCase
{
    use RefreshDatabase;

    private const REPORT_URL = '/attendance/report';

    /**
     * 集計基準日を固定する。
     */
    protected function setUp(): void
    {
        parent::setUp();

        $this->travelTo(Carbon::parse('2026-12-25 12:00:00'));
    }

    /**
     * テスト終了時に日時を元に戻す。
     */
    protected function tearDown(): void
    {
        $this->travelBack();

        parent::tearDown();
    }

    /**
     * テスト用の一般ユーザーを作成する。
     */
    private function createUser(): User
    {
        return User::factory()->create([
            'admin_status' => false,
        ]);
    }

    /**
     * 休憩1時間を含むテスト用勤怠記録を作成する。
     */
    private function createAttendance(
        User $user,
        string $date,
        string $clockIn = '09:00:00',
        ?string $clockOut = '18:00:00'
    ): AttendanceRecord {
        $record = $user->attendanceRecords()->create([
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);

        if ($clockOut !== null) {
            $record->breaks()->create([
                'break_in' => '12:00:00',
                'break_out' => '13:00:00',
            ]);
        }

        return $record;
    }

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(self::REPORT_URL)
            ->assertRedirect('/login');
    }

    public function test_attendance_statistics_are_calculated(): void
    {
        $user = $this->createUser();

        $this->createAttendance(
            $user,
            '2026-11-20'
        );

        $this->createAttendance(
            $user,
            '2026-12-01',
            '09:00:00',
            '20:00:00'
        );

        $this->createAttendance(
            $user,
            '2026-12-02',
            '09:30:00',
            '18:00:00'
        );

        $this->createAttendance(
            $user,
            '2026-12-03',
            '09:00:00',
            '17:00:00'
        );

        $this->createAttendance(
            $user,
            '2026-12-04',
            '08:00:00',
            '21:00:00'
        );

        $response = $this->actingAs($user)
            ->get(self::REPORT_URL)
            ->assertOk()
            ->assertViewIs('reports.index')
            ->assertViewHas('summary', [
                'total_work_minutes' => 2670,
                'total_overtime_minutes' => 360,
                'avg_work_minutes' => 534,
            ])
            ->assertViewHas('anomalies', [
                'late_count' => 1,
                'early_leave_count' => 1,
                'long_work_count' => 1,
            ]);

        $monthlyTrend = $response->viewData('monthlyTrend');

        $this->assertCount(6, $monthlyTrend);

        $this->assertSame([
            'month' => '2026-11',
            'work_minutes' => 480,
            'overtime_minutes' => 0,
        ], $monthlyTrend[4]);

        $this->assertSame([
            'month' => '2026-12',
            'work_minutes' => 2190,
            'overtime_minutes' => 360,
        ], $monthlyTrend[5]);
    }

    public function test_empty_attendance_returns_zero_statistics(): void
    {
        $user = $this->createUser();

        $response = $this->actingAs($user)
            ->get(self::REPORT_URL)
            ->assertOk()
            ->assertViewHas('summary', [
                'total_work_minutes' => 0,
                'total_overtime_minutes' => 0,
                'avg_work_minutes' => 0,
            ])
            ->assertViewHas('anomalies', [
                'late_count' => 0,
                'early_leave_count' => 0,
                'long_work_count' => 0,
            ]);

        $monthlyTrend = $response->viewData('monthlyTrend');

        $this->assertCount(6, $monthlyTrend);

        foreach ($monthlyTrend as $row) {
            $this->assertSame(0, $row['work_minutes']);
            $this->assertSame(0, $row['overtime_minutes']);
        }
    }

    public function test_other_users_attendance_is_not_included(): void
    {
        $user = $this->createUser();
        $otherUser = $this->createUser();

        $this->createAttendance($user, '2026-12-01');

        $this->createAttendance(
            $otherUser,
            '2026-12-01',
            '08:00:00',
            '21:00:00'
        );

        $this->actingAs($user)
            ->get(self::REPORT_URL)
            ->assertOk()
            ->assertViewHas('summary', [
                'total_work_minutes' => 480,
                'total_overtime_minutes' => 0,
                'avg_work_minutes' => 480,
            ])
            ->assertViewHas('anomalies', [
                'late_count' => 0,
                'early_leave_count' => 0,
                'long_work_count' => 0,
            ]);
    }

    public function test_report_only_includes_six_calendar_months(): void
    {
        $user = $this->createUser();

        $this->createAttendance($user, '2026-06-30');
        $this->createAttendance($user, '2026-07-01');
        $this->createAttendance($user, '2026-12-31');
        $this->createAttendance($user, '2027-01-01');

        $response = $this->actingAs($user)
            ->get(self::REPORT_URL)
            ->assertOk()
            ->assertViewHas('summary', [
                'total_work_minutes' => 960,
                'total_overtime_minutes' => 0,
                'avg_work_minutes' => 480,
            ]);

        $monthlyTrend = $response->viewData('monthlyTrend');

        $this->assertSame([
            '2026-07',
            '2026-08',
            '2026-09',
            '2026-10',
            '2026-11',
            '2026-12',
        ], array_column($monthlyTrend, 'month'));

        $this->assertSame(480, $monthlyTrend[0]['work_minutes']);
        $this->assertSame(480, $monthlyTrend[5]['work_minutes']);
    }

    public function test_incomplete_attendance_is_excluded_from_work_totals(): void
    {
        $user = $this->createUser();

        $this->createAttendance($user, '2026-12-01');

        $this->createAttendance(
            $user,
            '2026-12-02',
            '09:30:00',
            null
        );

        $this->actingAs($user)
            ->get(self::REPORT_URL)
            ->assertOk()
            ->assertViewHas('summary', [
                'total_work_minutes' => 480,
                'total_overtime_minutes' => 0,
                'avg_work_minutes' => 480,
            ])
            ->assertViewHas('anomalies', [
                'late_count' => 1,
                'early_leave_count' => 0,
                'long_work_count' => 0,
            ]);
    }

    public function test_anomaly_thresholds_are_applied_correctly(): void
    {
        $user = $this->createUser();

        $this->createAttendance(
            $user,
            '2026-12-01',
            '09:00:00',
            '18:00:00'
        );

        $this->createAttendance(
            $user,
            '2026-12-02',
            '09:00:00',
            '20:00:00'
        );

        $this->createAttendance(
            $user,
            '2026-12-03',
            '09:01:00',
            '18:00:00'
        );

        $this->createAttendance(
            $user,
            '2026-12-04',
            '09:00:00',
            '17:59:00'
        );

        $this->createAttendance(
            $user,
            '2026-12-07',
            '09:00:00',
            '20:01:00'
        );

        $this->createAttendance(
            $user,
            '2026-11-20',
            '09:30:00',
            '21:00:00'
        );

        $this->actingAs($user)
            ->get(self::REPORT_URL)
            ->assertOk()
            ->assertViewHas('anomalies', [
                'late_count' => 1,
                'early_leave_count' => 1,
                'long_work_count' => 1,
            ]);
    }

    public function test_admin_cannot_access_personal_report(): void
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $this->actingAs($admin)
            ->get(self::REPORT_URL)
            ->assertForbidden();
    }

    public function test_unverified_user_is_redirected_to_verification(): void
    {
        $user = User::factory()->unverified()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($user)
            ->get(self::REPORT_URL)
            ->assertRedirect(route('verification.notice'));
    }

    public function test_advanced_seeder_produces_expected_report_statistics(): void
    {
        $this->seed(DatabaseSeeder::class);

        $user = User::where(
            'email',
            'user1@example.com'
        )->firstOrFail();

        $this->assertDatabaseCount('users', 3);
        $this->assertDatabaseCount('attendance_records', 122);
        $this->assertDatabaseCount('breaks', 122);

        foreach ([
            'user1@example.com' => 92,
            'user2@example.com' => 15,
            'user3@example.com' => 15,
        ] as $email => $expectedCount) {
            $seededUser = User::where('email', $email)->firstOrFail();

            $records = $seededUser->attendanceRecords()
                ->with('breaks')
                ->get();

            $this->assertCount($expectedCount, $records);

            foreach ($records as $record) {
                $this->assertCount(1, $record->breaks);
            }
        }

        $this->assertDatabaseHas('users', [
            'email' => 'user3@example.com',
            'admin_status' => true,
        ]);

        $response = $this->actingAs($user)
            ->get(self::REPORT_URL)
            ->assertOk()
            ->assertViewHas('summary', [
                'total_work_minutes' => 44640,
                'total_overtime_minutes' => 600,
                'avg_work_minutes' => 485,
            ])
            ->assertViewHas('anomalies', [
                'late_count' => 2,
                'early_leave_count' => 1,
                'long_work_count' => 1,
            ]);

        $monthlyTrend = $response->viewData('monthlyTrend');

        $this->assertSame([
            7200,
            7200,
            7200,
            7200,
            7200,
            8640,
        ], array_column($monthlyTrend, 'work_minutes'));

        $this->assertSame([
            0,
            0,
            0,
            0,
            0,
            600,
        ], array_column($monthlyTrend, 'overtime_minutes'));

        $response
            ->assertSee('744h 0m')
            ->assertSee('10h 0m')
            ->assertSee('8h 5m');
    }
}
