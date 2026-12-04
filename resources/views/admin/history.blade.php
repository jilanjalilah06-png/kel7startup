@extends('layouts.admin')

@section('title', 'Log dan riwayat admin — Reloop')
@section('page-title', 'Laporan & Sengketa')

@section('content')
    <div class="marketplace-screen">
        <a class="chat-back-link" href="{{ route('admin.dashboard') }}">← Dashboard admin</a>
        <header class="welcome-panel">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">AUDIT MARKETPLACE</p>
                <h1>Log / riwayat admin</h1>
                <p>Catatan aktivitas pengguna, moderasi, status pengguna, dan penarikan saldo.</p>
            </div>
        </header>

        <form class="seller-dashboard-panel admin-review-form" method="GET" action="{{ route('admin.history') }}">
            <label for="activity-search">Cari aktivitas</label>
            <input id="activity-search" type="search" name="q" value="{{ request('q') }}" placeholder="Nama pengguna, produk, atau tindakan">
            <label for="activity-action">Jenis aktivitas</label>
            <select id="activity-action" name="action">
                <option value="">Semua aktivitas</option>
                @foreach ([
                    'user_registered' => 'Registrasi pengguna',
                    'user_login' => 'Login pengguna',
                    'user_logout' => 'Logout pengguna',
                    'seller_application_submitted' => 'Pengajuan seller',
                    'seller_verification_submitted' => 'Verifikasi identitas',
                    'product_submitted' => 'Pengajuan produk',
                    'product_resubmitted' => 'Produk diperbarui',
                    'product_approved' => 'Produk disetujui',
                    'product_rejected' => 'Produk ditolak',
                    'seller_verification_approved' => 'Seller disetujui',
                    'seller_verification_rejected' => 'Seller ditolak',
                    'user_blocked' => 'Pengguna diblokir',
                    'user_unblocked' => 'Pengguna dibuka blokirnya',
                ] as $actionValue => $actionLabel)
                    <option value="{{ $actionValue }}" @selected(request('action') === $actionValue)>
                        {{ $actionLabel }}
                    </option>
                @endforeach
            </select>
            <div>
                <a class="order-secondary-action" href="{{ route('admin.history') }}">Reset</a>
                <button class="order-primary-action" type="submit">Terapkan filter</button>
            </div>
        </form>

        <section class="seller-dashboard-panel">
            @forelse ($activities as $activity)
                <article class="seller-transaction-row">
                    <span>
                        <strong>{{ $activity->description }}</strong>
                        <small>{{ $activity->admin?->name ?? 'Admin dihapus' }} · {{ ucfirst(str_replace('_', ' ', $activity->action)) }}</small>
                    </span>
                    <time datetime="{{ $activity->created_at->toIso8601String() }}">{{ $activity->created_at->format('d M Y H:i') }}</time>
                </article>
            @empty
                <p class="seller-dashboard-empty">Belum ada tindakan admin yang tercatat.</p>
            @endforelse
        </section>

        {{ $activities->links() }}
    </div>
@endsection
