@extends('layouts.marketplace')

@section('title', 'Pesanan saya — Reloop')

@section('content')
    <div class="marketplace-screen">
        <header class="welcome-panel">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">RIWAYAT TRANSAKSI</p>
                <h1>Pesanan saya</h1>
                <p>Lihat status pesanan dan informasi pengiriman barangmu.</p>
            </div>
            <a class="location-pill order-browse-link" href="{{ route('home') }}#product-list">Cari barang <span aria-hidden="true">→</span></a>
        </header>

        @if (session('success'))
            <p class="order-notice" role="status">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p class="order-notice order-notice-error" role="alert">{{ session('error') }}</p>
        @endif

        <nav class="buyer-order-filters" aria-label="Filter status pesanan">
            <a href="{{ route('pembeli.pesanan') }}" @if ($selectedStatus === null) aria-current="page" @endif>Semua</a>
            <a href="{{ route('pembeli.pesanan', ['status' => 'unpaid']) }}" @if ($selectedStatus === 'unpaid') aria-current="page" @endif>Belum Bayar</a>
            <a href="{{ route('pembeli.pesanan', ['status' => 'paid']) }}" @if ($selectedStatus === 'paid') aria-current="page" @endif>Dikemas</a>
            <a href="{{ route('pembeli.pesanan', ['status' => 'shipped']) }}" @if ($selectedStatus === 'shipped') aria-current="page" @endif>Dikirim</a>
            <a href="{{ route('pembeli.pesanan', ['status' => 'completed']) }}" @if ($selectedStatus === 'completed') aria-current="page" @endif>Beri Penilaian</a>
        </nav>

        @forelse ($orders as $order)
            <article class="order-card">
                <header class="order-card-heading">
                    <div>
                        <span class="order-meta-label">KODE PESANAN</span>
                        <strong>{{ $order->kode_order }}</strong>
                    </div>
                    <span class="order-status order-status--{{ $order->status }}">{{ $order->status_label }}</span>
                </header>

                <div class="order-items">
                    @foreach ($order->items as $item)
                        <div class="order-item-row">
                            <span>{{ $item->product->nama }} <small>× {{ $item->qty }}</small></span>
                            <strong>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</strong>
                        </div>
                    @endforeach
                </div>

                <section class="order-shipping-card" aria-label="Informasi pengiriman">
                    <div><span>Ongkos kirim</span><strong>Rp{{ number_format($order->ongkir, 0, ',', '.') }}</strong></div>
                    <div class="order-total-row"><span>Total</span><strong>Rp{{ number_format($order->total, 0, ',', '.') }}</strong></div>
                    @if ($order->kurir)
                        <p>Kurir: <strong>{{ $order->kurir }}</strong> {{ $order->layanan_kurir ? '· '.$order->layanan_kurir : '' }}</p>
                    @endif
                    @if ($order->no_resi)
                        <p>Nomor resi: <strong>{{ $order->no_resi }}</strong></p>
                        @if ($order->url_lacak)
                            <a href="{{ $order->url_lacak }}" target="_blank" rel="noopener">Lacak pengiriman <span aria-hidden="true">↗</span></a>
                        @endif
                    @endif
                </section>

                <footer class="order-card-actions">
                    @if ($order->status === 'unpaid')
                        <a class="order-primary-action" href="{{ route('pembeli.bayar', $order) }}">Bayar sekarang <span aria-hidden="true">→</span></a>
                        <form method="POST" action="{{ route('pembeli.batal', $order) }}">
                            @csrf
                            <button class="order-secondary-action" type="submit">Batalkan pesanan</button>
                        </form>
                    @elseif ($order->status === 'shipped')
                        <form method="POST" action="{{ route('pembeli.diterima', $order) }}">
                            @csrf
                            <button class="order-primary-action" type="submit">Konfirmasi barang diterima</button>
                        </form>
                    @elseif ($order->status === 'completed')
                        <p class="order-complete-note"><span aria-hidden="true">✓</span> Transaksi selesai. Terima kasih sudah menggunakan Reloop!</p>
                        @if ($order->sellerRating)
                            <div class="order-saved-rating">
                                <strong>Rating toko: {{ $order->sellerRating->rating }}/5 ★</strong>
                                @if ($order->sellerRating->review)
                                    <p>{{ $order->sellerRating->review }}</p>
                                @endif
                            </div>
                        @else
                            <form class="order-rating-form" method="POST" action="{{ route('pembeli.seller-ratings.store', $order) }}">
                                @csrf
                                <fieldset>
                                    <legend>Berikan rating toko</legend>
                                    <div class="order-rating-options">
                                        @for ($ratingValue = 1; $ratingValue <= 5; $ratingValue++)
                                            <label for="seller-rating-{{ $order->id }}-{{ $ratingValue }}">
                                                <input id="seller-rating-{{ $order->id }}-{{ $ratingValue }}" type="radio" name="rating" value="{{ $ratingValue }}" required>
                                                {{ $ratingValue }} ★
                                            </label>
                                        @endfor
                                    </div>
                                    @error('rating')
                                        <span class="product-field-error">{{ $message }}</span>
                                    @enderror
                                </fieldset>
                                <label for="seller-review-{{ $order->id }}">Ulasan (opsional)</label>
                                <textarea id="seller-review-{{ $order->id }}" name="review" rows="3" maxlength="1000" placeholder="Ceritakan pengalamanmu dengan toko ini"></textarea>
                                @error('review')
                                    <span class="product-field-error">{{ $message }}</span>
                                @enderror
                                <button class="order-primary-action" type="submit">Kirim rating toko</button>
                            </form>
                        @endif
                    @endif
                </footer>
            </article>
        @empty
            <section class="order-empty-state">
                <span aria-hidden="true">▣</span>
                <h2>Belum ada pesanan</h2>
                <p>Barang yang kamu beli akan muncul di sini.</p>
                <a class="order-primary-action" href="{{ route('home') }}#product-list">Cari barang preloved</a>
            </section>
        @endforelse
    </div>
@endsection
