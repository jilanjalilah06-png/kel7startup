<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#f5f3ec">
    <meta name="description" content="Temukan barang preloved berkualitas, jual barang dengan mudah, dan hidupkan kembali barang bersama Reloop.">
    <meta name="mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="service-worker" content="{{ asset('sw.js') }}">
    <link rel="manifest" href="{{ asset('manifest.webmanifest') }}">
    <link rel="icon" href="{{ asset('icons/reloop.svg') }}" type="image/svg+xml">
    <link rel="apple-touch-icon" href="{{ asset('icons/reloop-192.png') }}">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <title>@yield('title', 'Reloop — Marketplace preloved')</title>
</head>
<body class="reloop-app {{ request()->routeIs('produk.show') ? 'product-detail-mobile' : '' }}">
    <header class="site-header">
        <a class="brand" href="{{ auth()->check() ? route('home') : (request()->routeIs('landing') ? route('login') : route('landing')) }}" aria-label="Reloop, ke beranda">
            <span class="brand-mark" aria-hidden="true">↻</span>
            <span>RELO<span>O</span>P</span>
            @unless (request()->routeIs('landing'))
                <small>MARKETPLACE</small>
            @endunless
        </a>
        @if (request()->routeIs('landing'))
            <div class="landing-header-actions">
                @guest
                    <a href="{{ route('login') }}">Masuk</a>
                    <a href="{{ route('register') }}">Daftar gratis</a>
                @else
                    <a href="{{ route('home') }}">Jelajahi marketplace</a>
                    <a href="{{ route('profile') }}">Akun</a>
                @endguest
            </div>
        @else
            <div class="header-search-wrap" id="discovery">
                <form class="header-search" method="GET" action="{{ route('home') }}" role="search">
                    <label class="sr-only" for="header-product-search">Cari produk</label>
                    <span aria-hidden="true">⌕</span>
                    <input id="header-product-search" type="search" name="q" value="{{ request()->routeIs('home') ? request('q') : '' }}" placeholder="Cari barang preloved..." autocomplete="off" data-product-search>
                    <button type="button" class="header-search-clear" aria-label="Reset pencarian dan filter" data-clear-filter>×</button>
                    <button type="submit">Cari</button>
                </form>
                <section class="search-discovery" data-search-discovery hidden aria-label="Pencarian populer">
                    <div class="search-discovery-group">
                        <p>RIWAYATMU</p>
                        <div class="search-chips" data-search-history>
                            <span data-search-history-empty>Riwayat pencarian akan muncul di sini.</span>
                        </div>
                    </div>
                    <div class="trending-searches">
                        <div class="trending-heading"><strong>SEDANG TRENDING 🔥</strong><span aria-hidden="true">+</span></div>
                        <button type="button" data-search-suggestion="meja lipat"><span>1</span> meja lipat <small>Coba cari</small></button>
                        <button type="button" data-search-suggestion="baju thrift"><span>2</span> baju thrift <small>Coba cari</small></button>
                        <button type="button" data-search-suggestion="kandang kucing"><span>3</span> kandang kucing <small>Coba cari</small></button>
                        <button type="button" data-search-suggestion="rice cooker mini"><span>4</span> rice cooker mini <small>Coba cari</small></button>
                    </div>
                </section>
            </div>
            <div class="header-actions">
                @auth
                    @if (in_array(auth()->user()->role, ['pembeli', 'penjual'], true))
                        <div class="header-cart" data-header-cart data-user-id="{{ auth()->id() }}">
                            <button class="header-cart-toggle" type="button" aria-label="Keranjang belanja, 0 barang" aria-expanded="false" aria-controls="header-cart-panel" data-cart-toggle>
                                <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M3 4h2l2.1 10.1a2 2 0 0 0 2 1.6h7.8a2 2 0 0 0 2-1.6L20.5 8H6" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/><circle cx="10" cy="20" r="1.3" fill="currentColor"/><circle cx="18" cy="20" r="1.3" fill="currentColor"/></svg>
                                <span class="cart-count" data-cart-count hidden>0</span>
                            </button>
                            <section class="header-cart-panel" id="header-cart-panel" data-cart-panel hidden aria-label="Keranjang belanja">
                                <div class="cart-panel-heading"><strong>Keranjang kamu</strong><span data-cart-total-label>0 barang</span></div>
                                <div class="cart-panel-items" data-cart-items></div>
                                <p class="cart-empty-message" data-cart-empty>Keranjangmu masih kosong.</p>
                                <div class="cart-panel-footer" data-cart-footer hidden><span>Subtotal <strong data-cart-subtotal>Rp0</strong></span></div>
                            </section>
                        </div>
                    @endif
                @endauth
                <div class="header-notifications">
                    <button class="header-notification-toggle" type="button" aria-label="Notifikasi" aria-expanded="false" aria-controls="notification-panel" data-notification-toggle>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </button>
                    <section class="notification-panel" id="notification-panel" data-notification-panel hidden aria-label="Notifikasi">
                        <strong>Notifikasi</strong>
                        <p>Belum ada notifikasi. Aktivitas terbaru akan muncul di sini.</p>
                    </section>
                </div>
            </div>
        @endif
    </header>

    <main>
        @yield('content')
    </main>

    @auth
        <nav class="mobile-tabbar" aria-label="Navigasi aplikasi">
            <a href="{{ route('home') }}" @if (request()->routeIs('home')) aria-current="page" @endif><span aria-hidden="true">⌂</span>Beranda</a>
            @if (in_array(auth()->user()->role, ['pembeli', 'penjual'], true))
                <a href="{{ route('chats.index', absolute: false) }}" @if (request()->routeIs('chats.*')) aria-current="page" @endif><span aria-hidden="true">✉</span>Pesan</a>
            @else
                <a href="{{ route('admin.dashboard') }}"><span aria-hidden="true">✉</span>Pesan</a>
            @endif
            @if (auth()->user()->role === 'penjual')
                <a href="{{ route('penjual.products.create') }}" class="mobile-tabbar-add" aria-label="Tambah produk"><span aria-hidden="true">+</span></a>
            @elseif (auth()->user()->role === 'pembeli')
                <a href="{{ route('pembeli.jadipenjual') }}" class="mobile-tabbar-add" aria-label="Bergabung menjadi seller"><span aria-hidden="true">+</span></a>
            @else
                <a href="{{ route('admin.dashboard') }}" class="mobile-tabbar-add" aria-label="Admin console"><span aria-hidden="true">+</span></a>
            @endif
            <a href="{{ route('assistant.index') }}" @if (request()->routeIs('assistant.*')) aria-current="page" @endif><span aria-hidden="true">✦</span>Assistant</a>
            <a href="{{ route('profile') }}" @if (request()->routeIs('profile')) aria-current="page" @endif><span aria-hidden="true">♙</span>Akun</a>
        </nav>
    @endauth

    <div class="install-message" data-install-message role="status" aria-live="polite"></div>
</body>
</html>
