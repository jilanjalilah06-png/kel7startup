@extends('layouts.marketplace')

@section('title', 'Pesanan masuk — Reloop')

@section('content')
    <div class="marketplace-screen">
        <header class="welcome-panel">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">PUSAT PESANAN TOKO</p>
                <h1>Pesanan masuk</h1>
                <p>Kelola pesanan, siapkan barang, dan bantu pembeli melacak pengiriman.</p>
            </div>
            <a class="location-pill order-browse-link" href="{{ route('penjual.products.index') }}">Produk saya <span aria-hidden="true">→</span></a>
        </header>

        @if (session('success'))
            <p class="order-notice" role="status">{{ session('success') }}</p>
        @endif
        @if (session('error'))
            <p class="order-notice order-notice-error" role="alert">{{ session('error') }}</p>
        @endif

        @forelse ($orders as $order)
            <article class="order-card">
                <header class="order-card-heading">
                    <div>
                        <span class="order-meta-label">KODE PESANAN</span>
                        <strong>{{ $order->kode_order }}</strong>
                    </div>
                    <span class="order-status order-status--{{ $order->status }}">{{ $order->status_label }}</span>
                </header>

                <section class="seller-order-customer">
                    <span class="order-meta-label">PEMBELI</span>
                    <strong>{{ $order->buyer->name }}</strong>
                    <p>{{ $order->nama_penerima ?: $order->buyer->name }} · {{ $order->telepon_penerima }}</p>
                </section>

                <div class="order-items">
                    @foreach ($order->items as $item)
                        <div class="order-item-row">
                            <span>{{ $item->product->nama }} <small>× {{ $item->qty }}</small></span>
                            <strong>Rp{{ number_format($item->subtotal, 0, ',', '.') }}</strong>
                        </div>
                    @endforeach
                </div>

                <section class="order-shipping-card" aria-label="Alamat pengiriman">
                    <span class="order-meta-label">ALAMAT PENGIRIMAN</span>
                    <p>{{ $order->alamat_kirim }}</p>
                    @if ($order->latitude_kirim && $order->longitude_kirim)
                        <a href="https://www.google.com/maps?q={{ $order->latitude_kirim }},{{ $order->longitude_kirim }}" target="_blank" rel="noopener">Buka lokasi di Google Maps <span aria-hidden="true">↗</span></a>
                    @endif
                    <p>Kurir pilihan: <strong>{{ $order->kurir ?: 'Belum dipilih' }}</strong> {{ $order->layanan_kurir ? '· '.$order->layanan_kurir : '' }}</p>
                </section>

                @if ($order->status === 'paid')
                    <form method="POST" action="{{ route('penjual.pesanan.resi', $order) }}" class="seller-shipping-form">
                        @csrf
                        <label for="courier-{{ $order->id }}">Kurir</label>
                        <select id="courier-{{ $order->id }}" name="kurir" required>
                            <option value="JNE" @selected($order->kurir === 'JNE')>JNE</option>
                            <option value="J&T" @selected($order->kurir === 'J&T')>J&T Express</option>
                        </select>
                        <label for="tracking-{{ $order->id }}">Nomor resi</label>
                        <input id="tracking-{{ $order->id }}" name="no_resi" placeholder="Masukkan nomor resi" required maxlength="50">
                        <button class="order-primary-action" type="submit">Tandai dikirim <span aria-hidden="true">→</span></button>
                    </form>
                @elseif ($order->no_resi)
                    <section class="seller-tracking">
                        <span class="order-meta-label">NOMOR RESI</span>
                        <strong>{{ $order->no_resi }}</strong>
                        @if ($order->url_lacak)
                            <a href="{{ $order->url_lacak }}" target="_blank" rel="noopener">Buka situs pelacakan kurir <span aria-hidden="true">↗</span></a>
                        @endif
                    </section>
                @endif
            </article>
        @empty
            <section class="order-empty-state">
                <span aria-hidden="true">▣</span>
                <h2>Belum ada pesanan masuk</h2>
                <p>Pesanan yang sudah dibayar pembeli akan muncul di sini.</p>
            </section>
        @endforelse
    </div>
@endsection
