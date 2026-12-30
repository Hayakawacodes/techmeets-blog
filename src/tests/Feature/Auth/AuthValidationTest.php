<?php

namespace Tests\Feature\Auth;

use App\Mail\WelcomeMail;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class AuthValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_fails_when_input_is_empty(): void
    {
        // 準備
        Mail::fake();
        $data = [
            'name' => '',
            'email' => '',
            'password' => '',
            'password_confirmation' => '',
        ];

        // 実行
        $response = $this->post('/register', $data);

        // 検証
        $response->assertSessionHasErrors(['name', 'email', 'password']);
        $this->assertDatabaseCount('users', 0);
        $this->assertGuest();
        Mail::assertNothingSent();
    }

    public function test_registration_fails_when_email_is_already_used(): void
    {
        // 準備
        Mail::fake();
        User::factory()->create(['email' => 'used@example.com']);

        // 実行
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'used@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        // 検証
        $response->assertSessionHasErrors(['email']);
        $this->assertDatabaseCount('users', 1);
        $this->assertGuest();
        Mail::assertNothingSent();
    }

    public function test_welcome_mail_is_sent_after_registration(): void
    {
        // 準備
        Mail::fake();

        // 実行
        $response = $this->post('/register', [
            'name' => 'Test User',
            'email' => 'new@example.com',
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        // 検証
        $response->assertSessionHasNoErrors();
        Mail::assertSent(WelcomeMail::class, 1);
        Mail::assertSent(WelcomeMail::class, function (WelcomeMail $mail) {
            return $mail->hasTo('new@example.com') && $mail->userName === 'Test User';
        });
    }

    public function test_login_with_wrong_password_returns_error(): void
    {
        // 準備
        $user = User::factory()->create();

        // 実行
        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrong-password',
        ]);

        // 検証（パスワード違いのエラーは、email の項目に入る）
        $response->assertSessionHasErrors(['email' => trans('auth.failed')]);
        $this->assertGuest();
    }
}
