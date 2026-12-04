<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Reloop</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light">
<nav class="navbar navbar-expand-lg navbar-dark bg-dark">
    <div class="container">
        <a class="navbar-brand fw-bold" href="{{ route('home') }}">♻️ Reloop</a>
        <div class="navbar-nav ms-auto align-items-lg-center flex-row gap-2">
            @auth
                @if(auth()->user()->role === 'pembeli')
                    <a class="nav-link" href="{{ route('pembeli.pesanan') }}">Pesanan</a>
                    <a class="nav-link" href="{{ route('pembeli.jadipenjual') }}">Jadi Penjual</a>
                @elseif(auth()->user()->role === 'penjual')
                    <a class="nav-link" href="{{ route('penjual.dashboard') }}">Dashboard</a>
                    <a class="nav-link" href="{{ route('penjual.products.index') }}">Produk</a>
                    <a class="nav-link" href="{{ route('penjual.dompet') }}">Dompet</a>
                @else
                    <a class="nav-link" href="{{ route('admin.dashboard') }}">Dashboard</a>
                @endif
                <span class="nav-link text-info">{{ auth()->user()->name }}</span>
                <form method="POST" action="{{ route('logout') }}">@csrf
                    <button class="btn btn-sm btn-outline-light">Keluar</button>
                </form>
            @else
                <a class="nav-link" href="{{ route('login') }}">Masuk</a>
                <a class="nav-link" href="{{ route('register') }}">Daftar</a>
            @endauth
        </div>
    </div>
</nav>
<main class="container py-4" style="padding-bottom: 104px !important">
    @if (session('success')) <div class="alert alert-success">{{ session('success') }}</div> @endif
    @if (session('error'))   <div class="alert alert-danger">{{ session('error') }}</div> @endif
    @yield('content')
</main>
<nav class="d-md-none position-fixed bottom-0 start-50 translate-middle-x mb-2 bg-white border rounded-4 shadow" style="z-index:1030;width:min(540px,calc(100% - 20px))" aria-label="Navigasi aplikasi">
    <div class="d-flex align-items-center justify-content-around px-1" style="min-height:68px">
        <a class="d-flex flex-column align-items-center text-secondary text-decoration-none small" href="{{ route('home') }}"><span class="fs-5" aria-hidden="true">⌂</span><span>Beranda</span></a>
        @auth
            @if (in_array(auth()->user()->role, ['pembeli', 'penjual'], true))
                <a class="d-flex flex-column align-items-center text-secondary text-decoration-none small" href="{{ route('chats.index', absolute: false) }}"><span class="fs-5" aria-hidden="true">✉</span><span>Chat</span></a>
            @else
                <a class="d-flex flex-column align-items-center text-secondary text-decoration-none small" href="{{ route('admin.dashboard') }}"><span class="fs-5" aria-hidden="true">▦</span><span>Admin</span></a>
            @endif
            @if (auth()->user()->role === 'penjual')
                <a class="btn btn-warning rounded-4 d-flex flex-column align-items-center justify-content-center px-3 py-1" href="{{ route('penjual.products.create') }}" aria-label="Tambah produk"><span class="fs-4 lh-1" aria-hidden="true">+</span><span class="small fw-semibold">Jual</span></a>
            @elseif (auth()->user()->role === 'pembeli')
                <a class="btn btn-warning rounded-4 d-flex flex-column align-items-center justify-content-center px-3 py-1" href="{{ route('pembeli.jadipenjual') }}" aria-label="Jadi seller"><span class="fs-4 lh-1" aria-hidden="true">+</span><span class="small fw-semibold">Jadi seller</span></a>
            @else
                <a class="btn btn-warning rounded-4 d-flex flex-column align-items-center justify-content-center px-3 py-1" href="{{ route('admin.dashboard') }}" aria-label="Admin console"><span class="fs-4 lh-1" aria-hidden="true">+</span><span class="small fw-semibold">Admin</span></a>
            @endif
            @if (auth()->user()->role === 'pembeli')
                <a class="d-flex flex-column align-items-center text-secondary text-decoration-none small" href="{{ route('pembeli.pesanan') }}"><span class="fs-5" aria-hidden="true">▣</span><span>Pesanan</span></a>
            @elseif (auth()->user()->role === 'penjual')
                <a class="d-flex flex-column align-items-center text-secondary text-decoration-none small" href="{{ route('penjual.pesanan') }}"><span class="fs-5" aria-hidden="true">▣</span><span>Pesanan</span></a>
            @else
                <a class="d-flex flex-column align-items-center text-secondary text-decoration-none small" href="{{ route('admin.dashboard') }}"><span class="fs-5" aria-hidden="true">▦</span><span>Admin</span></a>
            @endif
            <a class="d-flex flex-column align-items-center text-secondary text-decoration-none small" href="{{ route('profile') }}"><span class="fs-5" aria-hidden="true">♙</span><span>Profil</span></a>
        @else
            <a class="d-flex flex-column align-items-center text-secondary text-decoration-none small" href="{{ route('login') }}"><span class="fs-5" aria-hidden="true">✉</span><span>Chat</span></a>
            <a class="btn btn-warning rounded-4 d-flex flex-column align-items-center justify-content-center px-3 py-1" href="{{ route('register') }}" aria-label="Mulai jualan"><span class="fs-4 lh-1" aria-hidden="true">+</span><span class="small fw-semibold">Jual</span></a>
            <a class="d-flex flex-column align-items-center text-secondary text-decoration-none small" href="{{ route('login') }}"><span class="fs-5" aria-hidden="true">▣</span><span>Pesanan</span></a>
            <a class="d-flex flex-column align-items-center text-secondary text-decoration-none small" href="{{ route('login') }}"><span class="fs-5" aria-hidden="true">♙</span><span>Profil</span></a>
        @endauth
    </div>
</nav>
</body>
</html>