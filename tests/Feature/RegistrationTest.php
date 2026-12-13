<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class RegistrationTest extends TestCase
{
    use RefreshDatabase;

    /**
     * 名前が未入力の場合、エラーメッセージが表示される。
     */
    public function test_name_is_required(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => '',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/register');

        $response->assertSessionHasErrors([
            'name' => 'お名前を入力してください',
        ]);

        $this->get('/register')
            ->assertSee('お名前を入力してください');

        $this->assertDatabaseCount('users', 0);
    }

    /**
     * メールアドレスが未入力の場合、エラーメッセージが表示される。
     */
    public function test_email_is_required(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'テストユーザー',
            'email' => '',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertRedirect('/register');

        $response->assertSessionHasErrors([
            'email' => 'メールアドレスを入力してください',
        ]);

        $this->get('/register')
            ->assertSee('メールアドレスを入力してください');

        $this->assertDatabaseCount('users', 0);
    }

    /**
     * パスワードが8文字未満の場合、エラーメッセージが表示される。
     */
    public function test_password_must_be_at_least_eight_characters(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => '1234567',
            'password_confirmation' => '1234567',
        ]);

        $response->assertRedirect('/register');

        $response->assertSessionHasErrors([
            'password' => 'パスワードは8文字以上で入力してください',
        ]);

        $this->get('/register')
            ->assertSee('パスワードは8文字以上で入力してください');

        $this->assertDatabaseCount('users', 0);
    }

    /**
     * パスワードが一致しない場合、エラーメッセージが表示される。
     */
    public function test_password_confirmation_must_match(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'different',
        ]);

        $response->assertRedirect('/register');

        $response->assertSessionHasErrors([
            'password' => 'パスワードと一致しません',
        ]);

        $this->get('/register')
            ->assertSee('パスワードと一致しません');

        $this->assertDatabaseCount('users', 0);
    }

    /**
     * パスワードが未入力の場合、エラーメッセージが表示される。
     */
    public function test_password_is_required(): void
    {
        $response = $this->from('/register')->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => '',
            'password_confirmation' => '',
        ]);

        $response->assertRedirect('/register');

        $response->assertSessionHasErrors([
            'password' => 'パスワードを入力してください',
        ]);

        $this->get('/register')
            ->assertSee('パスワードを入力してください');

        $this->assertDatabaseCount('users', 0);
    }

    /**
     * 正しいユーザー情報を入力すると、DBに保存される。
     */
    public function test_user_can_register(): void
    {
        $response = $this->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response->assertSessionHasNoErrors();

        $this->assertDatabaseHas('users', [
            'name' => 'テストユーザー',
            'email' => 'test@example.com',
            'admin_status' => false,
        ]);

        $user = User::where('email', 'test@example.com')
            ->firstOrFail();

        $this->assertTrue(
            Hash::check('password', $user->password)
        );

        $this->assertAuthenticatedAs($user);

        $response->assertRedirect('/attendance');
    }

    /**
     * メール形式が不正な場合、指定メッセージを表示する。
     */
    public function test_invalid_email_format_is_rejected(): void
    {
        $this->from('/register')->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'invalid-email',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors([
                'email' => 'メールアドレスはメール形式で入力してください',
            ]);

        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
    }

    /**
     * 登録済みメールアドレスによる会員登録を拒否する。
     */
    public function test_duplicate_email_is_rejected(): void
    {
        User::factory()->create([
            'email' => 'registered@example.com',
        ]);

        $this->from('/register')->post('/register', [
            'name' => 'テストユーザー',
            'email' => 'registered@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ])->assertRedirect('/register')
            ->assertSessionHasErrors([
                'email' => 'このメールアドレスは既に登録されています',
            ]);

        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
    }
}
