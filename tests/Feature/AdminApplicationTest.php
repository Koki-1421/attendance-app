<?php

namespace Tests\Feature;

use App\Models\AttendanceCorrectRequest;
use App\Models\AttendanceRecord;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminApplicationTest extends TestCase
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
        string $date
    ): AttendanceRecord {
        $attendanceRecord = AttendanceRecord::create([
            'user_id' => $user->id,
            'date' => $date,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '通常勤務',
        ]);

        $attendanceRecord->breaks()->create([
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        return $attendanceRecord;
    }

    private function createCorrectionApplication(
        AttendanceRecord $attendanceRecord,
        string $status,
        string $comment
    ): AttendanceCorrectRequest {
        $application = $attendanceRecord
            ->attendanceCorrectRequests()
            ->create([
                'user_id' => $attendanceRecord->user_id,
                'new_date' => $attendanceRecord->date->toDateString(),
                'new_clock_in' => '08:30:00',
                'new_clock_out' => '18:30:00',
                'comment' => $comment,
                'approval_status' => $status,
                'application_date' => '2026-12-13 10:00:00',
            ]);

        $application->proposalBreaks()->create([
            'break_in' => '12:15:00',
            'break_out' => '13:15:00',
        ]);

        $application->proposalBreaks()->create([
            'break_in' => '15:00:00',
            'break_out' => '15:30:00',
        ]);

        return $application;
    }

    private function createApplicationListData(): array
    {
        $userA = User::factory()->create([
            'name' => 'テストユーザーA',
            'admin_status' => false,
        ]);

        $userB = User::factory()->create([
            'name' => 'テストユーザーB',
            'admin_status' => false,
        ]);

        $pendingA = $this->createCorrectionApplication(
            $this->createAttendanceRecord($userA, '2026-12-10'),
            '承認待ち',
            'Aの承認待ち申請'
        );

        $pendingB = $this->createCorrectionApplication(
            $this->createAttendanceRecord($userB, '2026-12-11'),
            '承認待ち',
            'Bの承認待ち申請'
        );

        $approvedA = $this->createCorrectionApplication(
            $this->createAttendanceRecord($userA, '2026-12-08'),
            '承認済み',
            'Aの承認済み申請'
        );

        $approvedB = $this->createCorrectionApplication(
            $this->createAttendanceRecord($userB, '2026-12-09'),
            '承認済み',
            'Bの承認済み申請'
        );

        return [
            'pending' => [$pendingA, $pendingB],
            'approved' => [$approvedA, $approvedB],
        ];
    }

    private function extractTabContent(
        string $html,
        string $tabId
    ): string {
        $pattern = '/<div class="tab__content" id="'
            . preg_quote($tabId, '/')
            . '">(.*?)<\/div>/s';

        $result = preg_match($pattern, $html, $matches);

        $this->assertSame(
            1,
            $result,
            '指定したタブのHTMLが見つかりません。'
        );

        return $matches[1];
    }

    /**
     * 15-1：全一般ユーザーの承認待ち申請が表示される。
     */
    public function test_all_pending_applications_are_displayed(): void
    {
        $this->loginAsAdmin();

        $applications = $this->createApplicationListData();

        $response = $this->get('/stamp_correction_request/list');

        $response->assertOk()
            ->assertViewIs('admin.admin-application-list')
            ->assertViewHas('applications', function ($records) {
                return $records->count() === 4;
            });

        $pendingContent = $this->extractTabContent(
            $response->getContent(),
            'content1'
        );

        foreach ($applications['pending'] as $application) {
            $this->assertStringContainsString(
                $application->user->name,
                $pendingContent
            );

            $this->assertStringContainsString(
                $application->comment,
                $pendingContent
            );

            $this->assertStringContainsString(
                $application->new_date->format('Y/m/d'),
                $pendingContent
            );

            $this->assertStringContainsString(
                $application->application_date->format('Y/m/d'),
                $pendingContent
            );

            $this->assertStringContainsString(
                'href="' . route('admin.application.show', [
                    'id' => $application->id,
                ]) . '"',
                $pendingContent
            );
        }

        $this->assertStringContainsString(
            '承認待ち',
            $pendingContent
        );

        $this->assertStringNotContainsString(
            '承認済み',
            $pendingContent
        );

        foreach ($applications['approved'] as $application) {
            $this->assertStringNotContainsString(
                $application->comment,
                $pendingContent
            );
        }
    }

    /**
     * 15-2：全一般ユーザーの承認済み申請が表示される。
     */
    public function test_all_approved_applications_are_displayed(): void
    {
        $this->loginAsAdmin();

        $applications = $this->createApplicationListData();

        $response = $this->get('/stamp_correction_request/list');

        $response->assertOk()
            ->assertViewIs('admin.admin-application-list')
            ->assertViewHas('applications', function ($records) {
                return $records->count() === 4;
            });

        $approvedContent = $this->extractTabContent(
            $response->getContent(),
            'content2'
        );

        foreach ($applications['approved'] as $application) {
            $this->assertStringContainsString(
                $application->user->name,
                $approvedContent
            );

            $this->assertStringContainsString(
                $application->comment,
                $approvedContent
            );

            $this->assertStringContainsString(
                $application->new_date->format('Y/m/d'),
                $approvedContent
            );

            $this->assertStringContainsString(
                $application->application_date->format('Y/m/d'),
                $approvedContent
            );

            $this->assertStringContainsString(
                'href="' . route('admin.application.show', [
                    'id' => $application->id,
                ]) . '"',
                $approvedContent
            );
        }

        $this->assertStringContainsString(
            '承認済み',
            $approvedContent
        );

        $this->assertStringNotContainsString(
            '承認待ち',
            $approvedContent
        );

        foreach ($applications['pending'] as $application) {
            $this->assertStringNotContainsString(
                $application->comment,
                $approvedContent
            );
        }
    }

    /**
     * 15-3：修正申請の詳細情報が正しく表示される。
     */
    public function test_application_detail_is_displayed(): void
    {
        $this->loginAsAdmin();

        $user = User::factory()->create([
            'name' => 'テストユーザーA',
            'admin_status' => false,
        ]);

        $attendanceRecord = $this->createAttendanceRecord(
            $user,
            '2026-12-10'
        );

        $application = $this->createCorrectionApplication(
            $attendanceRecord,
            '承認待ち',
            '打刻時刻の修正'
        );

        $detailUrl = route('admin.application.show', [
            'id' => $application->id,
        ]);

        $approveUrl = route('admin.application.approve', [
            'id' => $application->id,
        ]);

        $this->get('/stamp_correction_request/list')
            ->assertOk()
            ->assertSee('href="' . $detailUrl . '"', false);

        $this->get($detailUrl)
            ->assertOk()
            ->assertViewIs('admin.admin-application-detail')
            ->assertViewHas(
                'application',
                function ($viewApplication) use ($application) {
                    return $viewApplication->id === $application->id
                        && $viewApplication->proposalBreaks->count() === 2;
                }
            )
            ->assertViewHas('user', function ($viewUser) use ($user) {
                return $viewUser->id === $user->id;
            })
            ->assertSee('value="テストユーザーA"', false)
            ->assertSee('value="2026年"', false)
            ->assertSee('value="12月10日"', false)
            ->assertSee('value="08:30"', false)
            ->assertSee('value="18:30"', false)
            ->assertSee('value="12:15"', false)
            ->assertSee('value="13:15"', false)
            ->assertSee('value="15:00"', false)
            ->assertSee('value="15:30"', false)
            ->assertSee('打刻時刻の修正')
            ->assertSee('action="' . $approveUrl . '"', false)
            ->assertSee(
                '<button class="applied-form__button--submit" type="submit">承認</button>',
                false
            )
            ->assertDontSee('value="09:00"', false)
            ->assertDontSee('value="18:00"', false);
    }

    /**
     * 15-4：承認処理によって勤怠情報が更新される。
     */
    public function test_admin_can_approve_correction_application(): void
    {
        $this->travelTo(
            Carbon::create(2026, 12, 13, 20, 0, 0, 'Asia/Tokyo')
        );

        $admin = $this->loginAsAdmin();

        $user = User::factory()->create([
            'name' => 'テストユーザーA',
            'admin_status' => false,
        ]);

        $attendanceRecord = $this->createAttendanceRecord(
            $user,
            '2026-12-10'
        );

        // 一般ユーザーとして実際に修正申請を送信する。
        $this->actingAs($user);

        $userDetailUrl = route('attendance.show', [
            'id' => $attendanceRecord->id,
        ]);

        $this->from($userDetailUrl)
            ->post($userDetailUrl, [
                'new_clock_in' => '08:30',
                'new_clock_out' => '18:30',
                'new_break_in' => ['12:15', '15:00'],
                'new_break_out' => ['13:15', '15:30'],
                'comment' => '打刻時刻の修正',
            ])
            ->assertSessionHasNoErrors()
            ->assertRedirect($userDetailUrl);

        $application = $attendanceRecord
            ->attendanceCorrectRequests()
            ->firstOrFail();

        // 承認前は元の勤怠情報が維持されている。
        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'clock_in' => '09:00:00',
            'clock_out' => '18:00:00',
            'comment' => '通常勤務',
        ]);

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $this->assertDatabaseHas('attendance_correct_requests', [
            'id' => $application->id,
            'approval_status' => '承認待ち',
        ]);

        $this->assertDatabaseCount('proposal_breaks', 2);

        // 管理者に切り替えて承認する。
        $this->actingAs($admin);

        $detailUrl = route('admin.application.show', [
            'id' => $application->id,
        ]);

        $approveUrl = route('admin.application.approve', [
            'id' => $application->id,
        ]);

        $this->get($detailUrl)
            ->assertOk()
            ->assertSee(
                '<button class="applied-form__button--submit" type="submit">承認</button>',
                false
            );

        $this->post($approveUrl)
            ->assertRedirect($detailUrl);

        // 勤怠情報が申請内容に更新されている。
        $this->assertDatabaseCount('attendance_records', 1);

        $this->assertDatabaseHas('attendance_records', [
            'id' => $attendanceRecord->id,
            'user_id' => $user->id,
            'date' => '2026-12-10',
            'clock_in' => '08:30:00',
            'clock_out' => '18:30:00',
            'comment' => '打刻時刻の修正',
        ]);

        // 休憩情報が申請内容に置き換わっている。
        $this->assertDatabaseCount('breaks', 2);

        $this->assertDatabaseMissing('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_in' => '12:00:00',
            'break_out' => '13:00:00',
        ]);

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_in' => '12:15:00',
            'break_out' => '13:15:00',
        ]);

        $this->assertDatabaseHas('breaks', [
            'attendance_record_id' => $attendanceRecord->id,
            'break_in' => '15:00:00',
            'break_out' => '15:30:00',
        ]);

        // 申請状態が承認済みに更新されている。
        $this->assertDatabaseCount(
            'attendance_correct_requests',
            1
        );

        $this->assertDatabaseHas('attendance_correct_requests', [
            'id' => $application->id,
            'approval_status' => '承認済み',
        ]);

        // 申請時の休憩情報は削除されていない。
        $this->assertDatabaseCount('proposal_breaks', 2);

        $this->assertDatabaseHas('proposal_breaks', [
            'attendance_correct_request_id' => $application->id,
            'break_in' => '12:15:00',
            'break_out' => '13:15:00',
        ]);

        $this->assertDatabaseHas('proposal_breaks', [
            'attendance_correct_request_id' => $application->id,
            'break_in' => '15:00:00',
            'break_out' => '15:30:00',
        ]);

        // 管理者の申請詳細画面に承認結果が反映される。
        $this->get($detailUrl)
            ->assertOk()
            ->assertSee(
                '<p class="applied-form__item">承認済み</p>',
                false
            )
            ->assertDontSee(
                '<button class="applied-form__button--submit" type="submit">承認</button>',
                false
            );

        // 管理者の申請一覧で承認済みタブに移動している。
        $response = $this->get('/stamp_correction_request/list');

        $response->assertOk();

        $pendingContent = $this->extractTabContent(
            $response->getContent(),
            'content1'
        );

        $approvedContent = $this->extractTabContent(
            $response->getContent(),
            'content2'
        );

        $this->assertStringNotContainsString(
            '打刻時刻の修正',
            $pendingContent
        );

        $this->assertStringContainsString(
            '打刻時刻の修正',
            $approvedContent
        );

        // 管理者の日次勤怠一覧に修正結果が反映される。
        $this->get('/admin/attendance/list?date=2026-12-10')
            ->assertOk()
            ->assertSeeInOrder([
                'テストユーザーA',
                '08:30',
                '18:30',
                '01:30',
                '08:30',
            ]);

        // 管理者の勤怠詳細にも反映される。
        $this->get(route('admin.attendance.show', [
            'id' => $attendanceRecord->id,
        ]))
            ->assertOk()
            ->assertSee('value="08:30"', false)
            ->assertSee('value="18:30"', false)
            ->assertSee('value="12:15"', false)
            ->assertSee('value="13:15"', false)
            ->assertSee('value="15:00"', false)
            ->assertSee('value="15:30"', false)
            ->assertSee('打刻時刻の修正');

        // 一般ユーザーに切り替えて反映結果を確認する。
        $this->actingAs($user);

        $this->get('/attendance/list?date=2026-12-01')
            ->assertOk()
            ->assertSeeInOrder([
                '12/10(木)',
                '08:30',
                '18:30',
                '01:30',
                '08:30',
            ]);

        $this->get($userDetailUrl)
            ->assertOk()
            ->assertSee('value="08:30"', false)
            ->assertSee('value="18:30"', false)
            ->assertSee('value="12:15"', false)
            ->assertSee('value="13:15"', false)
            ->assertSee('value="15:00"', false)
            ->assertSee('value="15:30"', false)
            ->assertSee('打刻時刻の修正')
            ->assertDontSee('承認待ちのため修正できません');

        $response = $this->get('/stamp_correction_request/list');

        $response->assertOk();

        $pendingContent = $this->extractTabContent(
            $response->getContent(),
            'content1'
        );

        $approvedContent = $this->extractTabContent(
            $response->getContent(),
            'content2'
        );

        $this->assertStringNotContainsString(
            '打刻時刻の修正',
            $pendingContent
        );

        $this->assertStringContainsString(
            '打刻時刻の修正',
            $approvedContent
        );

        $this->travelBack();
    }
}