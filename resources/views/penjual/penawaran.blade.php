@extends('layouts.reloop')
@section('title', 'Penawaran Pembeli — Reloop')
@section('content')
<div class="container py-4" style="max-width:1100px">
    <div class="mb-4"><span class="badge rounded-pill text-bg-success mb-2">TOKO RELOOP</span><h1 class="fw-bold mb-1">Penawaran dari pembeli</h1><p class="text-secondary mb-0">Pertimbangkan harga yang diajukan sebelum menerima atau menolak.</p></div>
    @forelse($offers as $offer)
        <div class="card border-0 shadow-sm rounded-4 mb-3"><div class="card-body p-3 p-md-4"><div class="row g-3 align-items-center"><div class="col-auto"><img src="{{ $offer->product?->foto ? asset('storage/'.$offer->product->foto) : 'https://placehold.co/100x100/f1f5e9/48634a?text=Item' }}" alt="" class="rounded-3" style="width:86px;height:86px;object-fit:cover"></div><div class="col"><h5 class="fw-bold mb-1">{{ $offer->product?->nama ?? 'Produk dihapus' }}</h5><div class="small text-secondary">Dari {{ $offer->buyer?->name ?? 'Pembeli' }} · Qty {{ $offer->qty }}</div><div class="mt-2">Harga toko: <span class="text-secondary">Rp{{ number_format($offer->product?->harga ?? 0,0,',','.') }}</span></div><div class="fs-5 fw-bold text-success">Tawaran: Rp{{ number_format($offer->harga_tawar,0,',','.') }}</div>@if($offer->pesan)<div class="small text-secondary mt-1">“{{ $offer->pesan }}”</div>@endif</div><div class="col-md-auto text-md-end"><span class="badge rounded-pill {{ $offer->status==='diterima'?'text-bg-success':($offer->status==='ditolak'?'text-bg-danger':($offer->status==='menunggu'?'text-bg-warning':'text-bg-secondary')) }}">{{ ucfirst($offer->status) }}</span>@if($offer->status==='menunggu')<div class="d-flex gap-2 mt-2"><form method="POST" action="{{ route('penjual.penawaran.respon',$offer) }}">@csrf<input type="hidden" name="keputusan" value="diterima"><button class="btn btn-sm btn-success">Terima</button></form><form method="POST" action="{{ route('penjual.penawaran.respon',$offer) }}">@csrf<input type="hidden" name="keputusan" value="ditolak"><button class="btn btn-sm btn-outline-danger">Tolak</button></form></div>@endif</div></div></div></div>
    @empty
        <div class="text-center bg-white border rounded-4 p-5"><div class="fs-1">💬</div><h5 class="fw-bold mt-2">Belum ada penawaran masuk</h5><p class="text-secondary">Kalau pembeli menawar barangmu, tawarannya akan muncul di sini.</p><a href="{{ route('penjual.products.index') }}" class="btn btn-success rounded-pill">Kelola produk</a></div>
    @endforelse
    <div class="mt-3">{{ $offers->links() }}</div>
</div>
@endsection
