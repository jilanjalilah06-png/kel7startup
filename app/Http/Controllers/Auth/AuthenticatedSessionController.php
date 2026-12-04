<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\AdminActivityLog;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AuthenticatedSessionController extends Controller
{
    /** Tampilkan halaman login */
    public function create(): View
    {
        return view('auth.login');
    }

    /** Proses login */
    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);
        $credentials['email'] = Str::lower($credentials['email']);

        if (! Auth::attempt($credentials, $request->boolean('remember'))) {
            throw ValidationException::withMessages([
                'email' => trans('auth.failed'),
            ]);
        }

        // Cek apakah akun diblokir admin
        $user = $request->user();

        if ($user instanceof User && $user->isBlocked()) {
            Auth::guard('web')->logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();
            throw ValidationException::withMessages([
                'email' => 'Akun Anda diblokir oleh admin.',
            ]);
        }

        $request->session()->regenerate();
        AdminActivityLog::record(
            action: 'user_login',
            subjectType: 'user',
            subjectId: $user->id,
            description: "{$user->name} masuk ke akun.",
        );

        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard');
        }

        if (! $user->hasVerifiedEmail()) {
            return redirect()->route('home');
        }

        return redirect()->intended(route('dashboard', absolute: false));
    }

    /** Logout */
    public function destroy(Request $request): RedirectResponse
    {
        $user = $request->user();
        if ($user instanceof User) {
            AdminActivityLog::record(
                action: 'user_logout',
                subjectType: 'user',
                subjectId: $user->id,
                description: "{$user->name} keluar dari akun.",
            );
        }

        Auth::guard('web')->logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        if ($user instanceof User && $user->role === 'admin') {
            return redirect()->route('admin.login');
        }

        return redirect()->route('home');
    }
}
