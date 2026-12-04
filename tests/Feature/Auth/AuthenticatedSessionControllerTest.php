<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticatedSessionControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_offers_google_sign_in(): void
    {
        $response = $this->get(route('login'));

        $response->assertSee('Lanjutkan dengan Google');
        $response->assertSee(route('auth.google.redirect'), false);
        $response->assertSee('data-password-toggle="password"', false);
    }

    public function test_unverified_user_can_log_in_without_a_verification_notice_on_home(): void
    {
        $user = User::factory()->create([
            'email' => 'buyer@example.test',
            'password' => 'correct-password',
            'role' => 'pembeli',
            'email_verified_at' => null,
        ]);

        $response = $this->post(route('login'), [
            'email' => 'buyer@example.test',
            'password' => 'correct-password',
            'remember' => '1',
        ]);

        $response->assertRedirectToRoute('home');
        $response->assertSessionMissing('status');
        $this->assertAuthenticatedAs($user);

        $this->get(route('home'))
            ->assertOk()
            ->assertDontSee('Kirim ulang email verifikasi')
            ->assertDontSee('Verifikasi email untuk mulai membeli');

        $this->get(route('profile'))
            ->assertOk()
            ->assertSee('KELENGKAPAN AKUN')
            ->assertSee('Kirim ulang tautan verifikasi');
    }

    public function test_blocked_users_cannot_authenticate(): void
    {
        User::factory()->create([
            'email' => 'blocked@example.test',
            'password' => 'correct-password',
            'status' => 'blocked',
        ]);

        $response = $this->post(route('login'), [
            'email' => 'blocked@example.test',
            'password' => 'correct-password',
        ]);

        $response->assertSessionHasErrors([
            'email' => 'Akun Anda diblokir oleh admin.',
        ]);
        $this->assertGuest();
    }

    public function test_invalid_credentials_return_a_login_error(): void
    {
        User::factory()->create([
            'email' => 'buyer@example.test',
            'password' => 'correct-password',
        ]);

        $response = $this->post(route('login'), [
            'email' => 'buyer@example.test',
            'password' => 'incorrect-password',
        ]);

        $response->assertSessionHasErrors(['email']);
        $this->assertGuest();
    }

    public function test_login_attempts_are_limited_after_five_failures_per_minute(): void
    {
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $this->post(route('login'), [
                'email' => 'unknown@example.test',
                'password' => 'incorrect-password',
            ]);
        }

        $response = $this->post(route('login'), [
            'email' => 'unknown@example.test',
            'password' => 'incorrect-password',
        ]);

        $response->assertTooManyRequests();
    }
}
