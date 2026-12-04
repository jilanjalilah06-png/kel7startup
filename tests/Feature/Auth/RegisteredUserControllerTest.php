<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Auth\Notifications\VerifyEmail;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\URL;
use Tests\TestCase;

class RegisteredUserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_registration_page_offers_google_signup(): void
    {
        $response = $this->get(route('register'));

        $response->assertSee('Daftar dengan Google');
        $response->assertSee(route('auth.google.redirect'), false);
        $response->assertSee('data-password-toggle="password"', false);
        $response->assertSee('data-password-toggle="password_confirmation"', false);
    }

    public function test_valid_registration_creates_and_authenticates_a_buyer(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);

        $response = $this->post(route('register.store'), [
            'name' => 'Sarah Kusuma',
            'email' => 'sarah@example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ]);

        $user = User::query()->where('email', 'sarah@example.test')->firstOrFail();

        $response->assertRedirectToRoute('home');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('pembeli', $user->role);
        $this->assertNull($user->email_verified_at);
        $this->assertNotSame('secure-password', $user->password);
        Notification::assertSentTo($user, VerifyEmail::class);
        $this->assertDatabaseHas('admin_activity_logs', [
            'action' => 'user_registered',
            'subject_type' => 'user',
            'subject_id' => $user->id,
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Hai, Sarah!')
            ->assertDontSee('Kirim ulang email verifikasi');

        $this->get(route('profile'))
            ->assertOk()
            ->assertSee('Kirim ulang tautan verifikasi');
    }

    public function test_registered_user_can_log_in_again_with_case_insensitive_email(): void
    {
        config(['mail.default' => 'log']);

        $this->post(route('register.store'), [
            'name' => 'Sarah Kusuma',
            'email' => 'Sarah@Example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ]);

        $user = User::query()->where('email', 'sarah@example.test')->firstOrFail();
        $this->assertTrue(password_verify('secure-password', $user->password));

        $this->post(route('logout'))->assertRedirectToRoute('home');

        $this->post(route('login'), [
            'email' => 'SARAH@EXAMPLE.TEST',
            'password' => 'secure-password',
        ])->assertRedirectToRoute('home');

        $this->assertAuthenticatedAs($user);
    }

    public function test_registration_rejects_email_that_only_differs_by_case(): void
    {
        User::factory()->create(['email' => 'sarah@example.test']);

        $this->post(route('register.store'), [
            'name' => 'Sarah Kusuma',
            'email' => 'Sarah@Example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])->assertSessionHasErrors('email');

        $this->assertDatabaseCount('users', 1);
    }

    public function test_registration_does_not_claim_verification_was_sent_when_mailer_only_logs(): void
    {
        config(['mail.default' => 'log']);

        $this->post(route('register.store'), [
            'name' => 'Sarah Kusuma',
            'email' => 'sarah@example.test',
            'password' => 'secure-password',
            'password_confirmation' => 'secure-password',
        ])
            ->assertRedirectToRoute('home')
            ->assertSessionHas('error', 'Akun berhasil dibuat, tetapi email verifikasi belum terkirim. Periksa pengaturan email lalu kirim ulang tautannya.');

        $this->get(route('profile'))
            ->assertOk()
            ->assertSee('Akun berhasil dibuat, tetapi email verifikasi belum terkirim.');
    }

    public function test_unverified_user_can_request_a_new_verification_email(): void
    {
        Notification::fake();
        config(['mail.default' => 'smtp']);
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHas('status', 'Tautan verifikasi baru sudah dikirim.');

        Notification::assertSentTo($user, VerifyEmail::class);
    }

    public function test_resending_verification_email_reports_when_mailer_only_logs(): void
    {
        Notification::fake();
        config(['mail.default' => 'log']);
        $user = User::factory()->unverified()->create();

        $this->actingAs($user)
            ->post(route('verification.send'))
            ->assertRedirect()
            ->assertSessionHas('error', 'Email belum dikonfigurasi untuk dikirim. Atur SMTP Gmail di file .env terlebih dahulu.');

        Notification::assertNothingSent();
    }

    public function test_successful_email_verification_returns_to_profile(): void
    {
        $user = User::factory()->unverified()->create();
        $verificationUrl = URL::temporarySignedRoute(
            'verification.verify',
            now()->addMinutes(60),
            ['id' => $user->id, 'hash' => sha1($user->email)],
        );

        $this->actingAs($user)
            ->get($verificationUrl)
            ->assertRedirectToRoute('profile')
            ->assertSessionHas('success', 'Email berhasil diverifikasi.');

        $this->assertNotNull($user->fresh()->email_verified_at);

        $this->get(route('profile'))
            ->assertOk()
            ->assertSee('Email berhasil diverifikasi.')
            ->assertSee('sudah terverifikasi');
    }
}
