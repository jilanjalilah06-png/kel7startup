@extends('layouts.admin')

@section('title', 'Persetujuan produk — Admin Reloop')
@section('page-title', 'Moderasi produk')

@section('content')
    <div class="marketplace-screen">
        <a class="chat-back-link" href="{{ route('admin.dashboard') }}">← Dashboard admin</a>
        <header class="welcome-panel">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">MODERASI KATALOG</p>
                <h1>Persetujuan produk</h1>
                <p>Produk baru hanya akan muncul di marketplace setelah disetujui admin.</p>
            </div>
        </header>

        @if (session('success'))
            <p class="order-notice" role="status">{{ session('success') }}</p>
        @endif

        @forelse ($products as $product)
            <article class="admin-review-card">
                <div class="admin-product-review">
                    <div class="admin-product-review-image">
                        @if ($product->foto)
                            <img src="{{ asset('storage/'.$product->foto) }}" alt="">
                        @else
                            <span aria-hidden="true">♻</span>
                        @endif
                    </div>
                    <div class="admin-product-review-copy">
                        <span class="order-meta-label">DIAJUKAN {{ $product->created_at->format('d M Y') }}</span>
                        <h2>{{ $product->nama }}</h2>
                        <p>{{ $product->seller->sellerProfile?->nama_toko ?? $product->seller->name }}</p>
                        <strong>Rp{{ number_format($product->harga, 0, ',', '.') }}</strong>
                        <small>Berat {{ number_format($product->berat) }} g · Stok {{ $product->stok }} · {{ $product->kategori }}</small>
                        <p>{{ $product->deskripsi }}</p>
                    </div>
                </div>
                <form class="admin-review-form" method="POST" action="{{ route('admin.product-approvals.review', $product) }}">
                    @csrf
                    <label for="approval-note-{{ $product->id }}">Catatan (wajib jika ditolak)</label>
                    <textarea id="approval-note-{{ $product->id }}" name="approval_note" rows="2" maxlength="1000" placeholder="Tulis catatan untuk seller"></textarea>
                    @error('approval_note')<small class="seller-form-error">{{ $message }}</small>@enderror
                    <div>
                        <button class="order-secondary-action" type="submit" name="decision" value="rejected">Tolak produk</button>
                        <button class="order-primary-action" type="submit" name="decision" value="approved">Setujui & tayangkan</button>
                    </div>
                </form>
            </article>
        @empty
            <section class="order-empty-state"><span aria-hidden="true">✓</span><h2>Tidak ada produk untuk ditinjau</h2><p>Produk yang diajukan seller akan muncul di sini.</p></section>
        @endforelse
        {{ $products->links() }}
    </div>
@endsection
