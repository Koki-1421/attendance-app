<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Testing\TestResponse;
use Tests\TestCase;

class AttendanceExportTest extends TestCase
{
    use RefreshDatabase;

    private const EXPORT_URL = '/export';

    private const CSV_HEADER = [
        '日付',
        '出勤',
        '退勤',
        '休憩',
        '合計',
    ];

    private function createUser(bool $isAdmin = false): User
    {
        return User::factory()->create([
            'admin_status' => $isAdmin,
        ]);
    }

    private function loginAsAdmin(): User
    {
        $admin = $this->createUser(true);

        $this->actingAs($admin);

        return $admin;
    }

    /**
     * テスト用の勤怠記録を作成する。
     */
    private function createAttendance(
        User $user,
        string $date,
        string $clockIn = '09:00:00',
        ?string $clockOut = '18:00:00',
        array $breaks = []
    ): AttendanceRecord {
        $record = $user->attendanceRecords()->create([
            'date' => $date,
            'clock_in' => $clockIn,
            'clock_out' => $clockOut,
        ]);

        foreach ($breaks as $break) {
            $record->breaks()->create([
                'break_in' => $break[0],
                'break_out' => $break[1],
            ]);
        }

        return $record;
    }

    /**
     * CSVレスポンスを二次元配列に変換する。
     */
    private function parseCsv(TestResponse $response): array
    {
        $content = $response->streamedContent();

        $this->assertStringStartsWith(
            "\xEF\xBB\xBF",
            $content
        );

        $stream = fopen('php://temp', 'w+');

        fwrite($stream, substr($content, 3));

        rewind($stream);

        $rows = [];

        while (($row = fgetcsv(
            $stream,
            0,
            ',',
            '"',
            ''
        )) !== false) {
            $rows[] = $row;
        }

        fclose($stream);

        return $rows;
    }

    public function test_admin_can_download_utf8_csv(): void
    {
        $this->loginAsAdmin();

        $user = $this->createUser();

        $response = $this->post(self::EXPORT_URL, [
            'user_id' => $user->id,
            'year_month' => '2026-11',
        ]);

        $response
            ->assertOk()
            ->assertDownload(
                "attendance_{$user->id}_2026-11.csv"
            )
            ->assertHeader(
                'Content-Type',
                'text/csv; charset=UTF-8'
            );

        $rows = $this->parseCsv($response);

        $this->assertSame(self::CSV_HEADER, $rows[0]);
    }

    public function test_csv_contains_only_selected_staff_and_month(): void
    {
        $this->loginAsAdmin();

        $user = $this->createUser();
        $otherUser = $this->createUser();

        $this->createAttendance(
            $user,
            '2026-11-10',
            '09:00:00',
            '18:00:00',
            [
                ['12:00:00', '13:00:00'],
            ]
        );

        $this->createAttendance(
            $user,
            '2026-11-11',
            '08:30:00',
            '17:30:00',
            [
                ['12:00:00', '12:30:00'],
                ['15:00:00', '15:15:00'],
            ]
        );

        $this->createAttendance(
            $user,
            '2026-11-12',
            '09:15:00',
            null
        );

        $this->createAttendance(
            $otherUser,
            '2026-11-13',
            '06:45:00',
            '15:45:00'
        );

        $this->createAttendance(
            $user,
            '2026-12-10',
            '07:30:00',
            '16:30:00'
        );

        $response = $this->post(self::EXPORT_URL, [
            'user_id' => $user->id,
            'year_month' => '2026-11',
        ])->assertOk();

        $rows = $this->parseCsv($response);

        $this->assertCount(31, $rows);

        $this->assertSame(self::CSV_HEADER, $rows[0]);

        $this->assertSame([
            '11/10(火)',
            '09:00',
            '18:00',
            '01:00',
            '08:00',
        ], $rows[10]);

        $this->assertSame([
            '11/11(水)',
            '08:30',
            '17:30',
            '00:45',
            '08:15',
        ], $rows[11]);

        $this->assertSame([
            '11/12(木)',
            '09:15',
            '',
            '00:00',
            '',
        ], $rows[12]);

        $this->assertSame([
            '11/13(金)',
            '',
            '',
            '',
            '',
        ], $rows[13]);

        $this->assertNotContains(
            '07:30',
            array_column($rows, 1)
        );

        $this->assertNotContains(
            '06:45',
            array_column($rows, 1)
        );

        $this->assertDatabaseCount('attendance_records', 5);
        $this->assertDatabaseCount('breaks', 3);
    }

    public function test_empty_month_exports_blank_rows(): void
    {
        $this->loginAsAdmin();

        $user = $this->createUser();

        $response = $this->post(self::EXPORT_URL, [
            'user_id' => $user->id,
            'year_month' => '2028-02',
        ])->assertOk();

        $rows = $this->parseCsv($response);

        // うるう年の2月29日分とヘッダー1行。
        $this->assertCount(30, $rows);

        $this->assertSame(self::CSV_HEADER, $rows[0]);

        $this->assertSame([
            '02/01(火)',
            '',
            '',
            '',
            '',
        ], $rows[1]);

        $this->assertSame([
            '02/29(火)',
            '',
            '',
            '',
            '',
        ], $rows[29]);

        foreach (array_slice($rows, 1) as $row) {
            $this->assertSame(
                ['', '', '', ''],
                array_slice($row, 1)
            );
        }
    }

    public function test_guest_cannot_export_csv(): void
    {
        $user = $this->createUser();

        $this->post(self::EXPORT_URL, [
            'user_id' => $user->id,
            'year_month' => '2026-11',
        ])->assertRedirect('/login');
    }

    public function test_general_user_cannot_export_csv(): void
    {
        $user = $this->createUser();

        $this->actingAs($user)
            ->post(self::EXPORT_URL, [
                'user_id' => $user->id,
                'year_month' => '2026-11',
            ])
            ->assertForbidden();
    }

    public function test_unverified_admin_cannot_export_csv(): void
    {
        $admin = User::factory()->unverified()->create([
            'admin_status' => true,
        ]);

        $user = $this->createUser();

        $this->actingAs($admin)
            ->post(self::EXPORT_URL, [
                'user_id' => $user->id,
                'year_month' => '2026-11',
            ])
            ->assertRedirect(route('verification.notice'));
    }

    public function test_invalid_export_parameters_are_rejected(): void
    {
        $this->loginAsAdmin();

        $user = $this->createUser();

        $this->postJson(self::EXPORT_URL, [])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'user_id',
                'year_month',
            ]);

        $this->postJson(self::EXPORT_URL, [
            'user_id' => 'invalid',
            'year_month' => '2026-13',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors([
                'user_id',
                'year_month',
            ]);

        $this->postJson(self::EXPORT_URL, [
            'user_id' => $user->id,
            'year_month' => '2026-11-10',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('year_month');
    }

    public function test_invalid_staff_ids_are_rejected(): void
    {
        $admin = $this->loginAsAdmin();

        $this->postJson(self::EXPORT_URL, [
            'user_id' => 999999,
            'year_month' => '2026-11',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');

        $this->postJson(self::EXPORT_URL, [
            'user_id' => $admin->id,
            'year_month' => '2026-11',
        ])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('user_id');
    }
}
