@extends('layouts.auth')

@section('title', 'Masuk admin — Reloop')

@section('content')
    <div class="auth-form-heading">
        <span class="auth-form-eyebrow">AKSES TERBATAS</span>
        <h2>Masuk admin</h2>
        <p>Gunakan satu akun bersama untuk Tim Reloop maksimal 3 orang.</p>
    </div>

            <form method="POST" action="{{ route('admin.login.store') }}" class="auth-form">
                @csrf
                <div class="auth-field">
                    <label for="admin-email">Email admin</label>
                    <input id="admin-email" type="email" name="email" value="{{ old('email') }}" autocomplete="username" required>
                    @error('email')<span class="auth-field-error">{{ $message }}</span>@enderror
                </div>

                <div class="auth-field">
                    <label for="admin-password">Kata sandi</label>
                    <div class="auth-password-control">
                        <input id="admin-password" type="password" name="password" autocomplete="current-password" required>
                        <button class="auth-password-toggle" type="button" data-password-toggle="admin-password" aria-controls="admin-password" aria-label="Tampilkan password" aria-pressed="false">
                            <svg class="auth-eye-open" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                            </svg>
                            <svg class="auth-eye-closed" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" aria-hidden="true">
                                <path d="m3 3 18 18M10.6 10.6a2 2 0 0 0 2.8 2.8"></path>
                                <path d="M9.9 5.2A10.8 10.8 0 0 1 12 5c6.4 0 10 7 10 7a15.8 15.8 0 0 1-3.1 3.8M6.2 6.2C3.5 8.1 2 12 2 12s3.6 7 10 7a10.8 10.8 0 0 0 3-.4"></path>
                            </svg>
                        </button>
                    </div>
                    @error('password')<span class="auth-field-error">{{ $message }}</span>@enderror
                </div>

                <button class="auth-submit" type="submit">Masuk ke dashboard <span aria-hidden="true">→</span></button>
            </form>

    @if (! \App\Models\User::where('role', 'admin')->exists())
        <p class="auth-switch"><a href="{{ route('admin.setup') }}">Belum ada akun admin? Buat akun utama</a></p>
    @endif
@endsection
