@extends('layouts.admin')

@section('title', 'Dashboard Admin — Reloop')
@section('page-title', 'Dashboard')

@section('content')
    <section class="admin-dashboard-metrics" aria-label="Ringkasan marketplace">
        <article>
            <span>GMV HARI INI</span>
            <strong>Rp{{ number_format((float) $stats['gmv_today'], 0, ',', '.') }}</strong>
            <small>{{ $stats['transaction_today'] }} transaksi hari ini</small>
        </article>
        <article>
            <span>TRANSAKSI</span>
            <strong>{{ $stats['transaction_today'] }}</strong>
            <small>{{ number_format($stats['total_order']) }} total transaksi</small>
        </article>
        <article>
            <span>USER BARU</span>
            <strong>{{ $stats['new_user_today'] }}</strong>
            <small>{{ number_format($stats['total_user']) }} akun terdaftar</small>
        </article>
        <article>
            <span>LISTING AKTIF</span>
            <strong>{{ $stats['active_listing'] }}</strong>
            <small>{{ $stats['low_stock_listing'] }} stok ≤ 2 per listing</small>
        </article>
    </section>

    <section class="admin-dashboard-action-grid" aria-label="Aksi moderasi">
        <article class="admin-review-banner admin-review-banner--navy">
            <div>
                <span>MENUNGGU MODERASI</span>
                <h2>Persetujuan produk</h2>
                <p>{{ $pendingProducts }} listing · {{ $pendingIdentityVerifications }} identitas seller</p>
            </div>
            <a href="{{ route('admin.product-approvals.index') }}">Buka antrean →</a>
        </article>
        <article class="admin-review-banner admin-review-banner--coral">
            <div>
                <span>LAPORAN TERBUKA</span>
                <h2>Sengketa aktif</h2>
                <p>{{ $recentAdminActivities->count() }} aktivitas admin terakhir</p>
            </div>
            <a href="{{ route('admin.history') }}">Tangani sekarang →</a>
        </article>
    </section>

    <section class="admin-dashboard-panels">
        <article class="admin-data-panel admin-transaksi-panel">
            <header>
                <div>
                    <h2>Transaksi 14 hari terakhir</h2>
                </div>
                <span>Harian</span>
            </header>
            @php
                $trendMax = max(1, (int) collect($transactionTrend)->max('count'));
                $points = collect($transactionTrend)->values()->map(function ($trend, $index) use ($trendMax) {
                    $x = $index * 46;
                    $y = 150 - ((int) $trend['count'] / $trendMax * 110);
                    return round($x, 2).','.round($y, 2);
                })->implode(' ');
            @endphp
            <svg class="admin-line-chart" viewBox="0 0 598 170" role="img" aria-label="Grafik transaksi 14 hari terakhir" preserveAspectRatio="none">
                <polygon points="0,150 {{ $points }} 598,150" fill="#fff2bd"></polygon>
                <polyline points="{{ $points }}" fill="none" stroke="#102b57" stroke-width="3" vector-effect="non-scaling-stroke"></polyline>
            </svg>
            <div class="admin-chart-labels">
                <span>{{ $transactionTrend->first()['label'] }}</span>
                <span>{{ $transactionTrend->get(6)['label'] }}</span>
                <span>{{ $transactionTrend->last()['label'] }}</span>
            </div>
        </article>

        <article class="admin-data-panel">
            <header><h2>Kategori terpopuler</h2></header>
            <div class="admin-category-list">
                @forelse ($categoryPopularity as $category)
                    <div>
                        <div><strong>{{ $category['name'] }}</strong><b>{{ $category['percentage'] }}%</b></div>
                        <span><i style="width: {{ max($category['percentage'], 3) }}%"></i></span>
                        <small>{{ number_format($category['unit_sold']) }} unit terjual · Rp{{ number_format($category['gross_sales'], 0, ',', '.') }}</small>
                    </div>
                @empty
                    <p class="admin-console-empty">Belum ada penjualan kategori.</p>
                @endforelse
            </div>
        </article>
    </section>

    <section class="admin-dashboard-panels admin-dashboard-panels--three">
        <article class="admin-data-panel">
            <header>
                <h2>Verifikasi identitas seller</h2>
                <a href="{{ route('admin.seller-verifications.index') }}">Lihat semua</a>
            </header>
            @forelse ($pendingSellers->take(4) as $profile)
                <div class="admin-list-row">
                    <span class="admin-list-avatar">{{ mb_substr($profile->nama_toko, 0, 1) }}</span>
                    <div><strong>{{ $profile->nama_toko }}</strong><small>{{ $profile->user->name }}</small></div>
                    <a href="{{ route('admin.seller-verifications.index') }}">Tinjau</a>
                </div>
            @empty
                <p class="admin-console-empty">Tidak ada pengajuan baru.</p>
            @endforelse
        </article>

        <article class="admin-data-panel">
            <header>
                <h2>Aktivitas stok</h2>
                <a href="{{ route('admin.stok') }}">Laporan lengkap</a>
            </header>
            @forelse ($movements->take(4) as $movement)
                <div class="admin-list-row">
                    <span class="admin-list-avatar admin-list-avatar--yellow">{{ mb_substr($movement->product->nama, 0, 1) }}</span>
                    <div><strong>{{ $movement->product->nama }}</strong><small>{{ $movement->tipe === 'masuk' ? 'Barang masuk' : 'Barang keluar' }}</small></div>
                    <b>{{ $movement->tipe === 'masuk' ? '+' : '-' }}{{ $movement->qty }}</b>
                </div>
            @empty
                <p class="admin-console-empty">Belum ada aktivitas stok.</p>
            @endforelse
        </article>

        <article class="admin-data-panel">
            <header>
                <h2>Produk terjual · 30 hari</h2>
                <a href="{{ route('admin.history') }}">Laporan</a>
            </header>
            @forelse ($categoryPopularity->take(4) as $category)
                <div class="admin-list-row">
                    <span class="admin-list-avatar admin-list-avatar--coral">•</span>
                    <div><strong>{{ $category['name'] }}</strong><small>{{ number_format($category['unit_sold']) }} unit terjual</small></div>
                    <b>Rp{{ number_format($category['gross_sales'], 0, ',', '.') }}</b>
                </div>
            @empty
                <p class="admin-console-empty">Belum ada penjualan dalam 30 hari terakhir.</p>
            @endforelse
        </article>
    </section>

    <section class="admin-dashboard-panels">
        <article class="admin-data-panel">
            <header>
                <h2>Toko teratas</h2>
                <span>Rating terbaik</span>
            </header>
            @forelse ($topRatedStores as $ratedStore)
                <div class="admin-list-row">
                    <span class="admin-list-avatar">{{ mb_substr($ratedStore->seller?->sellerProfile?->nama_toko ?? $ratedStore->seller?->name ?? 'T', 0, 1) }}</span>
                    <div><strong>{{ $ratedStore->seller?->sellerProfile?->nama_toko ?? $ratedStore->seller?->name ?? 'Toko' }}</strong><small>{{ $ratedStore->ratings_count }} ulasan</small></div>
                    <b>★ {{ number_format((float) $ratedStore->average_rating, 1) }}/5</b>
                </div>
            @empty
                <p class="admin-console-empty">Toko dengan rating akan tampil setelah menerima ulasan.</p>
            @endforelse
        </article>

        <article class="admin-data-panel">
            <header>
                <h2>Log / riwayat</h2>
                <a href="{{ route('admin.history') }}">Kelola pengguna</a>
            </header>
            @forelse ($recentAdminActivities->take(5) as $activity)
                <div class="admin-list-row">
                    <span class="admin-list-avatar admin-list-avatar--coral">•</span>
                    <div><strong>{{ $activity->description }}</strong><small>{{ $activity->created_at->format('d M Y H:i') }}</small></div>
                </div>
            @empty
                <p class="admin-console-empty">Aktivitas moderasi dan pengelolaan akan tercatat di sini.</p>
            @endforelse
        </article>
    </section>

@endsection
