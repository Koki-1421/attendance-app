<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceApiWriteTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_URL = '/api/v1/attendance-records';

    /**
     * 認証済みの一般ユーザーを作成する。
     */
    private function authenticateUser(): User
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        Sanctum::actingAs($user, ['*']);

        return $user;
    }

    /**
     * テスト用の勤怠記録を作成する。
     */
    private function createAttendance(
        User $user,
        string $date = '2026-12-01'
    ): AttendanceRecord {
        return $user->attendanceRecords()->create([
            'date' => $date,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '通常勤務',
        ]);
    }

    public function test_attendance_can_be_created(): void
    {
        $user = $this->authenticateUser();
        $otherUser = User::factory()->create();

        $this->postJson(self::BASE_URL, [
            'user_id' => $otherUser->id,
            'date' => '2026-12-01',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '通常勤務',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user_id', $user->id)
            ->assertJsonPath('data.date', '2026-12-01')
            ->assertJsonPath('data.clock_in', '09:00:00')
            ->assertJsonPath('data.total_time', '09:00');

        $this->assertDatabaseHas('attendance_records', [
            'user_id' => $user->id,
            'date' => '2026-12-01',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '通常勤務',
        ]);

        $this->assertDatabaseMissing('attendance_records', [
            'user_id' => $otherUser->id,
            'date' => '2026-12-01',
        ]);
    }

    public function test_required_fields_return_japanese_errors(): void
    {
        $this->authenticateUser();

        $this->postJson(self::BASE_URL, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['date', 'clock_in'])
            ->assertJsonPath(
                'errors.date.0',
                '勤怠日は必須です。'
            )
            ->assertJsonPath(
                'errors.clock_in.0',
                '出勤時刻は必須です。'
            );

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_attendance_can_be_updated(): void
    {
        $user = $this->authenticateUser();
        $record = $this->createAttendance($user);

        $this->putJson(self::BASE_URL.'/'.$record->id, [
            'date' => '2026-12-02',
            'clock_in' => '08:30:00',
            'clock_out' => '18:30:00',
            'comment' => '更新済み',
        ])
            ->assertOk()
            ->assertJsonPath('data.id', $record->id)
            ->assertJsonPath('data.date', '2026-12-02')
            ->assertJsonPath('data.clock_in', '08:30:00')
            ->assertJsonPath('data.clock_out', '18:30:00')
            ->assertJsonPath('data.comment', '更新済み');

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'date' => '2026-12-02',
            'clock_in' => '08:30:00',
            'clock_out' => '18:30:00',
            'comment' => '更新済み',
        ]);

        $this->putJson(self::BASE_URL.'/99999', [
            'comment' => '存在しない勤怠',
        ])
            ->assertNotFound()
            ->assertExactJson([
                'error' => '勤怠情報が見つかりませんでした。',
            ]);
    }

    public function test_attendance_can_be_deleted(): void
    {
        $user = $this->authenticateUser();
        $record = $this->createAttendance($user);

        $this->deleteJson(self::BASE_URL.'/'.$record->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('attendance_records', [
            'id' => $record->id,
        ]);

        $this->deleteJson(self::BASE_URL.'/99999')
            ->assertNotFound()
            ->assertExactJson([
                'error' => '勤怠情報が見つかりませんでした。',
            ]);
    }

    public function test_duplicate_attendance_is_rejected(): void
    {
        $user = $this->authenticateUser();

        $this->createAttendance($user);

        $this->postJson(self::BASE_URL, [
            'date' => '2026-12-01',
            'clock_in' => '09:00:00',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.date.0',
                'この日付の勤怠は既に登録されています。'
            );

        $this->assertDatabaseCount('attendance_records', 1);

        $otherUser = $this->authenticateUser();

        $this->postJson(self::BASE_URL, [
            'date' => '2026-12-01',
            'clock_in' => '09:00:00',
        ])
            ->assertCreated()
            ->assertJsonPath('data.user_id', $otherUser->id)
            ->assertJsonPath('data.clock_out', null)
            ->assertJsonPath('data.total_time', null);

        $this->assertDatabaseCount('attendance_records', 2);
    }

    public function test_invalid_attendance_data_is_rejected(): void
    {
        $this->authenticateUser();

        $this->postJson(self::BASE_URL, [
            'date' => 'invalid',
            'clock_in' => '09:00',
            'clock_out' => '18:00',
            'comment' => str_repeat('a', 256),
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'date',
                'clock_in',
                'clock_out',
                'comment',
            ])
            ->assertJsonPath(
                'errors.date.0',
                '勤怠日は YYYY-MM-DD 形式で指定してください。'
            )
            ->assertJsonPath(
                'errors.clock_in.0',
                '出勤時刻は HH:MM:SS 形式で指定してください。'
            )
            ->assertJsonPath(
                'errors.clock_out.0',
                '退勤時刻は HH:MM:SS 形式で指定してください。'
            )
            ->assertJsonPath(
                'errors.comment.0',
                '備考は 255 文字以内で入力してください。'
            );

        $this->postJson(self::BASE_URL, [
            'date' => '2026-12-01',
            'clock_in' => '09:00:00',
            'clock_out' => '08:00:00',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.clock_out.0',
                '退勤時刻は出勤時刻より後の時刻を指定してください。'
            );

        $this->assertDatabaseCount('attendance_records', 0);
    }

    public function test_attendance_supports_partial_updates(): void
    {
        $user = $this->authenticateUser();
        $record = $this->createAttendance($user);

        $this->patchJson(self::BASE_URL.'/'.$record->id, [
            'comment' => '備考のみ変更',
        ])
            ->assertOk()
            ->assertJsonPath('data.comment', '備考のみ変更')
            ->assertJsonPath('data.date', '2026-12-01')
            ->assertJsonPath('data.clock_in', '09:00:00')
            ->assertJsonPath('data.clock_out', '18:00:00');

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'date' => '2026-12-01',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '備考のみ変更',
        ]);

        $this->patchJson(self::BASE_URL.'/'.$record->id, [
            'comment' => null,
        ])
            ->assertOk()
            ->assertJsonPath('data.comment', null);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'comment' => null,
        ]);
    }

    public function test_partial_update_validates_time_consistency(): void
    {
        $user = $this->authenticateUser();
        $record = $this->createAttendance($user);

        $this->patchJson(self::BASE_URL.'/'.$record->id, [
            'clock_out' => '08:00:00',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.clock_out.0',
                '退勤時刻は出勤時刻より後の時刻を指定してください。'
            );

        $this->patchJson(self::BASE_URL.'/'.$record->id, [
            'clock_in' => '19:00:00',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors(['clock_out']);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->patchJson(self::BASE_URL.'/'.$record->id, [
            'clock_out' => '19:00:00',
        ])
            ->assertOk()
            ->assertJsonPath('data.clock_in', '09:00:00')
            ->assertJsonPath('data.clock_out', '19:00:00');

        $this->patchJson(self::BASE_URL.'/'.$record->id, [
            'clock_out' => null,
        ])
            ->assertOk()
            ->assertJsonPath('data.clock_out', null)
            ->assertJsonPath('data.total_time', null);

        $this->patchJson(self::BASE_URL.'/'.$record->id, [
            'clock_in' => null,
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.clock_in.0',
                '出勤時刻は必須です。'
            );
    }

    public function test_update_unique_rule_ignores_current_record(): void
    {
        $user = $this->authenticateUser();

        $record = $this->createAttendance($user, '2026-12-01');
        $this->createAttendance($user, '2026-12-02');

        $this->putJson(self::BASE_URL.'/'.$record->id, [
            'date' => '2026-12-01',
        ])
            ->assertOk();

        $this->putJson(self::BASE_URL.'/'.$record->id, [
            'date' => '2026-12-02',
        ])
            ->assertUnprocessable()
            ->assertJsonPath(
                'errors.date.0',
                'この日付の勤怠は既に登録されています。'
            );

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'date' => '2026-12-01',
        ]);

        $this->assertDatabaseCount('attendance_records', 2);
    }

    public function test_deleting_attendance_cascades_related_records(): void
    {
        $user = $this->authenticateUser();
        $record = $this->createAttendance($user);

        $break = $record->breaks()->create([
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $application = $record->attendanceCorrectRequests()->create([
            'user_id' => $user->id,
            'new_date' => '2026-12-01',
            'new_clock_in' => '08:30:00',
            'new_clock_out' => '18:00:00',
            'comment' => '出勤時刻の修正',
            'approval_status' => '承認待ち',
            'application_date' => now(),
        ]);

        $proposalBreak = $application->proposalBreaks()->create([
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $otherRecord = $this->createAttendance(
            $user,
            '2026-12-02'
        );

        $this->deleteJson(self::BASE_URL.'/'.$record->id)
            ->assertNoContent();

        $this->assertDatabaseMissing('attendance_records', [
            'id' => $record->id,
        ]);

        $this->assertDatabaseMissing('breaks', [
            'id' => $break->id,
        ]);

        $this->assertDatabaseMissing('attendance_correct_requests', [
            'id' => $application->id,
        ]);

        $this->assertDatabaseMissing('proposal_breaks', [
            'id' => $proposalBreak->id,
        ]);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $otherRecord->id,
        ]);

        $this->assertDatabaseHas('users', [
            'id' => $user->id,
        ]);
    }
}
