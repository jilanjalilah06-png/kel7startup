@extends('layouts.admin')
@section('page-title', 'Konten & Kategori')
@section('content')
<h4>Laporan Barang Masuk & Keluar</h4>
<table class="table table-hover bg-white shadow-sm">
    <thead><tr><th>Waktu</th><th>Produk</th><th>Toko</th><th>Tipe</th><th>Qty</th><th>Referensi</th><th>Catatan</th></tr></thead>
    <tbody>
    @foreach ($movements as $m)
        <tr>
            <td>{{ $m->created_at->format('d/m/Y H:i') }}</td>
            <td>{{ $m->product->nama }}</td>
            <td>{{ $m->product->seller->sellerProfile?->nama_toko ?? '-' }}</td>
            <td><span class="badge bg-{{ $m->tipe === 'masuk' ? 'success' : 'danger' }}">{{ $m->tipe }}</span></td>
            <td>{{ $m->qty }}</td><td class="small">{{ $m->referensi }}</td><td class="small">{{ $m->catatan }}</td>
        </tr>
    @endforeach
    </tbody>
</table>
{{ $movements->links() }}
@endsection