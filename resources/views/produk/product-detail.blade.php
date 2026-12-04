@extends('layouts.marketplace')

@section('title', $product->nama.' — Reloop')

@section('content')
    @php
        $sellerName = $product->seller->sellerProfile?->nama_toko ?? $product->seller->name;
        $categoryIcon = match ($product->kategori) {
            'Elektronik' => '🌀',
            'Fashion' => '🧥',
            'Rumah Tangga' => '🫙',
            'Perawatan' => '🧼',
            'Stationery' => '📓',
            default => '🪑',
        };
    @endphp

    <div class="product-detail-page" id="top">
        <a href="{{ route('home') }}" class="product-back-link">← Kembali ke koleksi</a>
        <div class="product-detail-layout">
            <section class="product-detail-gallery" aria-label="Foto produk">
                <div class="product-detail-art {{ $product->foto ? 'has-product-photo' : '' }}" data-product-id="{{ $product->id }}">
                    @auth
                        @if (in_array(auth()->user()->role, ['pembeli', 'penjual'], true))
                            <a class="product-detail-mobile-back" href="{{ route('home') }}" aria-label="Kembali ke halaman marketplace">←</a>
                        @endif
                    @endauth
                    @if ($product->foto)
                        <img src="{{ asset('storage/'.$product->foto) }}" alt="{{ $product->nama }}">
                    @else
                        <span class="product-detail-emoji" aria-hidden="true">{{ $categoryIcon }}</span>
                    @endif
                    <span class="product-detail-tag">{{ $product->stok > 0 ? 'Layak pakai' : 'Stok habis' }}</span>
                    <div class="product-detail-image-actions">
                        <button type="button" class="product-image-action" aria-label="Simpan produk" aria-pressed="false" data-favorite>♡</button>
                        <button type="button" class="product-image-action" aria-label="Bagikan produk" data-share-product>↗</button>
                    </div>
                    <div class="product-detail-pagination" aria-hidden="true">
                        <span class="is-active"></span>
                        <span></span>
                    </div>
                </div>
                <p class="product-detail-sustainability"><span aria-hidden="true">♻</span> Barang preloved, cerita baru. Belanja lebih bijak bersama Reloop.</p>
            </section>

            <section
                class="product-detail-content"
                aria-labelledby="product-title"
                data-product-id="{{ $product->id }}"
                data-cart-product
                data-product-name="{{ $product->nama }}"
                data-product-price="{{ $product->harga }}"
                data-product-stock="{{ $product->stok }}"
                data-product-url="{{ route('produk.show', $product) }}"
                data-product-checkout-url="{{ route('pembeli.checkout', $product) }}"
                data-product-image="{{ $product->foto ? asset('storage/'.$product->foto) : '' }}"
            >
                <div class="product-detail-labels">
                    <span>{{ $product->kategori ?: 'Preloved' }}</span>
                    @if ($product->seller->sellerProfile?->is_verified)
                        <span class="seller-verified">✓ Toko terverifikasi</span>
                    @endif
                </div>
                <h1 id="product-title">{{ $product->nama }}</h1>
                <div class="product-price-row">
                    <strong>Rp{{ number_format($product->harga, 0, ',', '.') }}</strong>
                    @if ($product->stok > 0)
                        <span class="product-negotiable">Bisa nego</span>
                    @endif
                </div>
                <p class="product-fast-info">⌖ {{ $product->seller->sellerProfile?->kota ?? 'Indonesia' }} <span>·</span> {{ $product->stok }} tersedia <span>·</span> {{ number_format($product->berat) }} gram</p>
                <div class="product-detail-facts" aria-label="Detail cepat produk">
                    <span class="product-detail-stock">▣ Sisa {{ $product->stok }} item</span>
                    <span>⌖ {{ $product->seller->sellerProfile?->kota ?? 'Indonesia' }}</span>
                    <span>+1,2 km</span>
                    <span>▱ Ambil sendiri</span>
                    <span>▣ COD</span>
                </div>

                @auth
                    @if (in_array(auth()->user()->role, ['pembeli', 'penjual'], true)
                        && $product->seller_id !== auth()->id()
                        && $product->stok > 0
                        && auth()->user()->hasVerifiedEmail())
                        <button class="product-detail-negotiate" type="button" data-toggle-offer aria-expanded="false">
                            <span aria-hidden="true">☍</span> Tawar harga lewat chat
                        </button>
                    @endif
                @endauth

                <div class="product-seller-card">
                    <span class="product-seller-avatar" aria-hidden="true">{{ mb_substr($sellerName, 0, 1) }}</span>
                    <span class="product-seller-copy">
                        <strong>{{ $sellerName }}</strong>
                        <small>{{ $product->seller->sellerProfile?->kota ?? 'Penjual Reloop' }}</small>
                        @include('produk.partials.seller-rating', ['seller' => $product->seller])
                    </span>
                    <span class="product-seller-action">Kunjungi toko <span aria-hidden="true">→</span></span>
                </div>

                <section class="product-description-card" id="seller-info">
                    <h2>Cerita penjual</h2>
                    <p>{{ $product->deskripsi ?: 'Penjual belum menambahkan deskripsi untuk barang ini.' }}</p>
                    @if ($product->seller->sellerProfile?->is_verified)
                        <span class="seller-story-verified">✓ Toko ini sudah diverifikasi Reloop</span>
                    @endif
                </section>

                @auth
                    @if (in_array(auth()->user()->role, ['pembeli', 'penjual'], true) && $product->seller_id !== auth()->id())
                        <div class="product-detail-actions">
                            <button class="product-action-favorite" type="button" aria-label="Simpan produk" aria-pressed="false" data-favorite>♡</button>
                            <form action="{{ route('chats.start', $product, absolute: false) }}" method="POST">
                                @csrf
                                <button class="product-action-chat" type="submit"><span aria-hidden="true">✉</span> Chat</button>
                            </form>
                            @if ($product->stok > 0)
                                <button class="product-action-cart" type="button" data-add-to-cart>+ Keranjang</button>
                                @if (auth()->user()->hasVerifiedEmail())
                                    <button class="product-action-offer" type="button" data-toggle-offer aria-expanded="false">Tawar harga</button>
                                @endif
                                <form action="{{ route('pembeli.checkout', $product) }}" method="GET" class="product-action-buy-form">
                                    <label class="sr-only" for="product-qty">Jumlah barang</label>
                                    <input type="hidden" name="qty" value="1">
                                    <button class="product-action-buy" type="submit">Beli sekarang</button>
                                </form>
                            @else
                                <p class="product-sold-out">Stok barang sedang habis.</p>
                            @endif
                        </div>
                        @if ($product->stok > 0 && auth()->user()->hasVerifiedEmail())
                            <button class="product-mobile-offer" type="button" data-toggle-offer aria-expanded="false">Tawar harga</button>
                        @endif
                        <p class="cart-action-message" data-cart-action-message role="status" hidden></p>

                        @if ($product->stok > 0 && auth()->user()->hasVerifiedEmail())
                            <section class="product-offer-panel" data-offer-panel hidden>
                                <h2>Kirim tawaran harga</h2>
                                <p>Penjual akan memberi tahu jika tawaranmu diterima.</p>
                                <form method="POST" action="{{ route('pembeli.penawaran.store', $product) }}" class="product-offer-form">
                                    @csrf
                                    <label for="offer-price">Harga tawaran (Rp)</label>
                                    <input id="offer-price" type="number" name="harga_tawar" min="1000" max="{{ max(999, (int) $product->harga - 1) }}" step="500" value="{{ old('harga_tawar', max(1000, (int) ($product->harga * .9))) }}" required>
                                    @error('harga_tawar')
                                        <span class="product-field-error">{{ $message }}</span>
                                    @enderror
                                    <label for="offer-qty">Jumlah</label>
                                    <input id="offer-qty" type="number" name="qty" min="1" max="{{ $product->stok }}" value="{{ old('qty', 1) }}" required>
                                    @error('qty')
                                        <span class="product-field-error">{{ $message }}</span>
                                    @enderror
                                    <label for="offer-message">Pesan untuk penjual (opsional)</label>
                                    <textarea id="offer-message" name="pesan" rows="2" maxlength="500" placeholder="Contoh: saya bisa checkout hari ini...">{{ old('pesan') }}</textarea>
                                    @error('pesan')
                                        <span class="product-field-error">{{ $message }}</span>
                                    @enderror
                                    <button type="submit" class="product-action-buy">Kirim penawaran</button>
                                </form>
                            </section>
                        @elseif ($product->stok > 0)
                            <p class="product-owner-note">Untuk membeli atau menawar, lengkapi verifikasi email di <a href="{{ route('profile') }}#account-completion">profil akunmu</a>.</p>
                        @endif
                    @elseif ($product->seller_id === auth()->id())
                        <a class="product-owner-note" href="{{ route('penjual.products.edit', $product) }}">Ini produk tokomu. Kelola produk <span aria-hidden="true">→</span></a>
                    @elseif (auth()->user()->role !== 'pembeli')
                        <p class="product-owner-note">Akun admin tidak dapat membeli atau menawar barang.</p>
                    @endif
                @else
                    <a href="{{ route('login') }}" class="product-action-buy product-login-cta">Masuk untuk membeli atau menawar</a>
                @endauth
            </section>
        </div>
    </div>
@endsection
