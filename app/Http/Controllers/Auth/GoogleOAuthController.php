<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class GoogleOAuthController extends Controller
{
    private const GOOGLE_AUTHORIZATION_URL = 'https://accounts.google.com/o/oauth2/v2/auth';

    private const GOOGLE_TOKEN_URL = 'https://oauth2.googleapis.com/token';

    private const GOOGLE_USER_INFO_URL = 'https://openidconnect.googleapis.com/v1/userinfo';

    public function redirect(Request $request): RedirectResponse
    {
        $clientId = config('services.google.client_id');
        $redirectUri = config('services.google.redirect');

        if (! is_string($clientId) || $clientId === ''
            || ! is_string(config('services.google.client_secret'))
            || config('services.google.client_secret') === ''
            || ! is_string($redirectUri) || $redirectUri === '') {
            return to_route('login')->with('error', 'Login Google belum dikonfigurasi. Silakan gunakan email dan password.');
        }

        $state = Str::random(64);
        $request->session()->put('oauth.google.state', $state);

        $query = http_build_query([
            'client_id' => $clientId,
            'redirect_uri' => $redirectUri,
            'response_type' => 'code',
            'scope' => 'openid email profile',
            'state' => $state,
            'prompt' => 'select_account',
        ]);

        return redirect()->away(self::GOOGLE_AUTHORIZATION_URL.'?'.$query);
    }

    public function callback(Request $request): RedirectResponse
    {
        $expectedState = $request->session()->pull('oauth.google.state');
        $receivedState = $request->query('state');

        if (! is_string($expectedState) || ! is_string($receivedState)
            || ! hash_equals($expectedState, $receivedState)) {
            return to_route('login')->with('error', 'Sesi login Google tidak valid atau sudah kedaluwarsa. Coba lagi.');
        }

        if ($request->filled('error')) {
            return to_route('login')->with('error', 'Login Google dibatalkan. Kamu bisa mencoba lagi kapan saja.');
        }

        $code = $request->query('code');
        $clientId = config('services.google.client_id');
        $clientSecret = config('services.google.client_secret');
        $redirectUri = config('services.google.redirect');

        if (! is_string($code) || $code === ''
            || ! is_string($clientId) || $clientId === ''
            || ! is_string($clientSecret) || $clientSecret === ''
            || ! is_string($redirectUri) || $redirectUri === '') {
            return to_route('login')->with('error', 'Respons login Google tidak lengkap. Silakan coba lagi.');
        }

        try {
            $tokenResponse = Http::asForm()
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(10)
                ->post(self::GOOGLE_TOKEN_URL, [
                    'code' => $code,
                    'client_id' => $clientId,
                    'client_secret' => $clientSecret,
                    'redirect_uri' => $redirectUri,
                    'grant_type' => 'authorization_code',
                ]);
        } catch (ConnectionException) {
            Log::warning('Google OAuth token endpoint is unavailable.');

            return to_route('login')->with('error', 'Google tidak dapat dihubungi saat ini. Coba lagi nanti.');
        }

        $accessToken = $tokenResponse->json('access_token');

        if (! $tokenResponse->successful() || ! is_string($accessToken) || $accessToken === '') {
            Log::warning('Google OAuth token exchange was rejected.', [
                'status' => $tokenResponse->status(),
            ]);

            return to_route('login')->with('error', 'Google tidak dapat memverifikasi login ini. Coba lagi.');
        }

        try {
            $profileResponse = Http::withToken($accessToken)
                ->acceptJson()
                ->connectTimeout(5)
                ->timeout(10)
                ->get(self::GOOGLE_USER_INFO_URL);
        } catch (ConnectionException) {
            Log::warning('Google OAuth user information endpoint is unavailable.');

            return to_route('login')->with('error', 'Profil Google tidak dapat dimuat saat ini. Coba lagi nanti.');
        }

        $googleId = $profileResponse->json('sub');
        $email = $profileResponse->json('email');
        $name = $profileResponse->json('name');
        $emailVerified = $profileResponse->json('email_verified');

        if (! $profileResponse->successful() || ! is_string($googleId) || $googleId === ''
            || ! is_string($email) || filter_var($email, FILTER_VALIDATE_EMAIL) === false
            || $emailVerified !== true) {
            Log::warning('Google OAuth returned an invalid or unverified user profile.', [
                'status' => $profileResponse->status(),
            ]);

            return to_route('login')->with('error', 'Akun Google harus memiliki email terverifikasi untuk masuk.');
        }

        $user = User::query()->where('google_id', $googleId)->first();

        if (! $user) {
            $user = User::query()->where('email', $email)->first();

            if ($user?->isBlocked()) {
                return to_route('login')->with('error', 'Akun ini diblokir oleh admin.');
            }

            if ($user && $user->google_id !== null && $user->google_id !== $googleId) {
                return to_route('login')->with('error', 'Email ini sudah terhubung ke akun Google lain.');
            }

            if (! $user) {
                $user = new User([
                    'name' => is_string($name) && $name !== '' ? $name : Str::before($email, '@'),
                    'email' => $email,
                    'password' => Str::random(64),
                    'role' => 'pembeli',
                    'google_id' => $googleId,
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
            } else {
                $user->forceFill([
                    'google_id' => $googleId,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            }
        }

        if ($user->isBlocked()) {
            return to_route('login')->with('error', 'Akun ini diblokir oleh admin.');
        }

        Auth::login($user);
        $request->session()->regenerate();

        return redirect()->intended(route('dashboard', absolute: false));
    }
}
