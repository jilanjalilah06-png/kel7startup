<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class AdminLoginController extends Controller
{
    public function create(): View
    {
        return view('admin.login');
    }

    public function store(Request $request): RedirectResponse
    {
        $credentials = $request->validate([
            'email' => ['required', 'string', 'email'],
            'password' => ['required', 'string'],
        ]);
        $configuredEmail = config('admin.email');
        $configuredPassword = config('admin.password');

        $email = Str::lower(trim($credentials['email']));
        $passwordMatchesConfiguration = ! is_string($configuredPassword)
            || $configuredPassword === ''
            || hash_equals($configuredPassword, $credentials['password']);
        $emailMatchesConfiguration = ! is_string($configuredEmail)
            || $configuredEmail === ''
            || $email === Str::lower($configuredEmail);

        if (is_string($configuredEmail) && $configuredEmail !== '') {
            $user = User::query()
                ->where('role', 'admin')
                ->whereRaw('LOWER(email) = ?', [Str::lower($configuredEmail)])
                ->first();
        } else {
            $adminUsers = User::query()->where('role', 'admin')->get();
            abort_unless($adminUsers->count() === 1, 503, 'Akun admin utama belum siap atau konfigurasi admin tidak valid.');
            $user = $adminUsers->first();
        }

        if (! $user instanceof User) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi admin tidak sesuai.',
            ]);
        }

        if (
            $email !== Str::lower($user->email)
            || ! $passwordMatchesConfiguration
            || ! $emailMatchesConfiguration
            || ! $user instanceof User
            || ! Hash::check($credentials['password'], $user->password)
            || $user->status !== 'aktif'
        ) {
            throw ValidationException::withMessages([
                'email' => 'Email atau kata sandi admin tidak sesuai.',
            ]);
        }

        Auth::login($user);
        $request->session()->regenerate();

        return to_route('admin.dashboard');
    }

    public function setup(): View|RedirectResponse
    {
        if (User::where('role', 'admin')->exists()) {
            return redirect()->route('admin.login');
        }

        return view('admin.setup');
    }

    public function bootstrap(Request $request): RedirectResponse
    {
        if (User::where('role', 'admin')->exists()) {
            throw ValidationException::withMessages([
                'email' => 'Akun admin utama sudah dibuat. Tidak boleh membuat akun admin baru.',
            ]);
        }

        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:users,email'],
            'password' => ['required', 'string', 'min:12', 'confirmed'],
        ]);

        $admin = User::create([
            'name' => $data['name'],
            'email' => Str::lower(trim($data['email'])),
            'password' => $data['password'],
            'role' => 'admin',
            'status' => 'aktif',
            'email_verified_at' => null,
        ]);

        config([
            'admin.email' => $admin->email,
            'admin.password' => $data['password'],
        ]);

        Auth::login($admin);
        $request->session()->regenerate();

        return to_route('admin.dashboard')->with(
            'success',
            'Akun admin utama berhasil dibuat untuk Tim Reloop.',
        );
    }
}
