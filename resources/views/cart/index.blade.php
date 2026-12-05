@extends('layouts.marketplace')

@section('title', 'Keranjang belanja — Reloop')

@section('content')
    <div class="marketplace-screen cart-page">
        <header class="welcome-panel" aria-labelledby="cart-page-title">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">PILIHANMU DI RELOOP</p>
                <h1 id="cart-page-title">Keranjang belanja</h1>
                <p>Periksa barang pilihanmu sebelum lanjut ke checkout.</p>
            </div>
            <a class="location-pill" href="{{ route('home') }}">Lanjut belanja <span aria-hidden="true">→</span></a>
        </header>

        <div class="cart-page-layout">
            <section class="cart-page-list" aria-label="Barang di keranjang">
                <div class="cart-page-items" data-cart-items></div>
                <div class="cart-empty-message" data-cart-empty>
                    <span class="cart-empty-icon" aria-hidden="true">🛒</span>
                    <strong>Keranjangmu masih kosong.</strong>
                    <p>Yuk, temukan barang preloved yang cocok buatmu.</p>
                    <a href="{{ route('home') }}">Mulai belanja <span aria-hidden="true">→</span></a>
                </div>
            </section>

            <aside class="cart-page-summary" aria-labelledby="cart-summary-title">
                <h2 id="cart-summary-title">Ringkasan belanja</h2>
                <div class="cart-summary-details" data-cart-footer hidden>
                    <p><span>Total barang</span><strong data-cart-total-label>0 barang</strong></p>
                    <p><span>Subtotal</span><strong data-cart-subtotal>Rp0</strong></p>
                    <small>Ongkir dihitung saat checkout.</small>
                </div>
                <a class="cart-summary-browse" href="{{ route('home') }}">Tambah barang <span aria-hidden="true">+</span></a>
            </aside>
        </div>
    </div>
@endsection
