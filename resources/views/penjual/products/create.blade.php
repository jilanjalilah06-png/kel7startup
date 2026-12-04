{{-- create.blade.php --}}
@extends('layouts.marketplace')
@section('content')
<div class="marketplace-screen">
    <a class="chat-back-link" href="{{ route('penjual.dashboard') }}">← Beranda seller</a>
    <header class="welcome-panel"><div class="welcome-copy"><p class="welcome-eyebrow">KATALOG TOKO</p><h1>Tambah produk</h1><p>Produk baru akan diperiksa admin sebelum tampil di marketplace.</p></div></header>
    <section class="seller-onboarding-card seller-product-form-card">@include('penjual.products.form')</section>
</div>
@endsection