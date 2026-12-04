@extends('layouts.marketplace')

@section('title', 'Produk saya — Reloop')

@section('content')
    <div class="marketplace-screen seller-product-page">
        <a class="chat-back-link" href="{{ route('penjual.dashboard') }}">← Beranda seller</a>
        @if (session('success') || session('error'))
            <p class="order-notice {{ session('error') ? 'order-notice-error' : '' }}" role="{{ session('error') ? 'alert' : 'status' }}">{{ session('error') ?? session('success') }}</p>
        @endif
        <header class="welcome-panel">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">KATALOG TOKO</p>
                <h1>Produk saya</h1>
                <p>Produk baru dan perubahan perlu mendapat persetujuan admin sebelum tayang.</p>
            </div>
            @if (auth()->user()->sellerProfile?->isReadyToSell())
                <a class="seller-submit-button" href="{{ route('penjual.products.create') }}">+ Tambah produk</a>
            @else
                <a class="seller-submit-button" href="{{ route('penjual.profile.edit') }}">Lengkapi profil toko <span aria-hidden="true">→</span></a>
            @endif
        </header>

        @forelse ($products as $product)
            <article class="seller-product-card">
                <div class="seller-product-image">
                    @if ($product->foto)
                        <img src="{{ asset('storage/'.$product->foto) }}" alt="{{ $product->nama }}">
                    @else
                        <span aria-hidden="true">♻</span>
                    @endif
                </div>
                <div class="seller-product-details">
                    <div class="seller-product-card-title">
                        <h2>{{ $product->nama }}</h2>
                        <span class="seller-workflow-status seller-workflow-status--{{ $product->approval_status }}">
                            {{ match ($product->approval_status) { 'approved' => 'Disetujui', 'rejected' => 'Perlu diperbaiki', default => 'Menunggu admin' } }}
                        </span>
                    </div>
                    @if ($product->approval_note)
                        <p class="seller-product-review-note">Catatan admin: {{ $product->approval_note }}</p>
                    @endif
                    <div class="seller-product-data">
                        <strong>Rp{{ number_format($product->harga, 0, ',', '.') }}</strong>
                        <span>Stok {{ $product->stok }}</span>
                        <span>{{ number_format($product->berat) }} g</span>
                        @if ($product->kategori)<span>{{ $product->kategori }}</span>@endif
                        @unless ($product->is_active)<span class="seller-product-archived">Diarsipkan</span>@endunless
                    </div>
                    <div class="seller-product-card-actions">
                        <form method="POST" action="{{ route('penjual.products.stok', $product) }}" class="seller-restock-form">
                            @csrf
                            <label class="sr-only" for="restock-{{ $product->id }}">Tambah jumlah stok {{ $product->nama }}</label>
                            <input id="restock-{{ $product->id }}" type="number" name="qty" min="1" value="10" required>
                            <button type="submit">Tambah stok</button>
                        </form>
                        <a class="order-secondary-action" href="{{ route('penjual.products.edit', $product) }}">Edit & ajukan ulang</a>
                        @if ($product->is_active)
                            <form method="POST" action="{{ route('penjual.products.destroy', $product) }}">
                                @csrf
                                @method('DELETE')
                                <button class="seller-archive-button" type="submit">Arsipkan</button>
                            </form>
                        @endif
                    </div>
                </div>
            </article>
        @empty
            <section class="order-empty-state">
                <span aria-hidden="true">♻</span>
                <h2>Belum ada produk</h2>
                <p>Mulai dengan menambahkan barang preloved ke katalog tokomu.</p>
                @if (auth()->user()->sellerProfile?->isReadyToSell())
                    <a class="order-primary-action" href="{{ route('penjual.products.create') }}">Tambah produk</a>
                @else
                    <a class="order-primary-action" href="{{ route('penjual.profile.edit') }}">Lengkapi profil toko</a>
                @endif
            </section>
        @endforelse
    </div>
@endsection
