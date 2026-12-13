<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    /**
     * メールアドレスが未入力の場合、
     * エラーメッセージが表示される。
     */
    public function test_email_is_required(): void
    {
        User::factory()->create([
            'admin_status' => true,
        ]);

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => '',
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin/login');

        $response->assertSessionHasErrors([
            'email' => 'メールアドレスを入力してください',
        ]);

        $this->get('/admin/login')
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
            'admin_status' => true,
        ]);

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => $user->email,
            'password' => '',
        ]);

        $response->assertRedirect('/admin/login');

        $response->assertSessionHasErrors([
            'password' => 'パスワードを入力してください',
        ]);

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('パスワードを入力してください');

        $this->assertGuest();
    }

    /**
     * 登録内容と異なるログイン情報を入力した場合、
     * エラーメッセージが表示される。
     */
    public function test_admin_cannot_login_with_invalid_credentials(): void
    {
        User::factory()->create([
            'email' => 'admin@example.com',
            'admin_status' => true,
        ]);

        $response = $this->from('/admin/login')->post('/admin/login', [
            'email' => 'unregistered@example.com',
            'password' => 'password',
        ]);

        $response->assertRedirect('/admin/login');

        $response->assertSessionHasErrors([
            'email' => 'ログイン情報が登録されていません',
        ]);

        $this->get('/admin/login')
            ->assertOk()
            ->assertSee('ログイン情報が登録されていません');

        $this->assertGuest();
    }
}
