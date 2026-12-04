@extends('layouts.marketplace')

@section('title', 'Kenalan dengan Reloop — Barang baik, cerita baru')

@section('content')
    <div class="landing-page">
        <section class="landing-hero">
            <div class="landing-hero-copy">
                <p class="landing-eyebrow">PASAR KEDUA, CERITA BARU</p>
                <h1>Barang baik<br>layak <em>berputar.</em></h1>
                <p>Reloop adalah marketplace untuk menemukan barang preloved berkualitas dan memberi barang kesayangan kesempatan kedua. Belanja lebih bijak, hemat, dan tetap penuh cerita.</p>
                <div class="landing-hero-actions">
                    @guest
                        <a class="landing-button landing-button-primary" href="{{ route('login') }}">Masuk untuk menjelajah <span aria-hidden="true">→</span></a>
                        <a class="landing-button landing-button-secondary" href="{{ route('register') }}">Buat akun gratis</a>
                    @else
                        <a class="landing-button landing-button-primary" href="{{ route('home') }}">Jelajahi marketplace <span aria-hidden="true">→</span></a>
                        <a class="landing-button landing-button-secondary" href="{{ route('profile') }}">Buka akun</a>
                    @endguest
                </div>
            </div>
            <div class="landing-hero-art" aria-hidden="true">
                <span class="landing-art-orbit landing-art-orbit-one"></span>
                <span class="landing-art-orbit landing-art-orbit-two"></span>
                <span class="landing-art-spark">✦</span>
                <span class="landing-art-chair-back"></span>
                <span class="landing-art-chair-seat"></span>
                <span class="landing-art-chair-leg landing-art-chair-leg-left"></span>
                <span class="landing-art-chair-leg landing-art-chair-leg-right"></span>
                <span class="landing-art-caption">PILIH LAGI · PAKAI LAGI · CERITAKAN LAGI</span>
            </div>
        </section>

        <section class="landing-benefits" aria-label="Keunggulan Reloop">
            <a href="{{ auth()->check() ? route('home') : route('register') }}" aria-label="Lebih ramah bumi">
                <span aria-hidden="true">♻</span>
                <div><strong>Lebih ramah bumi</strong><p>Perpanjang usia pakai barang yang masih punya banyak cerita.</p></div>
            </a>
            <a href="{{ auth()->check() ? route('home') : route('register') }}" aria-label="Temukan harga hemat">
                <span aria-hidden="true">✦</span>
                <div><strong>Temukan harga hemat</strong><p>Barang berkualitas dengan harga yang lebih bersahabat.</p></div>
            </a>
            <a href="{{ auth()->check() ? route('home') : route('register') }}" aria-label="Jual dengan mudah">
                <span aria-hidden="true">♡</span>
                <div><strong>Jual dengan mudah</strong><p>Bagikan barang baikmu dan temukan pemilik barunya.</p></div>
            </a>
        </section>

        <section class="landing-trending marketplace-section" aria-labelledby="landing-trending-title">
            <div class="marketplace-section-heading">
                <div>
                    <p class="marketplace-kicker">INSPIRASI BUATMU 🔥</p>
                    <h2 id="landing-trending-title">Barang trending</h2>
                </div>
                @guest
                    <a href="{{ route('register') }}">Daftar untuk melihat semua <span aria-hidden="true">→</span></a>
                @else
                    <a href="{{ route('home') }}">Lihat semua <span aria-hidden="true">→</span></a>
                @endguest
            </div>
            @if ($trendingProducts->isEmpty())
                <div class="landing-empty-products">
                    <span aria-hidden="true">♻</span>
                    <p>Barang pilihan akan segera hadir. Daftar atau masuk untuk mulai menjelajahi Reloop.</p>
                    @guest
                        <a href="{{ route('register') }}">Buat akun gratis <span aria-hidden="true">→</span></a>
                    @else
                        <a href="{{ route('home') }}">Jelajahi barang <span aria-hidden="true">→</span></a>
                    @endguest
                </div>
            @else
                <div class="trending-product-grid">
                    @foreach ($trendingProducts as $product)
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
                        <article class="market-product-card">
                            <a class="market-product-art" href="{{ auth()->check() ? route('produk.show', $product) : route('login') }}" aria-label="{{ auth()->check() ? 'Lihat' : 'Masuk untuk melihat' }} {{ $product->nama }}">
                                @if ($product->foto)
                                    <img src="{{ asset('storage/'.$product->foto) }}" alt="{{ $product->nama }}" loading="lazy">
                                @else
                                    <span class="market-product-emoji" aria-hidden="true">{{ $categoryIcon }}</span>
                                @endif
                                <span class="market-product-tag">Pilihan Reloop</span>
                            </a>
                            <div class="market-product-info">
                                <span class="market-product-category">{{ $product->kategori }}</span>
                                <a class="market-product-name" href="{{ auth()->check() ? route('produk.show', $product) : route('login') }}">{{ $product->nama }}</a>
                                <strong>Rp{{ number_format($product->harga, 0, ',', '.') }}</strong>
                                @include('produk.partials.seller-rating', ['seller' => $product->seller])
                                <div class="market-product-meta">
                                    <span>{{ $product->seller->sellerProfile?->nama_toko ?? 'Penjual Reloop' }}</span>
                                    <span>{{ $product->stok }} tersedia</span>
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </section>

        <section class="landing-room-promo">
            <div>
                <p class="landing-eyebrow">RUANGAN BARU, BUDGET TETAP AMAN</p>
                <h2>Wujudkan kamar impian<br>dengan harga hemat.</h2>
                <p>Mulai dari meja belajar, lampu, sampai dekorasi unik—cari barang yang cocok dengan gayamu tanpa menguras tabungan.</p>
                @guest
                    <a class="landing-button landing-button-primary" href="{{ route('register') }}">Daftar untuk melihat barang hemat <span aria-hidden="true">→</span></a>
                @else
                    <a class="landing-button landing-button-primary" href="{{ route('home', ['sort' => 'termurah']) }}">Jelajahi harga hemat <span aria-hidden="true">→</span></a>
                @endguest
            </div>
            <span aria-hidden="true">🪴</span>
        </section>

        <section class="landing-final-cta" aria-labelledby="landing-cta-title">
            <p class="landing-eyebrow">MULAI CERITA BARU</p>
            <h2 id="landing-cta-title">Jelajahi lebih jauh bersama Reloop.</h2>
            <p>Temukan barang incaranmu dan lanjutkan ceritamu bersama Reloop.</p>
            <div class="landing-hero-actions">
                @guest
                    <a class="landing-button landing-button-primary" href="{{ route('register') }}">Daftar gratis</a>
                    <a class="landing-button landing-button-light" href="{{ route('login') }}">Masuk ke akun</a>
                @else
                    <a class="landing-button landing-button-primary" href="{{ route('home') }}">Jelajahi marketplace</a>
                    <a class="landing-button landing-button-light" href="{{ route('profile') }}">Buka akun</a>
                @endguest
            </div>
        </section>
    </div>
@endsection
