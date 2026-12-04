@extends('layouts.reloop')
@section('content')
<div class="row justify-content-center"><div class="col-md-6">
    <div class="card text-center p-4 shadow-sm">
        <h4>Pembayaran</h4>
        <p class="text-muted">Order {{ $order->kode_order }}</p>
        <h2 class="text-danger">Rp {{ number_format($order->total, 0, ',', '.') }}</h2>
        <p class="small text-muted">Di versi nyata, di sini tampil QRIS / VA / e-wallet<br>dari Midtrans atau Xendit.</p>
        <form method="POST" action="{{ route('pembeli.bayar.proses', $order) }}">
            @csrf <button class="btn btn-success btn-lg w-100">✅ Simulasikan Pembayaran Berhasil</button>
        </form>
        <form method="POST" action="{{ route('pembeli.batal', $order) }}" class="mt-2">
            @csrf <button class="btn btn-outline-danger w-100">Batalkan Pesanan</button>
        </form>
    </div>
</div></div>
@endsection