@extends('layouts.admin')
@section('page-title', 'Transaksi')
@section('content')
<h4>Permintaan Penarikan Dana</h4>
<table class="table table-hover bg-white shadow-sm">
    <thead><tr><th>Penjual</th><th>Nominal</th><th>Tujuan</th><th>Status</th><th>Aksi</th></tr></thead>
    <tbody>
    @foreach ($withdrawals as $w)
        <tr>
            <td>{{ $w->user->name }}</td>
            <td class="fw-bold">Rp {{ number_format($w->nominal, 0, ',', '.') }}</td>
            <td>{{ $w->bank }} - {{ $w->no_rekening }} ({{ $w->atas_nama }})</td>
            <td><span class="badge bg-{{ $w->status === 'success' ? 'success' : ($w->status === 'rejected' ? 'danger' : 'warning') }}">{{ $w->status }}</span></td>
            <td>@if($w->status === 'pending')
                <form method="POST" action="{{ route('admin.withdrawals.approve', $w) }}" class="d-inline">@csrf
                    <button class="btn btn-sm btn-success">✅ Setujui</button></form>
                <form method="POST" action="{{ route('admin.withdrawals.reject', $w) }}" class="d-inline">@csrf
                    <button class="btn btn-sm btn-danger">❌ Tolak</button></form>
                @endif</td>
        </tr>
    @endforeach
    </tbody>
</table>
@endsection