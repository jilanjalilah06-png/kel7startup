@extends('layouts.auth')

@section('title', 'Lupa Password — Reloop')

@section('content')
    <div class="auth-form-heading">
        <span class="auth-form-eyebrow">BANTUAN AKUN</span>
        <h2>Lupa password?</h2>
        <p>Masukkan email akunmu. Kami akan mengirim tautan untuk membuat password baru.</p>
    </div>

    <form class="auth-form" method="POST" action="{{ route('password.email') }}">
        @csrf

        <div class="auth-field">
            <label for="email">Email</label>
            <input
                type="email"
                name="email"
                id="email"
                value="{{ old('email') }}"
                class="@error('email') is-invalid @enderror"
                autocomplete="email"
                placeholder="nama@email.com"
                autofocus
                required
            >
            @error('email')
                <span class="auth-field-error">{{ $message }}</span>
            @enderror
        </div>

        <button class="auth-submit" type="submit">Kirim tautan reset <span aria-hidden="true">→</span></button>
    </form>

    <p class="auth-switch"><a href="{{ route('login') }}">Kembali ke halaman masuk</a></p>
@endsection
