@extends('layouts.reloop')
@section('title', 'Pembayaran — Reloop')
@section('content')
<section class="container py-4" style="max-width:680px">
    <div class="card border-0 shadow-sm rounded-4">
        <div class="card-body text-center p-4 p-md-5">
            <span class="badge rounded-pill text-bg-success mb-3">PEMBAYARAN MIDTRANS</span>
            <h1 class="h3 fw-bold">Selesaikan pembayaran</h1>
            <p class="text-secondary mb-1">Pesanan {{ $order->kode_order }}</p>
            <p class="display-6 fw-bold text-success my-3">Rp{{ number_format($order->total, 0, ',', '.') }}</p>

            @if ($order->status === \App\Models\Order::STATUS_UNPAID && $order->midtrans_redirect_url)
                <p class="text-secondary">Kamu akan memilih transfer bank, kartu, QRIS, atau e-wallet pada halaman pembayaran Midtrans.</p>
                <a
                    class="btn btn-success btn-lg w-100 rounded-3"
                    href="{{ $order->midtrans_redirect_url }}"
                    rel="noopener noreferrer"
                >
                    Lanjutkan ke Midtrans
                </a>
                <p class="small text-secondary mt-3 mb-0">Status pesanan akan diperbarui setelah Midtrans mengonfirmasi pembayaran.</p>
            @elseif ($order->status === \App\Models\Order::STATUS_PAID)
                <div class="alert alert-success">Pembayaran sudah dikonfirmasi. Penjual akan menyiapkan pesananmu.</div>
            @else
                <div class="alert alert-warning">Pesanan ini tidak lagi menunggu pembayaran.</div>
            @endif

            <div class="d-grid gap-2 mt-3">
                <a class="btn btn-outline-secondary" href="{{ route('pembeli.pesanan') }}">Lihat pesanan saya</a>
                @if ($order->status === \App\Models\Order::STATUS_UNPAID)
                    <form method="POST" action="{{ route('pembeli.batal', $order) }}">
                        @csrf
                        <button class="btn btn-link text-danger text-decoration-none" type="submit">Batalkan pesanan</button>
                    </form>
                @endif
            </div>
        </div>
    </div>
</section>
@endsection
