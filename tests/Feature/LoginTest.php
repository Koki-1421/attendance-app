<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * メールアドレスが未入力の場合、
     * エラーメッセージが表示される。
     */
    public function test_email_is_required(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => '',
            'password' => 'password',
        ]);

        $response->assertRedirect('/login');

        $response->assertSessionHasErrors([
            'email' => 'メールアドレスを入力してください',
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('メールアドレスを入力してください');

        $this->assertGuest();
    }

    /**
     * パスワードが未入力の場合、
     * エラーメッセージが表示される。
     */
    public function test_password_is_required(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => '',
        ]);

        $response->assertRedirect('/login');

        $response->assertSessionHasErrors([
            'password' => 'パスワードを入力してください',
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('パスワードを入力してください');

        $this->assertGuest();
    }

    /**
     * 登録内容と異なるログイン情報を入力した場合、
     * エラーメッセージが表示される。
     */
    public function test_user_cannot_login_with_invalid_credentials(): void
    {
        $user = User::factory()->create([
            'email' => 'registered@example.com',
            'admin_status' => false,
        ]);

        $response = $this->from('/login')->post('/login', [
            'email' => 'unregistered@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/login');

        $response->assertSessionHasErrors([
            'email' => 'ログイン情報が登録されていません',
        ]);

        $this->get('/login')
            ->assertOk()
            ->assertSee('ログイン情報が登録されていません');

        $this->assertGuest();
    }

    /**
     * 一般ユーザーが正しい情報でログインできる。
     */
    public function test_user_can_login(): void
    {
        $user = User::factory()->create([
            'admin_status' => false,
        ]);

        $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/attendance');

        $this->assertAuthenticatedAs($user);
    }

    /**
     * 管理者は一般ユーザー用ログイン画面から認証できない。
     */
    public function test_admin_cannot_use_user_login(): void
    {
        $user = User::factory()->create([
            'admin_status' => true,
        ]);

        $this->from('/login')->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ])->assertRedirect('/login')
            ->assertSessionHasErrors([
                'email' => 'ログイン情報が登録されていません',
            ]);

        $this->assertGuest();
    }
}
