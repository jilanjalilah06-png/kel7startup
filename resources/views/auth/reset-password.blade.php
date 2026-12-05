@extends('layouts.auth')

@section('title', 'Buat Password Baru — Reloop')

@section('content')
    <div class="auth-form-heading">
        <span class="auth-form-eyebrow">AMANKAN AKUNMU</span>
        <h2>Buat password baru</h2>
        <p>Pilih password baru minimal 8 karakter untuk akun Reloop-mu.</p>
    </div>

    <form class="auth-form" method="POST" action="{{ route('password.update') }}">
        @csrf

        <input type="hidden" name="token" value="{{ $token }}">

        <div class="auth-field">
            <label for="email">Email</label>
            <input
                type="email"
                name="email"
                id="email"
                value="{{ old('email', $email) }}"
                class="@error('email') is-invalid @enderror"
                autocomplete="email"
                required
            >
            @error('email')
                <span class="auth-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password">Password baru</label>
            <div class="auth-password-control">
                <input
                    type="password"
                    name="password"
                    id="password"
                    class="@error('password') is-invalid @enderror"
                    autocomplete="new-password"
                    placeholder="Minimal 8 karakter"
                    required
                >
                <button class="auth-password-toggle" type="button" data-password-toggle="password" aria-controls="password" aria-label="Tampilkan password" aria-pressed="false">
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
            @error('password')
                <span class="auth-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password_confirmation">Konfirmasi password baru</label>
            <div class="auth-password-control">
                <input
                    type="password"
                    name="password_confirmation"
                    id="password_confirmation"
                    autocomplete="new-password"
                    placeholder="Ulangi password baru"
                    required
                >
                <button class="auth-password-toggle" type="button" data-password-toggle="password_confirmation" aria-controls="password_confirmation" aria-label="Tampilkan password" aria-pressed="false">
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
        </div>

        <button class="auth-submit" type="submit">Simpan password baru <span aria-hidden="true">→</span></button>
    </form>

    <p class="auth-switch"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
