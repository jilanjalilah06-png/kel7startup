<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f5f3ec">
    <meta name="description" content="Masuk atau daftar untuk menemukan barang preloved di Reloop.">
    <link rel="icon" href="{{ asset('icons/reloop.svg') }}" type="image/svg+xml">
    @vite('resources/css/auth.css')
    <title>@yield('title', 'Akun Reloop')</title>
</head>
<body class="auth-page">
    <header class="auth-header">
        <a class="auth-brand" href="{{ route('landing') }}" aria-label="Reloop, kembali ke beranda">
            <span class="auth-brand-mark" aria-hidden="true">↻</span>
            <span>RELO<span>O</span>P</span>
        </a>
        <a class="auth-home-link" href="{{ route('landing') }}">Kembali ke beranda <span aria-hidden="true">→</span></a>
    </header>

    <main class="auth-main">
        <section class="auth-story" aria-label="Tentang Reloop">
            <span class="auth-story-kicker">BARANG LAMA, CERITA BARU</span>
            <h1>Hal baik<br>layak <em>berputar.</em></h1>
            <p>Temukan barang preloved yang masih punya banyak cerita, atau mulai berbagi barang baikmu dengan komunitas.</p>
            <div class="auth-story-art" aria-hidden="true">
                <span class="auth-art-orbit auth-art-orbit-one"></span>
                <span class="auth-art-orbit auth-art-orbit-two"></span>
                <span class="auth-art-spark">✦</span>
                <span class="auth-art-seat"></span>
                <span class="auth-art-back"></span>
                <span class="auth-art-leg auth-art-leg-left"></span>
                <span class="auth-art-leg auth-art-leg-right"></span>
                <span class="auth-art-caption">KASIH KESEMPATAN KEDUA ♻</span>
            </div>
            <div class="auth-story-foot"><span>01</span><span class="auth-story-line"></span><span>BARANG BAIK BERPUTAR LAGI</span></div>
        </section>

        <section class="auth-panel">
            @if (session('error'))
                <div class="auth-alert" role="alert">{{ session('error') }}</div>
            @endif
            @if (session('success'))
                <div class="auth-success" role="status">{{ session('success') }}</div>
            @endif
            @yield('content')
            <p class="auth-privacy"><span aria-hidden="true">♢</span> Data akunmu dijaga dengan aman.</p>
        </section>
    </main>

    <footer class="auth-footer">
        <span>© {{ date('Y') }} RELOOP</span>
        <span>Marketplace preloved Indonesia</span>
    </footer>
    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const input = document.getElementById(toggle.dataset.passwordToggle);
                const isVisible = input.type === 'text';

                input.type = isVisible ? 'password' : 'text';
                toggle.setAttribute('aria-pressed', String(! isVisible));
                toggle.setAttribute('aria-label', isVisible ? 'Tampilkan password' : 'Sembunyikan password');
            });
        });
    </script>
</body>
</html>
