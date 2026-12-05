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
    <header class="site-header {{ auth()->check() && !request()->routeIs('landing') ? 'marketplace-site-header' : '' }}">
        <a class="brand" href="{{ auth()->check() ? route('home') : (request()->routeIs('landing') ? route('login') : route('landing')) }}" aria-label="Reloop, ke beranda">
            <span class="brand-mark" aria-hidden="true">↻</span>
            <span>RELO<span>O</span>P</span>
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
            @if (request()->routeIs('home'))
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
            @endif
            <div class="header-actions">
                @include('layouts.partials.header-cart')
                @include('layouts.partials.header-notifications')
            </div>
        @endif
    </header>

    @if (auth()->check() && !request()->routeIs('landing'))
        <div class="marketplace-app-shell">
            <aside class="marketplace-sidebar" aria-label="Navigasi marketplace">
                <div class="marketplace-sidebar-heading">
                    <span>NAVIGASI</span>
                    <strong>Menu utama</strong>
                </div>
                <nav class="marketplace-sidebar-nav">
                    <a class="marketplace-sidebar-link @if (request()->routeIs('home')) is-active @endif"
                        href="{{ route('home') }}"
                        aria-label="Beranda"
                        @if (request()->routeIs('home')) aria-current="page" @endif>
                        <span aria-hidden="true">⌂</span>
                        <strong>Beranda</strong>
                    </a>
                    @if (in_array(auth()->user()->role, ['pembeli', 'penjual'], true))
                        <a class="marketplace-sidebar-link @if (request()->routeIs('chats.*')) is-active @endif"
                            href="{{ route('chats.index', absolute: false) }}"
                            aria-label="Pesan"
                            @if (request()->routeIs('chats.*')) aria-current="page" @endif>
                            <span aria-hidden="true">✉</span>
                            <strong>Pesan</strong>
                        </a>
                        @if (auth()->user()->role === 'penjual')
                            <a class="marketplace-sidebar-link marketplace-sidebar-link-action @if (request()->routeIs('penjual.products.create')) is-active @endif"
                                href="{{ route('penjual.products.create') }}"
                                aria-label="Tambah produk"
                                @if (request()->routeIs('penjual.products.create')) aria-current="page" @endif>
                                <span aria-hidden="true">+</span>
                                <strong>Tambah produk</strong>
                            </a>
                        @else
                            <a class="marketplace-sidebar-link marketplace-sidebar-link-action @if (request()->routeIs('pembeli.jadipenjual')) is-active @endif"
                                href="{{ route('pembeli.jadipenjual') }}"
                                aria-label="Bergabung menjadi penjual"
                                @if (request()->routeIs('pembeli.jadipenjual')) aria-current="page" @endif>
                                <span aria-hidden="true">+</span>
                                <strong>Jadi penjual</strong>
                            </a>
                        @endif
                    @else
                        <a class="marketplace-sidebar-link @if (request()->routeIs('admin.dashboard')) is-active @endif"
                            href="{{ route('admin.dashboard') }}"
                            aria-label="Dashboard admin"
                            @if (request()->routeIs('admin.dashboard')) aria-current="page" @endif>
                            <span aria-hidden="true">▦</span>
                            <strong>Admin console</strong>
                        </a>
                    @endif
                    <a class="marketplace-sidebar-link @if (request()->routeIs('assistant.*')) is-active @endif"
                        href="{{ route('assistant.index') }}"
                        aria-label="Assistant"
                        @if (request()->routeIs('assistant.*')) aria-current="page" @endif>
                        <span aria-hidden="true">✦</span>
                        <strong>Assistant</strong>
                    </a>
                    <a class="marketplace-sidebar-link @if (request()->routeIs('profile')) is-active @endif"
                        href="{{ route('profile') }}"
                        aria-label="Akun"
                        @if (request()->routeIs('profile')) aria-current="page" @endif>
                        <span aria-hidden="true">♙</span>
                        <strong>Akun</strong>
                    </a>
                </nav>
                <form class="marketplace-sidebar-footer" method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button class="marketplace-sidebar-logout" type="submit" aria-label="Logout">
                        <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M13 4h6v16h-6" />
                            <path d="M14 12H3" />
                            <path d="m7 8-4 4 4 4" />
                        </svg>
                        <small>Logout</small>
                    </button>
                </form>
            </aside>
            <main class="marketplace-main">
                @yield('content')
            </main>
        </div>
    @else
        <main>
            @yield('content')
        </main>
    @endif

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
