<?php

namespace Tests\Feature;

use App\Models\User;
use App\Models\AttendanceRecord;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\AttendanceCorrectRequest;

class AttendanceCorrectionTest extends TestCase
{
    use RefreshDatabase;

    /**
     * テスト用のユーザーと勤怠情報を作成する。
     */
    private function createAttendanceRecord(): AttendanceRecord
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $attendanceRecord->breaks()->create([
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $this->actingAs($user);

        return $attendanceRecord;
    }

    /**
     * 正常な修正申請データを返す。
     */
    private function validCorrectionData(): array
    {
        return [
            'new_clock_in' => '09:00',
            'new_clock_out' => '18:00',
            'new_break_in' => ['12:00'],
            'new_break_out' => ['13:00'],
            'comment' => '打刻時刻の修正',
        ];
    }

    private function createCorrectionApplication(
        User $user,
        string $date,
        string $status,
        string $comment
    ): AttendanceCorrectRequest {
        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => $date,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        return $attendanceRecord
            ->attendanceCorrectRequests()
            ->create([
                'user_id' => $user->id,
                'new_date' => $date,
                'new_clock_in' => '08:30:00',
                'new_clock_out' => '18:30:00',
                'comment' => $comment,
                'approval_status' => $status,
                'application_date' => '2026-12-13 10:00:00',
            ]);
    }

        private function createApplicationListData(): User
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $otherUser = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->createCorrectionApplication(
            $user,
            '2026-12-10',
            '承認待ち',
            '出勤時刻の修正'
        );

        $this->createCorrectionApplication(
            $user,
            '2026-12-11',
            '承認待ち',
            '退勤時刻の修正'
        );

        $this->createCorrectionApplication(
            $user,
            '2026-12-08',
            '承認済み',
            '休憩時刻の修正'
        );

        $this->createCorrectionApplication(
            $user,
            '2026-12-09',
            '承認済み',
            '打刻漏れの修正'
        );

        $this->createCorrectionApplication(
            $otherUser,
            '2026-12-10',
            '承認待ち',
            '他ユーザーの承認待ち申請'
        );

        $this->createCorrectionApplication(
            $otherUser,
            '2026-12-11',
            '承認済み',
            '他ユーザーの承認済み申請'
        );

        return $user;
    }

        private function getTabContent(
        string $html,
        string $tabId
    ): string {
        $pattern = '/<div class="tab__content" id="'
            . preg_quote($tabId, '/')
            . '">(.*?)<\/div>/s';

        $result = preg_match($pattern, $html, $matches);

        $this->assertSame(1, $result);

        return $matches[1];
    }

    /**
     * 出勤時刻が退勤時刻より後の場合、
     * エラーメッセージが表示される。
     */
    public function test_clock_in_cannot_be_after_clock_out(): void
    {
        $attendanceRecord = $this->createAttendanceRecord();

        $url = '/attendance/' . $attendanceRecord->id;

        $data = $this->validCorrectionData();

        $data['new_clock_in'] = '19:00';
        $data['new_break_in'] = [];
        $data['new_break_out'] = [];

        $this->from($url)
            ->post($url, $data)
            ->assertRedirect($url)
            ->assertSessionHasErrors([
                'new_clock_out' =>
                    '出勤時間が不適切な値です',
            ]);

        $this->get($url)
            ->assertOk()
            ->assertSee('出勤時間が不適切な値です');

        $this->assertDatabaseCount(
            'attendance_correct_requests',
            0
        );

        $this->assertDatabaseCount('proposal_breaks', 0);
    }

    /**
     * 休憩開始時刻が退勤時刻より後の場合、
     * エラーメッセージが表示される。
     */
    public function test_break_in_cannot_be_after_clock_out(): void
    {
        $attendanceRecord = $this->createAttendanceRecord();

        $url = '/attendance/' . $attendanceRecord->id;

        $data = $this->validCorrectionData();

        $data['new_break_in'] = ['19:00'];
        $data['new_break_out'] = ['20:00'];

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

        $this->assertDatabaseCount(
            'attendance_correct_requests',
            0
        );

        $this->assertDatabaseCount('proposal_breaks', 0);
    }

    /**
     * 休憩終了時刻が退勤時刻より後の場合、
     * エラーメッセージが表示される。
     */
    public function test_break_out_cannot_be_after_clock_out(): void
    {
        $attendanceRecord = $this->createAttendanceRecord();

        $url = '/attendance/' . $attendanceRecord->id;

        $data = $this->validCorrectionData();

        $data['new_break_out'] = ['19:00'];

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

        $this->assertDatabaseCount(
            'attendance_correct_requests',
            0
        );

        $this->assertDatabaseCount('proposal_breaks', 0);
    }

