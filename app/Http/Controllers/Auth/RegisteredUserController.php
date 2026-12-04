<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Auth\Events\Registered;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\View\View;
use Throwable;

class RegisteredUserController extends Controller
{
    /** Tampilkan halaman registrasi */
    public function create(): View
    {
        return view('auth.register');
    }

    /** Proses registrasi */
    public function store(Request $request): RedirectResponse
    {
        $request->merge([
            'email' => Str::lower(trim((string) $request->input('email', ''))),
        ]);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $user = User::create([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'role' => 'pembeli', // default role
        ]);
        AdminActivityLog::record(
            action: 'user_registered',
            subjectType: 'user',
            subjectId: $user->id,
            description: "Pengguna {$user->name} mendaftar sebagai pembeli.",
        );

        $verificationEmailSent = false;

        if (! in_array(config('mail.default'), ['log', 'array'], true)) {
            try {
                event(new Registered($user));
                $verificationEmailSent = true;
            } catch (Throwable $exception) {
                Log::error('Verification email could not be delivered during registration.', [
                    'user_id' => $user->id,
                    'exception' => $exception::class,
                ]);
            }
        }

        Auth::login($user);
        $request->session()->regenerate();

        if (! $verificationEmailSent) {
            return redirect()->route('home')->with(
                'error',
                'Akun berhasil dibuat, tetapi email verifikasi belum terkirim. Periksa pengaturan email lalu kirim ulang tautannya.',
            );
        }

        return redirect()->route('home');
    }
}
