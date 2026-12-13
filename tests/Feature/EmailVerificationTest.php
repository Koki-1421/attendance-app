<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class EmailVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_verification_email_is_sent_after_registration(): void
    {
        Notification::fake();

        $response = $this->post('/register', [
            'name' => 'メール認証テスト',
            'email' => 'verify-test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasNoErrors();

        $user = User::where('email', 'verify-test@example.com')
            ->firstOrFail();

        $this->assertNull($user->email_verified_at);
        $this->assertAuthenticatedAs($user);

        Notification::assertSentTo($user, VerifyEmail::class);

        $this->assertFalse($user->admin_status);
        $this->actingAs($user);

        $this->get('/attendance')
            ->assertRedirect(route('verification.notice'));
    }

    public function test_verification_page_has_mailpit_link(): void
    {
        $user = User::factory()->unverified()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($user)
            ->get(route('verification.notice'))
            ->assertOk()
            ->assertViewIs('auth.verify-email')
            ->assertSee('認証はこちらから')
            ->assertSee('href="http://localhost:8025"', false);
    }

    public function test_user_can_verify_email_and_access_attendance(): void
    {
        $user = User::factory()->unverified()->create([
            'admin_status' => false,
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ]
        );

        $this->actingAs($user)
            ->followingRedirects()
            ->get($verificationUrl)
            ->assertOk()
            ->assertViewIs('user.attendance-register');

        $this->assertTrue($user->fresh()->hasVerifiedEmail());
    }

    public function test_unverified_user_cannot_access_attendance_features(): void
    {
        $user = User::factory()->unverified()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($user);

        foreach ([
            '/attendance',
            '/attendance/list',
            '/stamp_correction_request/list',
        ] as $url) {
            $this->get($url)
                ->assertRedirect(route('verification.notice'));
        }

        $this->post('/attendance', [
            'action' => 'clock_in',
        ])->assertRedirect(route('verification.notice'));

        $this->assertDatabaseMissing('attendance_records', [
            'user_id' => $user->id,
        ]);
    }

    public function test_user_can_resend_verification_email(): void
    {
        Notification::fake();

        $user = User::factory()->unverified()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($user)
            ->from(route('verification.notice'))
            ->post(route('verification.send'))
            ->assertRedirect(route('verification.notice'))
            ->assertSessionHas('status', 'verification-link-sent');

        Notification::assertSentTo($user, VerifyEmail::class);

        $this->get(route('verification.notice'))
            ->assertOk()
            ->assertSee('認証メールを再送しました。');

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }

    public function test_verified_user_can_access_attendance_features(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->actingAs($user);

        foreach ([
            '/attendance',
            '/attendance/list',
            '/stamp_correction_request/list',
        ] as $url) {
            $this->get($url)->assertOk();
        }
    }

    public function test_invalid_verification_link_is_rejected(): void
    {
        $user = User::factory()->unverified()->create([
            'admin_status' => false,
        ]);

        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            [
                'id' => $user->id,
                'hash' => sha1($user->email),
            ]
        );

        $this->actingAs($user)
            ->get($verificationUrl.'&tampered=1')
            ->assertForbidden();

        $this->assertFalse($user->fresh()->hasVerifiedEmail());
    }
}