    /**
     * 備考が未入力の場合、
     * エラーメッセージが表示される。
     */
    public function test_comment_is_required(): void
    {
        $attendanceRecord = $this->createAttendanceRecord();

        $url = '/attendance/' . $attendanceRecord->id;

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

        $this->assertDatabaseCount(
            'attendance_correct_requests',
            0
        );

        $this->assertDatabaseCount('proposal_breaks', 0);
    }
        /**
     * 修正申請が登録され、管理者側に反映される。
     */
    public function test_user_can_submit_correction_request(): void
    {
        $attendanceRecord = $this->createAttendanceRecord();

        $url = '/attendance/' . $attendanceRecord->id;

        $data = $this->validCorrectionData();

        $data['new_clock_in'] = '08:30';
        $data['new_clock_out'] = '18:30';
        $data['new_break_in'] = ['12:15'];
        $data['new_break_out'] = ['13:15'];

        // 一般ユーザーとして修正申請を送信する。
        $this->from($url)
            ->post($url, $data)
            ->assertSessionHasNoErrors()
            ->assertRedirect($url);

        // 修正申請がDBに登録されていることを確認する。
        $this->assertDatabaseCount(
            'attendance_correct_requests',
            1
        );

        $this->assertDatabaseHas('attendance_correct_requests', [
            'user_id' => $attendanceRecord->user_id,
            'attendance_record_id' => $attendanceRecord->id,
            'new_date' => '2026-12-10',
            'new_clock_in' => '08:30:00',
            'new_clock_out' => '18:30:00',
            'comment' => '打刻時刻の修正',
            'approval_status' => '承認待ち',
        ]);

        $application = $attendanceRecord
            ->attendanceCorrectRequests()
            ->firstOrFail();

        // 修正後の休憩情報が登録されていることを確認する。
        $this->assertDatabaseCount('proposal_breaks', 1);

        $this->assertDatabaseHas('proposal_breaks', [
            'attendance_correct_request_id' => $application->id,
            'break_in' => '12:15:00',
            'break_out' => '13:15:00',
        ]);

        // 承認前のため、元の勤怠情報は変更されていない。
        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $this->assertDatabaseCount('breaks', 1);

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        // 管理者ユーザーを作成する。
        $admin = User::factory()->create([
            'admin_status' => true,
        ]);

        $detailUrl = route('admin.application.show', [
            'id' => $application->id,
        ]);

        // 管理者の申請一覧に反映されていることを確認する。
        $this->actingAs($admin)
            ->get('/stamp_correction_request/list')
            ->assertOk()
            ->assertViewIs('admin.admin-application-list')
            ->assertSeeInOrder([
                '承認待ち',
                $attendanceRecord->user->name,
                '2026/12/10',
                '打刻時刻の修正',
            ])
            ->assertSee('href="' . $detailUrl . '"', false);

        // 管理者の承認画面に申請内容が表示される。
        $this->get($detailUrl)
            ->assertOk()
            ->assertViewIs('admin.admin-application-detail')
            ->assertSee($attendanceRecord->user->name)
            ->assertSee('2026年')
            ->assertSee('12月10日')
            ->assertSee('value="08:30"', false)
            ->assertSee('value="18:30"', false)
            ->assertSee('value="12:15"', false)
            ->assertSee('value="13:15"', false)
            ->assertSee('打刻時刻の修正')
            ->assertSee('>承認</button>', false);
    }

        public function test_pending_applications_are_displayed(): void
    {
        $user = $this->createApplicationListData();

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertOk()
            ->assertViewIs('user.user-application-list')
            ->assertViewHas(
                'formattedApplications',
                function ($applications) {
                    return count($applications) === 4;
                }
            )
            ->assertDontSee('他ユーザーの承認待ち申請')
            ->assertDontSee('他ユーザーの承認済み申請');

        $pendingContent = $this->getTabContent(
            $response->getContent(),
            'content1'
        );

        $this->assertStringContainsString(
            '出勤時刻の修正',
            $pendingContent
        );

        $this->assertStringContainsString(
            '退勤時刻の修正',
            $pendingContent
        );

        $this->assertStringNotContainsString(
            '休憩時刻の修正',
            $pendingContent
        );

        $this->assertStringNotContainsString(
            '打刻漏れの修正',
            $pendingContent
        );
    }

        public function test_approved_applications_are_displayed(): void
    {
        $user = $this->createApplicationListData();

        $response = $this->actingAs($user)
            ->get('/stamp_correction_request/list');

        $response->assertOk()
            ->assertViewIs('user.user-application-list')
            ->assertViewHas(
                'formattedApplications',
                function ($applications) {
                    return count($applications) === 4;
                }
            )
            ->assertDontSee('他ユーザーの承認待ち申請')
            ->assertDontSee('他ユーザーの承認済み申請');

        $approvedContent = $this->getTabContent(
            $response->getContent(),
            'content2'
        );

        $this->assertStringContainsString(
            '休憩時刻の修正',
            $approvedContent
        );

        $this->assertStringContainsString(
            '打刻漏れの修正',
            $approvedContent
        );

        $this->assertStringNotContainsString(
            '出勤時刻の修正',
            $approvedContent
        );

        $this->assertStringNotContainsString(
            '退勤時刻の修正',
            $approvedContent
        );
    }

        public function test_application_detail_link_redirects_to_attendance_detail(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        // 勤怠IDと修正申請IDが異なるようにする。
        AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => '2026-12-09',
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
        ]);

        $application = $this->createCorrectionApplication(
            $user,
            '2026-12-10',
            '承認待ち',
            '出勤時刻の修正'
        );

        $applicationUrl = url(
            '/application/' . $application->id
        );

        $attendanceUrl = url(
            '/attendance/' . $application->attendance_record_id
        );

        $this->assertNotEquals(
            $application->id,
            $application->attendance_record_id
        );

        // 申請一覧に正しい詳細リンクが存在する。
        $this->actingAs($user)
            ->get('/stamp_correction_request/list')
            ->assertOk()
            ->assertSee(
                'href="' . $applicationUrl . '"',
                false
            );

        // 詳細リンクから対象の勤怠詳細へ遷移する。
        $this->get($applicationUrl)
            ->assertRedirect($attendanceUrl);

        // 遷移先に正しい勤怠情報が表示される。
        $this->get($attendanceUrl)
            ->assertOk()
            ->assertViewIs('user.user-detail')
            ->assertViewHas('data', function ($data) use ($application) {
                return $data['id']
                    === $application->attendance_record_id;
            })
            ->assertSee('12月10日')
            ->assertSee('出勤時刻の修正')
            ->assertSee('承認待ちのため修正できません');
    }
}
