<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class GoogleOAuthControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_google_redirect_stores_state_and_redirects_to_google(): void
    {
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);

        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirectContains('https://accounts.google.com/o/oauth2/v2/auth');
        $response->assertSessionHas('oauth.google.state');
    }

    public function test_google_login_creates_a_verified_buyer_and_authenticates_them(): void
    {
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
                'token_type' => 'Bearer',
            ]),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-user-123',
                'email' => 'sarah@example.test',
                'email_verified' => true,
                'name' => 'Sarah Kusuma',
            ]),
        ]);

        $response = $this->withSession(['oauth.google.state' => 'expected-state'])
            ->get(route('auth.google.callback', [
                'state' => 'expected-state',
                'code' => 'authorization-code',
            ]));

        $user = User::query()->where('email', 'sarah@example.test')->firstOrFail();

        $response->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($user);
        $this->assertSame('google-user-123', $user->google_id);
        $this->assertSame('pembeli', $user->role);
        $this->assertNotNull($user->email_verified_at);
    }

    public function test_google_login_links_a_verified_email_without_changing_the_existing_role(): void
    {
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
                'token_type' => 'Bearer',
            ]),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'google-seller-123',
                'email' => 'seller@example.test',
                'email_verified' => true,
                'name' => 'Seller',
            ]),
        ]);
        $seller = User::factory()->create([
            'email' => 'seller@example.test',
            'role' => 'penjual',
        ]);

        $response = $this->withSession(['oauth.google.state' => 'expected-state'])
            ->get(route('auth.google.callback', [
                'state' => 'expected-state',
                'code' => 'authorization-code',
            ]));

        $response->assertRedirectToRoute('dashboard');
        $this->assertAuthenticatedAs($seller);
        $this->assertDatabaseHas('users', [
            'id' => $seller->id,
            'google_id' => 'google-seller-123',
            'role' => 'penjual',
        ]);
    }

    public function test_google_login_rejects_unverified_emails(): void
    {
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
                'token_type' => 'Bearer',
            ]),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'unverified-user',
                'email' => 'unverified@example.test',
                'email_verified' => false,
                'name' => 'Unverified User',
            ]),
        ]);

        $response = $this->withSession(['oauth.google.state' => 'expected-state'])
            ->get(route('auth.google.callback', [
                'state' => 'expected-state',
                'code' => 'authorization-code',
            ]));

        $response->assertRedirectToRoute('login');
        $response->assertSessionHas('error', 'Akun Google harus memiliki email terverifikasi untuk masuk.');
        $this->assertGuest();
        $this->assertDatabaseMissing('users', ['email' => 'unverified@example.test']);
    }

    public function test_google_login_does_not_link_a_blocked_account(): void
    {
        config([
            'services.google.client_id' => 'client-id',
            'services.google.client_secret' => 'client-secret',
            'services.google.redirect' => 'http://localhost/auth/google/callback',
        ]);
        Http::preventStrayRequests();
        Http::fake([
            'https://oauth2.googleapis.com/token' => Http::response([
                'access_token' => 'google-access-token',
                'token_type' => 'Bearer',
            ]),
            'https://openidconnect.googleapis.com/v1/userinfo' => Http::response([
                'sub' => 'blocked-google-user',
                'email' => 'blocked@example.test',
                'email_verified' => true,
                'name' => 'Blocked User',
            ]),
        ]);
        $blockedUser = User::factory()->create([
            'email' => 'blocked@example.test',
            'status' => 'blocked',
        ]);

        $response = $this->withSession(['oauth.google.state' => 'expected-state'])
            ->get(route('auth.google.callback', [
                'state' => 'expected-state',
                'code' => 'authorization-code',
            ]));

        $response->assertRedirectToRoute('login');
        $response->assertSessionHas('error', 'Akun ini diblokir oleh admin.');
        $this->assertGuest();
        $this->assertDatabaseHas('users', [
            'id' => $blockedUser->id,
            'google_id' => null,
            'status' => 'blocked',
        ]);
    }

    public function test_google_callback_rejects_a_mismatched_oauth_state(): void
    {
        Http::preventStrayRequests();

        $response = $this->withSession(['oauth.google.state' => 'expected-state'])
            ->get(route('auth.google.callback', [
                'state' => 'attacker-state',
                'code' => 'authorization-code',
            ]));

        $response->assertRedirectToRoute('login');
        $response->assertSessionHas('error', 'Sesi login Google tidak valid atau sudah kedaluwarsa. Coba lagi.');
        $this->assertGuest();
    }

    public function test_google_login_shows_a_clear_message_when_oauth_is_not_configured(): void
    {
        config([
            'services.google.client_id' => null,
            'services.google.client_secret' => null,
        ]);

        $response = $this->get(route('auth.google.redirect'));

        $response->assertRedirectToRoute('login');
        $response->assertSessionHas('error', 'Login Google belum dikonfigurasi. Silakan gunakan email dan password.');
    }
}
