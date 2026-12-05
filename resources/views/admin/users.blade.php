@extends('layouts.admin')

@section('title', 'Kelola pengguna — Admin Reloop')
@section('page-title', 'Pengguna')

@section('content')
    <div class="admin-user-management">
        <header class="admin-user-toolbar">
            <h1>Manajemen pengguna</h1>
            <form method="GET" action="{{ route('admin.users') }}" class="admin-user-search">
                @if (request('filter'))
                    <input type="hidden" name="filter" value="{{ request('filter') }}">
                @endif
                <span aria-hidden="true">⌕</span>
                <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari nama / email...">
            </form>
            <nav class="admin-user-tabs" aria-label="Filter pengguna">
                <a href="{{ route('admin.users', array_filter(['q' => request('q')])) }}" class="{{ ! request('filter') ? 'is-active' : '' }}">Semua {{ $counts['all'] }}</a>
                <a href="{{ route('admin.users', array_filter(['q' => request('q'), 'filter' => 'warning'])) }}" class="{{ request('filter') === 'warning' ? 'is-active' : '' }}">Warning {{ $counts['warning'] }}</a>
                <a href="{{ route('admin.users', array_filter(['q' => request('q'), 'filter' => 'blocked'])) }}" class="{{ request('filter') === 'blocked' ? 'is-active' : '' }}">Suspended {{ $counts['blocked'] }}</a>
                <a href="{{ route('admin.users', array_filter(['q' => request('q'), 'filter' => 'verified'])) }}" class="{{ request('filter') === 'verified' ? 'is-active' : '' }}">Terverifikasi {{ $counts['verified'] }}</a>
            </nav>
        </header>

        @if (session('success'))
            <p class="admin-user-notice" role="status">{{ session('success') }}</p>
        @endif

        <div class="admin-user-layout">
            <section class="admin-user-list" aria-label="Daftar pengguna">
                @forelse ($users as $user)
                    @php
                        $initial = mb_strtoupper(mb_substr($user->name, 0, 1));
                        $averageRating = $user->sellerRatings->avg('rating');
                        $isBlocked = $user->status === 'blocked';
                        $selected = $selectedUser && $selectedUser->id === $user->id;
                    @endphp
                    <a class="admin-user-row {{ $selected ? 'is-selected' : '' }}" href="{{ route('admin.users', array_filter(['q' => request('q'), 'filter' => request('filter'), 'selected' => $user->id])) }}">
                        <span class="admin-user-avatar {{ $loop->even ? 'admin-user-avatar--coral' : '' }}">{{ $initial }}</span>
                        <span class="admin-user-row-copy">
                            <strong>{{ $user->name }}</strong>
                            <small>{{ $user->sellerProfile?->kota ?? ucfirst($user->role) }} · Bergabung {{ $user->created_at->locale('id')->translatedFormat('M Y') }}</small>
                        </span>
                        @if ($averageRating)
                            <span class="admin-user-rating">★ {{ number_format($averageRating, 1) }}</span>
                        @endif
                        <span class="admin-user-status {{ $isBlocked ? 'is-blocked' : '' }}">{{ $isBlocked ? 'Diblokir' : 'Aktif' }}</span>
                    </a>
                @empty
                    <p class="admin-user-empty">Pengguna tidak ditemukan.</p>
                @endforelse
            </section>

            @if ($selectedUser)
                @php
                    $initial = mb_strtoupper(mb_substr($selectedUser->name, 0, 1));
                    $averageRating = $selectedUser->sellerRatings->avg('rating');
                    $isVerified = (bool) $selectedUser->sellerProfile?->is_verified;
                    $isBlocked = $selectedUser->status === 'blocked';
                @endphp
                <aside class="admin-user-detail" aria-label="Detail pengguna">
                    <header class="admin-user-detail-header">
                        <span class="admin-user-avatar admin-user-avatar--large {{ $selectedUser->id % 2 ? 'admin-user-avatar--blue' : 'admin-user-avatar--coral' }}">{{ $initial }}</span>
                        <span>
                            <strong>{{ $selectedUser->name }}</strong>
                            <small>{{ $selectedUser->email }} · Bergabung {{ $selectedUser->created_at->locale('id')->translatedFormat('M Y') }}</small>
                        </span>
                        <span class="admin-user-status {{ $isBlocked ? 'is-blocked' : '' }}">{{ $isBlocked ? 'Diblokir' : 'Aktif' }}</span>
                    </header>

                    <section>
                        <h2>Ringkasan akun</h2>
                        <div class="admin-user-stats">
                            <span>{{ $selectedUser->products_count ?? 0 }} listing aktif</span>
                            <span>{{ $selectedUser->orders_count ?? 0 }} transaksi</span>
                            <span>{{ $reportCount }} laporan terkait</span>
                        </div>

                        <div class="admin-user-stats">
                            <span>Saldo tersedia: Rp{{ number_format($selectedUser->wallet?->saldo_available ?? 0, 0, ',', '.') }}</span>
                            <span>Saldo tertahan: Rp{{ number_format($selectedUser->wallet?->saldo_pending ?? 0, 0, ',', '.') }}</span>
                        </div>
                    </section>

                    <section>
                        <h2>Catatan admin</h2>
                        <form method="POST" action="{{ route('admin.users.note', $selectedUser) }}">
                            @csrf
                            <textarea name="note" rows="4" placeholder="Catatan internal...">{{ old('note', $adminNote) }}</textarea>
                            <button class="admin-user-save" type="submit">Simpan catatan</button>
                        </form>
                    </section>

                    <section>
                        <h2>Aksi</h2>
                        <div class="admin-user-actions">
                            <form method="POST" action="{{ route('admin.users.status', $selectedUser) }}">
                                @csrf
                                <button class="{{ $isBlocked ? 'admin-user-unblock' : 'admin-user-warning' }}" type="submit">
                                    {{ $isBlocked ? 'Aktifkan pengguna' : 'Blokir pengguna' }}
                                </button>
                            </form>
                            <button class="admin-user-verified" type="button" {{ $isVerified ? '' : 'disabled' }}>✓ {{ $isVerified ? 'Sudah terverifikasi' : 'Belum terverifikasi' }}</button>
                        </div>
                    </section>
                </aside>
            @endif
        </div>

        @if ($users->hasPages())
            <div class="admin-user-pagination">{{ $users->withQueryString()->links() }}</div>
        @endif
    </div>
@endsection