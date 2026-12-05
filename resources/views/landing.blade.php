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
            <div class="landing-trending-card">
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
                @if ($trendingProducts->isNotEmpty())
                    <div class="landing-trending-rail" role="region" aria-label="Produk trending dari berbagai kategori" tabindex="0">
                        @foreach ($trendingProducts as $product)
                            @php
                                $categoryIcon = match ($product->kategori) {
                                    'Furniture' => '🪑',
                                    'Fashion' => '🧥',
                                    'Elektronik' => '💡',
                                    'Rumah Tangga' => '🪴',
                                    'Perawatan' => '🧴',
                                    'Stationery' => '📓',
                                    default => '🪑',
                                };
                            @endphp
                            <article class="market-product-card landing-trending-item">
                                <div class="market-product-art">
                                    @if ($product->foto)
                                        <img src="{{ asset('storage/'.$product->foto) }}" alt="{{ $product->nama }}" loading="lazy" data-product-image>
                                        <span class="market-product-emoji market-product-image-fallback" data-product-image-fallback hidden aria-hidden="true">{{ $categoryIcon }}</span>
                                    @else
                                        <span class="market-product-emoji" aria-hidden="true">{{ $categoryIcon }}</span>
                                    @endif
                                    <span class="market-product-tag">Trending</span>
                                </div>
                                <div class="market-product-info">
                                    <span class="market-product-category">{{ $product->kategori }}</span>
                                    <span class="market-product-name">{{ $product->nama }}</span>
                                </div>
                            </article>
                        @endforeach
                    </div>
                @else
                    <div class="landing-trending-empty">
                        <span aria-hidden="true">♻</span>
                        <p>Produk aktif dari berbagai kategori akan muncul di sini.</p>
                    </div>
                @endif
            </div>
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

        @php
            $landingTeam = [
                ['name' => 'Jilan Jalilah', 'role' => 'Programmer', 'photo' => null],
                ['name' => 'Keysha Salsabila Aprilya', 'role' => 'Project Manager', 'photo' => null],
                ['name' => 'Difa Nisa Lutfiah', 'role' => 'Analis', 'photo' => null],
            ];
        @endphp
        <section class="landing-about" aria-labelledby="landing-about-title">
            <header class="landing-about-heading">
                <p class="landing-eyebrow">KENALI DI BALIK RELOOP</p>
                <h2 id="landing-about-title">Tentang Kami</h2>
                <p>Reloop hadir untuk memberi barang berkualitas kesempatan kedua, bersama tim yang merancang pengalaman belanja yang lebih bijak.</p>
            </header>

            <h3 class="landing-about-subtitle">Tim Pengembang</h3>
            <div class="landing-team-grid">
                @foreach ($landingTeam as $member)
                    <article class="landing-team-card">
                        @if ($member['photo'])
                            <img class="landing-team-photo" src="{{ asset($member['photo']) }}" alt="Foto {{ $member['name'] }}" loading="lazy">
                        @else
                            <div class="landing-team-photo-placeholder" role="img" aria-label="Tempat foto {{ $member['name'] }}">
                                <span aria-hidden="true">✦</span>
                                <small>Tempat foto anggota</small>
                            </div>
                        @endif
                        <div class="landing-team-info">
                            <h4>{{ $member['name'] }}</h4>
                            <p>{{ $member['role'] }}</p>
                        </div>
                    </article>
                @endforeach
            </div>

            <div class="landing-contact-card">
                <div>
                    <p class="landing-eyebrow">NARAHUBUNG</p>
                    <h3>Hubungi Tim Reloop</h3>
                    <p>Ada pertanyaan atau masukan? Kami siap membantu.</p>
                </div>
                <div class="landing-contact-links">
                    <a href="https://wa.me/6285659202445">
                        <span aria-hidden="true">☏</span> WhatsApp: +62 856 5920 2445
                    </a>
                    <a href="mailto:reloop2026@gmail.com">
                        <span aria-hidden="true">✉</span> reloop2026@gmail.com
                    </a>
                    <a class="landing-admin-login" href="{{ route('admin.login') }}">
                        Administrator <span aria-hidden="true">→</span>
                    </a>
                </div>
            </div>
        </section>

        <footer class="landing-version" aria-label="Versi aplikasi">
            <p class="landing-version-text">Versi aplikasi <span>1.0.0</span></p>
        </footer>
    </div>
@endsection
