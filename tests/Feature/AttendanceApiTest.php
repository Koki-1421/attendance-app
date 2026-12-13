<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AttendanceApiTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_URL = '/api/v1/attendance-records';

    /**
     * テスト用の勤怠記録を作成する。
     */
    private function createAttendance(
        User $user,
        string $date
    ): AttendanceRecord {
        return $user->attendanceRecords()->create([
            'date' => $date,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);
    }

    public function test_attendance_list_is_returned_as_json(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $record = $this->createAttendance($user, '2026-11-20');

        $record->breaks()->create([
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $this->getJson(self::BASE_URL)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'user_id',
                        'user_name',
                        'date',
                        'clock_in',
                        'clock_out',
                        'total_time',
                        'total_break_time',
                        'comment',
                    ],
                ],
                'links',
                'meta' => [
                    'current_page',
                    'last_page',
                    'per_page',
                    'total',
                ],
            ])
            ->assertJsonPath('data.0.id', $record->id)
            ->assertJsonPath('data.0.user_name', $user->name)
            ->assertJsonPath('data.0.total_time', '08:00')
            ->assertJsonPath('data.0.total_break_time', '01:00')
            ->assertJsonMissingPath('data.0.breaks')
            ->assertJsonMissingPath('data.0.applications')
            ->assertJsonPath('meta.per_page', 20)
            ->assertJsonPath('meta.total', 1);
    }

    public function test_attendance_detail_includes_related_data(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $record = $this->createAttendance($user, '2026-11-20');

        $break = $record->breaks()->create([
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $application = $record->attendanceCorrectRequests()->create([
            'user_id' => $user->id,
            'new_date' => '2026-11-20',
            'new_clock_in' => '08:30:00',
            'new_clock_out' => '18:00:00',
            'comment' => '出勤時刻の修正',
            'approval_status' => '承認待ち',
            'application_date' => now(),
        ]);

        $this->getJson(self::BASE_URL.'/'.$record->id)
            ->assertOk()
            ->assertJsonPath('data.id', $record->id)
            ->assertJsonPath('data.user.id', $user->id)
            ->assertJsonPath('data.user.name', $user->name)
            ->assertJsonMissingPath('data.user.email')
            ->assertJsonCount(1, 'data.breaks')
            ->assertJsonPath('data.breaks.0.id', $break->id)
            ->assertJsonPath('data.breaks.0.break_in', '12:00:00')
            ->assertJsonCount(1, 'data.applications')
            ->assertJsonPath('data.applications.0.id', $application->id)
            ->assertJsonPath(
                'data.applications.0.approval_status',
                '承認待ち'
            );
    }

    public function test_missing_attendance_returns_error_json(): void
    {
        $this->getJson(self::BASE_URL.'/99999')
            ->assertNotFound()
            ->assertExactJson([
                'error' => '勤怠情報が見つかりませんでした。',
            ]);
    }

    public function test_attendance_records_can_be_filtered(): void
    {
        $user = User::factory()->create();
        $otherUser = User::factory()->create();

        $novemberRecord = $this->createAttendance(
            $user,
            '2026-11-20'
        );

        $this->createAttendance($user, '2026-12-01');
        $this->createAttendance($otherUser, '2026-11-20');

        $this->getJson(
            self::BASE_URL.'?user_id='.$user->id
        )
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson(self::BASE_URL.'?date=2026-11-20')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson(self::BASE_URL.'?month=2026-11')
            ->assertOk()
            ->assertJsonCount(2, 'data');

        $this->getJson(
            self::BASE_URL.'?user_id='.$user->id.'&month=2026-11'
        )
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.id', $novemberRecord->id);
    }

    public function test_attendance_list_supports_pagination(): void
    {
        $user = User::factory()->create();

        foreach (range(1, 5) as $day) {
            $this->createAttendance(
                $user,
                sprintf('2026-11-%02d', $day)
            );
        }

        $this->getJson(self::BASE_URL.'?per_page=2&page=1')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 1)
            ->assertJsonPath('meta.last_page', 3)
            ->assertJsonPath('meta.per_page', 2)
            ->assertJsonPath('meta.total', 5)
            ->assertJsonPath('data.0.date', '2026-11-05');

        $this->getJson(self::BASE_URL.'?per_page=2&page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonPath('data.0.date', '2026-11-03');

        $this->getJson(self::BASE_URL.'?per_page=2&page=3')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.date', '2026-11-01');
    }

    public function test_invalid_search_parameters_are_rejected(): void
    {
        $this->getJson(
            self::BASE_URL.'?user_id=0&date=invalid&month=invalid&page=0&per_page=101'
        )
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'user_id',
                'date',
                'month',
                'page',
                'per_page',
            ])
            ->assertJsonPath(
                'errors.per_page.0',
                '取得件数は100以下で指定してください。'
            );
    }
}
