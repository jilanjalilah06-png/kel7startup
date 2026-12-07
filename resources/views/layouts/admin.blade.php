<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#102b57">
    <link rel="icon" href="{{ asset('icons/reloop-192.png') }}" type="image/png">
    <title>@yield('title', 'Console Admin — Reloop')</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="admin-console-body">
    <aside class="admin-console-sidebar" aria-label="Navigasi admin">
        <a class="admin-console-brand brand" href="{{ route('admin.dashboard') }}" aria-label="Reloop Console Admin">
            <img class="brand-mark admin-console-brand-mark" src="{{ asset('icons/reloop-512.png') }}" alt="">
        </a>

        <nav class="admin-console-nav">
            <a href="{{ route('admin.dashboard') }}" class="{{ request()->routeIs('admin.dashboard') ? 'is-active' : '' }}">
                <span aria-hidden="true">⌂</span><strong>Dashboard</strong>
            </a>
            <a href="{{ route('admin.product-approvals.index') }}" class="{{ request()->routeIs('admin.product-approvals.*') ? 'is-active' : '' }}">
                <span aria-hidden="true">◉</span><strong>Moderasi</strong>
                @if (($pendingModeration = ($pendingProducts ?? \App\Models\Product::where('approval_status', 'pending')->count())))<b>{{ $pendingModeration }}</b>@endif
            </a>
            <a href="{{ route('admin.users') }}" class="{{ request()->routeIs('admin.users') ? 'is-active' : '' }}">
                <span aria-hidden="true">♙</span><strong>Pengguna</strong>
            </a>
            <a href="{{ route('admin.history') }}" class="{{ request()->routeIs('admin.history') ? 'is-active' : '' }}">
                <span aria-hidden="true">ⓘ</span><strong>Laporan &amp; Sengketa</strong>
                <b>{{ \App\Models\AdminActivityLog::count() }}</b>
            </a>
            <a href="{{ route('admin.withdrawals') }}" class="{{ request()->routeIs('admin.withdrawals') ? 'is-active' : '' }}">
                <span aria-hidden="true">▱</span><strong>Transaksi</strong>
            </a>
            <a href="{{ route('admin.vouchers.index') }}" class="{{ request()->routeIs('admin.vouchers.*') ? 'is-active' : '' }}">
                <span aria-hidden="true">%</span><strong>Voucher</strong>
            </a>
            <a href="{{ route('admin.stok') }}" class="{{ request()->routeIs('admin.stok') ? 'is-active' : '' }}">
                <span aria-hidden="true">◇</span><strong>Konten &amp; Kategori</strong>
            </a>
        </nav>

        <div class="admin-console-mobile-actions">
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" aria-label="Keluar" title="Keluar">↪</button>
            </form>
        </div>

        <div class="admin-console-account">
            <span>{{ mb_substr(auth()->user()->name, 0, 1) }}</span>
            <div><strong>{{ auth()->user()->name }}</strong><small>Super Admin</small></div>
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit" aria-label="Keluar" title="Keluar">↪</button>
            </form>
        </div>
    </aside>

    <main class="admin-console-main">
        <header class="admin-console-header">
            <div>
                <p>Console Admin</p>
                <h1>@yield('page-title', 'Dashboard')</h1>
            </div>
            <div class="admin-console-actions">
                <a href="{{ route('admin.history') }}" class="admin-console-search">Cari user, listing, atau order</a>
                <button type="button" class="admin-console-icon" aria-label="Notifikasi">♧</button>
                <a href="{{ route('admin.history') }}" class="admin-console-export">Unduh laporan</a>
            </div>
        </header>
        @if (session('success')) <p class="admin-console-alert" role="status">{{ session('success') }}</p> @endif
        @if (session('error')) <p class="admin-console-alert admin-console-alert--error" role="alert">{{ session('error') }}</p> @endif
        @yield('content')
    </main>
</body>
</html>
