<?php

namespace Tests\Feature;

use App\Models\AttendanceRecord;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminAttendanceDetailTest extends TestCase
{
    use RefreshDatabase;

    private function createAttendanceRecord(): AttendanceRecord
    {
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $user = User::factory()->create([
            'name' => 'テストユーザーA',
            'admin_status' => false,
        ]);

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '通常勤務',
        ]);

        $attendanceRecord->breaks()->create([
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $attendanceRecord->breaks()->create([
            'break_in' => '15:00:00',
            'break_out' => '15:15:00',
        ]);

        $this->actingAs($admin);

        return $attendanceRecord;
    }

    private function validCorrectionData(): array
    {
        return [
            'new_clock_in' => '08:30',
            'new_clock_out' => '18:30',
            'new_break_in' => ['12:15', '15:00'],
            'new_break_out' => ['13:15', '15:30'],
            'comment' => '管理者による勤怠修正',
        ];
    }

    private function assertAttendanceUnchanged(
        AttendanceRecord $attendanceRecord
    ): void {
        $this->assertDatabaseCount('attendance_records', 1);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'user_id' => $attendanceRecord->user_id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '通常勤務',
        ]);

        $this->assertDatabaseCount('breaks', 2);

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

        $this->assertDatabaseCount(
            'attendance_correct_requests',
            0
        );

        $this->assertDatabaseCount('proposal_breaks', 0);
    }

    /**
     * 13-1：勤怠詳細画面に正しい勤怠情報が表示される。
     */
    public function test_attendance_detail_is_displayed(): void
    {
        $attendanceRecord = $this->createAttendanceRecord();

        $url = route('admin.attendance.show', [
            'id' => $attendanceRecord->id,
        ]);

        $this->get($url)
            ->assertOk()
            ->assertViewIs('admin.admin-detail')
            ->assertSee('value="テストユーザーA"', false)
            ->assertSee('value="2026年"', false)
            ->assertSee('value="12月10日"', false)
            ->assertSee('value="09:00"', false)
            ->assertSee('value="18:00"', false)
            ->assertSee('value="12:00"', false)
            ->assertSee('value="13:00"', false)
            ->assertSee('value="15:00"', false)
            ->assertSee('value="15:15"', false)
            ->assertSee('通常勤務')
            ->assertViewHas('user', function ($user) use ($attendanceRecord) {
                return $user->id === $attendanceRecord->user_id;
            })
            ->assertViewHas(
                'attendanceRecord',
                function ($data) use ($attendanceRecord) {
                    return $data['id'] === $attendanceRecord->id
                        && $data['clock_in'] === '09:00'
                        && $data['clock_out'] === '18:00'
                        && count($data['breaks']) === 2
                        && $data['comment'] === '通常勤務';
                }
            );
    }

    /**
     * 13-2：出勤時刻が退勤時刻より後の場合はエラーになる。
     */
    public function test_clock_in_cannot_be_after_clock_out(): void
    {
        $attendanceRecord = $this->createAttendanceRecord();

        $url = '/admin/attendance/' . $attendanceRecord->id;

        $data = $this->validCorrectionData();

        $data['new_clock_in'] = '19:00';
        $data['new_break_in'] = [];
        $data['new_break_out'] = [];

        $this->from($url)
            ->post($url, $data)
            ->assertRedirect($url)
            ->assertSessionHasErrors([
                'new_clock_out' =>
                    '出勤時間もしくは退勤時間が不適切な値です',
            ]);

        $this->get($url)
            ->assertOk()
            ->assertSee(
                '出勤時間もしくは退勤時間が不適切な値です'
            );

        $this->assertAttendanceUnchanged($attendanceRecord);
    }

    /**
     * 13-3：休憩開始時刻が退勤時刻より後の場合はエラーになる。
     */
    public function test_break_in_cannot_be_after_clock_out(): void
    {
        $attendanceRecord = $this->createAttendanceRecord();

        $url = '/admin/attendance/' . $attendanceRecord->id;

        $data = $this->validCorrectionData();

        $data['new_break_in'] = ['19:00', '15:00'];
        $data['new_break_out'] = ['20:00', '15:30'];

        $this->from($url)
            ->post($url, $data)
            ->assertRedirect($url)
            ->assertSessionHasErrors([
                'new_break_in.0' =>
                    '休憩時間が不適切な値です',
            ]);

        $this->get($url)
            ->assertOk()
            ->assertSee('休憩時間が不適切な値です');

        $this->assertAttendanceUnchanged($attendanceRecord);
    }

    /**
     * 13-4：休憩終了時刻が退勤時刻より後の場合はエラーになる。
     */
    public function test_break_out_cannot_be_after_clock_out(): void
    {
        $attendanceRecord = $this->createAttendanceRecord();

        $url = '/admin/attendance/' . $attendanceRecord->id;

        $data = $this->validCorrectionData();

        $data['new_break_out'] = ['19:00', '15:30'];

        $this->from($url)
            ->post($url, $data)
            ->assertRedirect($url)
            ->assertSessionHasErrors([
                'new_break_out.0' =>
                    '休憩時間もしくは退勤時間が不適切な値です',
            ]);

        $this->get($url)
            ->assertOk()
            ->assertSee(
                '休憩時間もしくは退勤時間が不適切な値です'
            );

        $this->assertAttendanceUnchanged($attendanceRecord);
    }

    /**
     * 13-5：備考が未入力の場合はエラーになる。
     */
    public function test_comment_is_required(): void
    {
        $attendanceRecord = $this->createAttendanceRecord();

        $url = '/admin/attendance/' . $attendanceRecord->id;

        $data = $this->validCorrectionData();

        $data['comment'] = '';

        $this->from($url)
            ->post($url, $data)
            ->assertRedirect($url)
            ->assertSessionHasErrors([
                'comment' => '備考を記入してください',
            ]);

        $this->get($url)
            ->assertOk()
            ->assertSee('備考を記入してください');

        $this->assertAttendanceUnchanged($attendanceRecord);
    }
}
