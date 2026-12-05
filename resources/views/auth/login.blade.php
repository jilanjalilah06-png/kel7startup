@extends('layouts.auth')

@section('title', 'Masuk — Reloop')

@section('content')
    <div class="auth-form-heading">
        <span class="auth-form-eyebrow">SENANG MELIHATMU LAGI</span>
        <h2>Masuk ke akunmu</h2>
        <p>Lanjutkan berburu barang baik yang kamu suka.</p>
    </div>

    <form class="auth-form" method="POST" action="{{ route('login') }}">
        @csrf

        <div class="auth-field">
            <label for="email">Email</label>
            <input
                type="email"
                name="email"
                id="email"
                value="{{ old('email') }}"
                class="@error('email') is-invalid @enderror"
                autocomplete="username"
                placeholder="nama@email.com"
                autofocus
                required
            >
            @error('email')
                <span class="auth-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="auth-field">
            <div class="auth-label-row">
                <label for="password">Password</label>
                <a class="auth-forgot-link" href="{{ route('password.request') }}">Lupa password?</a>
            </div>
            <div class="auth-password-control">
                <input
                    type="password"
                    name="password"
                    id="password"
                    class="@error('password') is-invalid @enderror"
                    autocomplete="current-password"
                    placeholder="Masukkan password"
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

        <label class="auth-checkbox">
            <input type="checkbox" name="remember" value="1">
            <span>Ingat saya di perangkat ini</span>
        </label>

        <button class="auth-submit" type="submit">Masuk <span aria-hidden="true">→</span></button>
    </form>

    <div class="auth-divider"><span>atau masuk dengan</span></div>

    @include('auth.partials.google-button', ['label' => 'Lanjutkan dengan Google'])

    <p class="auth-switch">Belum punya akun? <a href="{{ route('register') }}">Daftar gratis</a></p>
@endsection
