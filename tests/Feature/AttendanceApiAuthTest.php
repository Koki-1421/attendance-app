<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class AttendanceApiAuthTest extends TestCase
{
    use RefreshDatabase;

    private const BASE_URL = '/api/v1/attendance-records';

    /**
     * テスト用ユーザーを作成する。
     */
    private function createUser(bool $isAdmin = false): User
    {
        return User::factory()->create([
            'admin_status' => $isAdmin,
        ]);
    }

    /**
     * テスト用勤怠記録を作成する。
     */
    private function createAttendance(User $user): AttendanceRecord
    {
        return $user->attendanceRecords()->create([
            'date' => '2026-12-01',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '通常勤務',
        ]);
    }

    public function test_guest_cannot_write_attendance_records(): void
    {
        $user = $this->createUser();
        $record = $this->createAttendance($user);
        $url = self::BASE_URL.'/'.$record->id;

        $expected = [
            'message' => 'Unauthenticated.',
        ];

        $this->postJson(self::BASE_URL, [
            'date' => '2026-12-02',
            'clock_in' => '09:00:00',
        ])
            ->assertUnauthorized()
            ->assertExactJson($expected);

        $this->putJson($url, [
            'comment' => '未認証更新',
        ])
            ->assertUnauthorized()
            ->assertExactJson($expected);

        $this->patchJson($url, [
            'comment' => '未認証更新',
        ])
            ->assertUnauthorized()
            ->assertExactJson($expected);

        $this->deleteJson($url)
            ->assertUnauthorized()
            ->assertExactJson($expected);

        $this->assertDatabaseCount('attendance_records', 1);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'comment' => '通常勤務',
        ]);
    }

    public function test_owner_can_update_and_delete_attendance(): void
    {
        $user = $this->createUser();
        $record = $this->createAttendance($user);

        Sanctum::actingAs($user, ['*']);

        $url = self::BASE_URL.'/'.$record->id;

        $this->putJson($url, [
            'comment' => '本人による更新',
        ])
            ->assertOk()
            ->assertJsonPath(
                'data.comment',
                '本人による更新'
            );

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'comment' => '本人による更新',
        ]);

        $this->deleteJson($url)
            ->assertNoContent();

        $this->assertDatabaseMissing('attendance_records', [
            'id' => $record->id,
        ]);
    }

    public function test_other_user_cannot_update_or_delete_attendance(): void
    {
        $owner = $this->createUser();
        $otherUser = $this->createUser();
        $record = $this->createAttendance($owner);

        Sanctum::actingAs($otherUser, ['*']);

        $url = self::BASE_URL.'/'.$record->id;

        $expected = [
            'error' => 'この操作を実行する権限がありません。',
        ];

        $this->putJson($url, [
            'comment' => '他人による更新',
        ])
            ->assertForbidden()
            ->assertExactJson($expected);

        $this->patchJson($url, [
            'clock_in' => null,
        ])
            ->assertForbidden()
            ->assertExactJson($expected);

        $this->deleteJson($url)
            ->assertForbidden()
            ->assertExactJson($expected);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'user_id' => $owner->id,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '通常勤務',
        ]);
    }

    public function test_admin_can_update_and_delete_other_users_attendance(): void
    {
        $owner = $this->createUser();
        $admin = $this->createUser(true);
        $record = $this->createAttendance($owner);

        Sanctum::actingAs($admin, ['*']);

        $url = self::BASE_URL.'/'.$record->id;

        $this->patchJson($url, [
            'comment' => '管理者による更新',
        ])
            ->assertOk()
            ->assertJsonPath(
                'data.comment',
                '管理者による更新'
            )
            ->assertJsonPath('data.user_id', $owner->id);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $record->id,
            'user_id' => $owner->id,
            'comment' => '管理者による更新',
        ]);

        $this->deleteJson($url)
            ->assertNoContent();

        $this->assertDatabaseMissing('attendance_records', [
            'id' => $record->id,
        ]);
    }

    public function test_valid_bearer_token_authenticates_user(): void
    {
        $user = $this->createUser();

        $token = $user->createToken(
            'test-token',
            ['*'],
            now()->addHour()
        );

        $plainTextToken = $token->plainTextToken;

        $this->assertDatabaseHas('personal_access_tokens', [
            'id' => $token->accessToken->id,
            'tokenable_id' => $user->id,
            'token' => hash(
                'sha256',
                explode('|', $plainTextToken, 2)[1]
            ),
        ]);

        $this->withToken($plainTextToken)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }

    public function test_revoked_token_is_rejected(): void
    {
        $user = $this->createUser();

        $token = $user->createToken('revoked-token');

        $plainTextToken = $token->plainTextToken;

        $token->accessToken->delete();

        $this->withToken($plainTextToken)
            ->getJson('/api/user')
            ->assertUnauthorized()
            ->assertExactJson([
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_expired_token_is_rejected(): void
    {
        $user = $this->createUser();

        $token = $user->createToken(
            'expired-token',
            ['*'],
            now()->subMinute()
        );

        $this->withToken($token->plainTextToken)
            ->getJson('/api/user')
            ->assertUnauthorized()
            ->assertExactJson([
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_invalid_token_is_rejected(): void
    {
        $this->withToken('invalid-token')
            ->getJson('/api/user')
            ->assertUnauthorized()
            ->assertExactJson([
                'message' => 'Unauthenticated.',
            ]);
    }

    public function test_user_response_does_not_expose_secrets(): void
    {
        $user = $this->createUser();

        $user->forceFill([
            'two_factor_secret' => 'test-secret',
            'two_factor_recovery_codes' => 'test-recovery-codes',
        ])->save();

        Sanctum::actingAs($user, ['*']);

        $this->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id)
            ->assertJsonMissingPath('password')
            ->assertJsonMissingPath('remember_token')
            ->assertJsonMissingPath('two_factor_secret')
            ->assertJsonMissingPath('two_factor_recovery_codes');
    }
}
