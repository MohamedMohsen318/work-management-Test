<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_login_page_is_rendered(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('تسجيل الدخول');
        $response->assertSee('name="remember"', false);
    }

    public function test_a_user_can_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'admin@work-management.test',
            'password' => 'correct-password',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@work-management.test',
            'password' => 'correct-password',
        ]);

        $response->assertRedirect(route('home'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_a_wrong_password_keeps_the_visitor_a_guest(): void
    {
        User::factory()->create([
            'email' => 'admin@work-management.test',
            'password' => 'correct-password',
        ]);

        $response = $this->post('/login', [
            'email' => 'admin@work-management.test',
            'password' => 'wrong-password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
        ]);
        $this->assertGuest();
    }

    public function test_an_unknown_email_gets_the_same_message_as_a_wrong_password(): void
    {
        User::factory()->create([
            'email' => 'admin@work-management.test',
            'password' => 'correct-password',
        ]);

        $response = $this->post('/login', [
            'email' => 'nobody@work-management.test',
            'password' => 'correct-password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'البريد الإلكتروني أو كلمة المرور غير صحيحة.',
        ]);
        $this->assertGuest();
    }

    public function test_five_failed_attempts_lock_the_email_out(): void
    {
        User::factory()->create([
            'email' => 'admin@work-management.test',
            'password' => 'correct-password',
        ]);

        for ($attempt = 1; $attempt <= 5; $attempt++) {
            $this->post('/login', [
                'email' => 'admin@work-management.test',
                'password' => 'wrong-password',
            ])->assertSessionHasErrors('email');
        }

        $response = $this->post('/login', [
            'email' => 'admin@work-management.test',
            'password' => 'correct-password',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertStringContainsString(
            'محاولات دخول كثيرة',
            (string) session('errors')->first('email'),
        );
        $this->assertGuest();
    }

    public function test_a_user_can_log_out(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post('/logout');

        $response->assertRedirect(route('login'));
        $this->assertGuest();
    }

    public function test_a_guest_is_redirected_from_the_home_page(): void
    {
        $response = $this->get('/home');

        $response->assertRedirect(route('login'));
    }
}
