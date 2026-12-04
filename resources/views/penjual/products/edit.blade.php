{{-- edit.blade.php --}}
@extends('layouts.marketplace')
@section('content')
<div class="marketplace-screen">
    <a class="chat-back-link" href="{{ route('penjual.products.index') }}">← Produk saya</a>
    <header class="welcome-panel"><div class="welcome-copy"><p class="welcome-eyebrow">KATALOG TOKO</p><h1>Edit produk</h1><p>Perubahan pada produk perlu ditinjau ulang oleh admin sebelum ditayangkan.</p></div></header>
    <section class="seller-onboarding-card seller-product-form-card">@include('penjual.products.form')</section>
</div>
@endsection