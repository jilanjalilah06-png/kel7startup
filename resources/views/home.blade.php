@extends('layouts.marketplace')

@section('title', 'Reloop — Temukan barang baik di sekitarmu')

@section('content')
    <div class="marketplace-screen" id="top">
        @if (session('status') || session('error'))
            <section class="marketplace-auth-notice {{ session('error') ? 'is-error' : '' }}" role="{{ session('error') ? 'alert' : 'status' }}">
                <span>{{ session('error') ?? session('status') }}</span>
            </section>
        @endif

        <section class="welcome-panel" aria-labelledby="welcome-title">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">PASAR KEDUA, CERITA BARU</p>
                <h1 id="welcome-title">Hai, {{ auth()->user()?->name ? explode(' ', auth()->user()->name)[0] : 'anak kos' }}! <span aria-hidden="true">👋</span></h1>
                <p>Lagi cari apa hari ini?</p>
            </div>
            <div class="welcome-actions">
                <div class="location-pill" aria-label="Marketplace Reloop">
                    <span aria-hidden="true">♻</span> Marketplace preloved
                </div>
                <a class="budget-browse-link" href="#budget-title">Jelajahi harga hemat <span aria-hidden="true">→</span></a>
            </div>
        </section>

        <section class="marketplace-section trending-products-section" aria-label="Barang trending dan promo minggu ini">
            <div class="trending-showcase-card">
                @if ($searchTerm === '')
                    <div class="marketplace-section-heading">
                        <div>
                            <p class="marketplace-kicker">PILIHAN BUATMU 🔥</p>
                            <h2 id="trending-products-title">Barang trending</h2>
                        </div>
                        <a href="#product-list">Lihat semua <span aria-hidden="true">→</span></a>
                    </div>
                    <div class="trending-category-strip" role="list" aria-label="Foto barang trending berdasarkan kategori">
                        @forelse ($trendingProducts->unique('kategori') as $product)
                            @php
                                $categoryIcon = match ($product->kategori) {
                                    'Elektronik' => '🌀',
                                    'Fashion' => '🧥',
                                    'Rumah Tangga' => '🫙',
                                    'Perawatan' => '🧼',
                                    'Stationery' => '📓',
                                    default => '🪑',
                                };
                            @endphp
                            <article class="trending-category-card" role="listitem">
                                <div class="trending-category-photo">
                                    <span class="trending-category-placeholder-icon" aria-hidden="true">{{ $categoryIcon }}</span>
                                    <span class="trending-category-placeholder-label">Foto menyusul</span>
                                </div>
                                <span class="trending-category-name">{{ $product->kategori }}</span>
                            </article>
                        @empty
                            @foreach ([
                                ['name' => 'Furniture', 'icon' => '🪑'],
                                ['name' => 'Elektronik', 'icon' => '🌀'],
                                ['name' => 'Fashion', 'icon' => '🧥'],
                                ['name' => 'Rumah Tangga', 'icon' => '🫙'],
                                ['name' => 'Perawatan', 'icon' => '🧼'],
                                ['name' => 'Stationery', 'icon' => '📓'],
                            ] as $category)
                                <article class="trending-category-card" role="listitem">
                                    <div class="trending-category-photo">
                                        <span class="trending-category-placeholder-icon" aria-hidden="true">{{ $category['icon'] }}</span>
                                        <span class="trending-category-placeholder-label">Foto menyusul</span>
                                    </div>
                                    <span class="trending-category-name">{{ $category['name'] }}</span>
                                </article>
                            @endforeach
                        @endforelse
                    </div>
                @endif

                <section class="promo-banner {{ $searchTerm === '' ? 'trending-showcase-promo' : '' }}" aria-label="Promo minggu ini">
                    <div class="promo-copy">
                        <span class="promo-label">PROMO MINGGU INI</span>
                        <h2>Upgrade kamar,<br>tanpa bikin dompet ambyar</h2>
                        <p>Barang bagus nggak harus baru.</p>
                        <a href="#product-list">Cek koleksinya <span aria-hidden="true">→</span></a>
                    </div>
                    <div class="promo-illustration" aria-hidden="true">
                        <span class="promo-star">✦</span>
                        <span class="promo-chair-back"></span>
                        <span class="promo-chair-seat"></span>
                        <span class="promo-chair-leg promo-chair-leg-left"></span>
                        <span class="promo-chair-leg promo-chair-leg-right"></span>
                    </div>
                </section>
            </div>
        </section>

        <section class="marketplace-section" aria-labelledby="nearby-title">
            <div class="marketplace-section-heading">
                <div>
                    <p class="marketplace-kicker">{{ $searchTerm !== '' ? 'HASIL PENCARIAN' : 'BARU DI-UPLOAD · BANYAK DICARI 🔥' }}</p>
                    <h2 id="nearby-title">{{ $searchTerm !== '' ? 'Hasil untuk “'.$searchTerm.'”' : 'Barang baru buatmu ♻' }}</h2>
                </div>
                <label class="market-sort-control">
                    <span class="sr-only">Urutkan produk</span>
                    <select aria-label="Urutkan produk" data-product-sort>
                        <option value="terbaru" @selected(request('sort') !== 'termurah')>Terbaru</option>
                        <option value="termurah" @selected(request('sort') === 'termurah')>Termurah</option>
                    </select>
                </label>
            </div>

            <div class="category-scroller" role="group" aria-label="Filter kategori barang">
                <button type="button" class="category-chip is-active" data-category-filter="all">Semua</button>
                <button type="button" class="category-chip" data-category-filter="Furniture">Furniture</button>
                <button type="button" class="category-chip" data-category-filter="Elektronik">Elektronik</button>
                <button type="button" class="category-chip" data-category-filter="Fashion">Fashion</button>
                <button type="button" class="category-chip" data-category-filter="Rumah Tangga">Rumah tangga</button>
            </div>

            @if ($products->isEmpty())
                <div class="marketplace-empty">
                    <span aria-hidden="true">♻</span>
                    <strong>{{ $searchTerm !== '' ? 'Barang belum ditemukan' : 'Barang baik segera hadir' }}</strong>
                    <p>{{ $searchTerm !== '' ? 'Coba kata kunci lain atau hapus pencarianmu.' : 'Belum ada listing aktif. Coba lagi nanti atau mulai jual barang pertamamu.' }}</p>
                    @auth
                        @if (auth()->user()->role === 'penjual')
                            <a class="market-button market-button-dark" href="{{ route('penjual.products.create') }}">Jual barang</a>
                        @elseif (auth()->user()->role === 'pembeli')
                            <a class="market-button market-button-dark" href="{{ route('pembeli.jadipenjual') }}">Mulai jualan</a>
                        @endif
                    @else
                        <a class="market-button market-button-dark" href="{{ route('register') }}">Mulai jualan</a>
                    @endauth
                </div>
            @else
                <p class="product-result-count" data-product-result-count>{{ number_format($products->count(), 0, ',', '.') }} barang ditemukan</p>
                <div class="marketplace-product-grid" id="product-list">
                    @foreach ($products as $product)
                        @php
                            $categoryIcon = match ($product->kategori) {
                                'Elektronik' => '🌀',
                                'Fashion' => '🧥',
                                'Rumah Tangga' => '🫙',
                                'Perawatan' => '🧼',
                                'Stationery' => '📓',
                                default => '🪑',
                            };
                        @endphp
                        <article class="market-product-card" data-product-card data-category="{{ $product->kategori }}" data-product-id="{{ $product->id }}" data-product-price="{{ $product->harga }}">
                            <a class="market-product-art" href="{{ route('produk.show', $product) }}" aria-label="Lihat {{ $product->nama }}">
                                @if ($product->foto)
                                    <img src="{{ asset('storage/'.$product->foto) }}" alt="{{ $product->nama }}" loading="lazy" data-product-image>
                                    <span class="market-product-emoji market-product-image-fallback" data-product-image-fallback hidden aria-hidden="true">{{ $categoryIcon }}</span>
                                @else
                                    <span class="market-product-emoji" aria-hidden="true">{{ $categoryIcon }}</span>
                                @endif
                                <span class="market-product-tag">{{ $product->harga < 50000 ? 'Under 50K' : 'Layak pakai' }}</span>
                            </a>
                            <button class="market-favorite-button" type="button" aria-label="Simpan ke wishlist" aria-pressed="false" data-favorite>♡</button>
                            <div class="market-product-info">
                                <span class="market-product-category">{{ $product->kategori }}</span>
                                <a class="market-product-name" href="{{ route('produk.show', $product) }}" data-product-search-text>{{ $product->nama }}</a>
                                <strong>Rp{{ number_format($product->harga, 0, ',', '.') }}</strong>
                                @include('produk.partials.seller-rating', ['seller' => $product->seller])
                                <div class="market-product-meta">
                                    <span>⌖ {{ $product->seller->sellerProfile?->nama_toko ?? 'Penjual Reloop' }}</span>
                                    <span>{{ $product->stok }} tersedia</span>
                                </div>
                            </div>
                            @include('produk.partials.card-actions', ['product' => $product])
                        </article>
                    @endforeach
                </div>
                <p class="marketplace-no-results" data-empty-search hidden>Belum ada barang yang cocok. Coba kata kunci atau kategori lain, ya.</p>
            @endif
        </section>

        <section class="marketplace-section budget-section" aria-labelledby="budget-title">
            <div class="marketplace-section-heading">
                <div>
                    <p class="marketplace-kicker">TEMUAN HARI INI ✨</p>
                    <h2 id="budget-title">Under 50K</h2>
                </div>
                <a href="#product-list" data-budget-filter>Jelajahi harga hemat <span aria-hidden="true">→</span></a>
            </div>
            @if ($budgetProducts->isEmpty())
                <div class="budget-note">
                    <span aria-hidden="true">✦</span>
                    <p>Barang preloved pilihan dengan harga di bawah Rp50.000 akan muncul di sini.</p>
                </div>
            @else
                <div class="marketplace-product-grid budget-product-grid">
                    @foreach ($budgetProducts as $product)
                        @php
                            $categoryIcon = match ($product->kategori) {
                                'Elektronik' => '🌀',
                                'Fashion' => '🧥',
                                'Rumah Tangga' => '🫙',
                                'Perawatan' => '🧼',
                                'Stationery' => '📓',
                                default => '🪑',
                            };
                        @endphp
                        <article class="market-product-card" data-product-card data-category="{{ $product->kategori }}" data-product-id="{{ $product->id }}" data-product-price="{{ $product->harga }}">
                            <a class="market-product-art" href="{{ route('produk.show', $product) }}" aria-label="Lihat {{ $product->nama }}">
                                @if ($product->foto)
                                    <img src="{{ asset('storage/'.$product->foto) }}" alt="{{ $product->nama }}" loading="lazy" data-product-image>
                                    <span class="market-product-emoji market-product-image-fallback" data-product-image-fallback hidden aria-hidden="true">{{ $categoryIcon }}</span>
                                @else
                                    <span class="market-product-emoji" aria-hidden="true">{{ $categoryIcon }}</span>
                                @endif
                                <span class="market-product-tag">Harga hemat</span>
                            </a>
                            <button class="market-favorite-button" type="button" aria-label="Simpan ke wishlist" aria-pressed="false" data-favorite>♡</button>
                            <div class="market-product-info">
                                <span class="market-product-category">{{ $product->kategori }}</span>
                                <a class="market-product-name" href="{{ route('produk.show', $product) }}" data-product-search-text>{{ $product->nama }}</a>
                                <strong>Rp{{ number_format($product->harga, 0, ',', '.') }}</strong>
                                @include('produk.partials.seller-rating', ['seller' => $product->seller])
                                <div class="market-product-meta">
                                    <span>⌖ {{ $product->seller->sellerProfile?->nama_toko ?? 'Penjual Reloop' }}</span>
                                    <span>{{ $product->stok }} tersedia</span>
                                </div>
                            </div>
                            @include('produk.partials.card-actions', ['product' => $product])
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="wishlist-section marketplace-section" id="wishlist" aria-labelledby="wishlist-title">
            <div class="marketplace-section-heading">
                <div>
                    <p class="marketplace-kicker">SIMPAN DULU, PUTUSKAN NANTI</p>
                    <h2 id="wishlist-title">Wishlist kamu <span aria-hidden="true">♡</span></h2>
                </div>
                <span class="wishlist-count" data-wishlist-count>0 barang</span>
            </div>
            <p class="wishlist-empty" data-wishlist-empty>Ketuk ikon ♡ pada barang yang kamu suka untuk menyimpannya di sini.</p>
            <div class="wishlist-list" data-wishlist-list></div>
        </section>

        <section class="account-shortcut marketplace-section" id="account" aria-labelledby="account-title">
            <div>
                <p class="marketplace-kicker">AKUN RELOOP</p>
                <h2 id="account-title">Satu akun, beli dan jual</h2>
                <p>Kelola aktivitasmu dan pantau semua barang dalam satu tempat.</p>
            </div>
            <div class="account-shortcut-actions">
                <a href="{{ route('landing') }}">Tentang Reloop <span aria-hidden="true">→</span></a>
                @auth
                    <a href="{{ route('profile') }}#account-completion">Kelengkapan akun <span aria-hidden="true">→</span></a>
                    @if (auth()->user()->role === 'pembeli')
                        <a href="{{ route('pembeli.pesanan') }}">Pesanan saya <span aria-hidden="true">→</span></a>
                        <a href="{{ route('pembeli.jadipenjual') }}">Mulai jualan <span aria-hidden="true">→</span></a>
                    @elseif (auth()->user()->role === 'penjual')
                        <a href="{{ route('penjual.dashboard') }}">Dashboard penjual <span aria-hidden="true">→</span></a>
                        <a href="{{ route('penjual.products.index') }}">Listing saya <span aria-hidden="true">→</span></a>
                    @else
                        <a href="{{ route('admin.dashboard') }}">Admin console <span aria-hidden="true">→</span></a>
                    @endif
                    <form method="POST" action="{{ route('logout') }}">@csrf
                        <button type="submit">Keluar dari akun <span aria-hidden="true">→</span></button>
                    </form>
                @else
                    <a href="{{ route('login') }}">Masuk ke akun <span aria-hidden="true">→</span></a>
                    <a href="{{ route('register') }}">Buat akun gratis <span aria-hidden="true">→</span></a>
                    <button type="button" data-install-app><span aria-hidden="true">↓</span> Pasang Reloop</button>
                @endauth
            </div>
        </section>
    </div>
@endsection
