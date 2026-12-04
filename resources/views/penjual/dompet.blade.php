@extends('layouts.marketplace')

@section('title', 'Dompet seller — Reloop')

@section('content')
    <div class="marketplace-screen seller-wallet-page">
        <a class="chat-back-link" href="{{ route('penjual.dashboard') }}">← Beranda seller</a>
        @if (session('success') || session('error'))
            <p class="order-notice {{ session('error') ? 'order-notice-error' : '' }}" role="{{ session('error') ? 'alert' : 'status' }}">{{ session('error') ?? session('success') }}</p>
        @endif

        <header class="welcome-panel">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">SALDO & TRANSAKSI TOKO</p>
                <h1>Dompet seller</h1>
                <p>Pantau penghasilan dan kelola penarikan saldo tokomu.</p>
            </div>
            <a class="location-pill" href="{{ route('penjual.pesanan') }}">Pesanan masuk <span aria-hidden="true">→</span></a>
        </header>

        <section class="seller-wallet-balance-grid" aria-label="Ringkasan saldo">
            <article class="seller-wallet-balance-card seller-wallet-balance-card-pending">
                <span>Saldo ditahan (escrow)</span>
                <strong>Rp{{ number_format($wallet->saldo_pending, 0, ',', '.') }}</strong>
                <small>Aktif setelah pesanan selesai</small>
            </article>
            <article class="seller-wallet-balance-card">
                <span>Saldo bisa ditarik</span>
                <strong>Rp{{ number_format($wallet->saldo_available, 0, ',', '.') }}</strong>
                <small>Saldo dari transaksi yang selesai</small>
            </article>
        </section>

        @if ($wallet->saldo_available > 0)
            <section class="seller-onboarding-card seller-withdraw-card">
                <header class="seller-panel-heading">
                    <div><p class="marketplace-kicker">PENARIKAN DANA</p><h2>Ajukan penarikan</h2><p>Minimum Rp10.000. Admin akan memeriksa permintaanmu.</p></div>
                </header>
                <form class="seller-withdraw-form" method="POST" action="{{ route('penjual.dompet.withdraw') }}">
                    @csrf
                    <div class="seller-form-field">
                        <label for="withdraw-amount">Nominal</label>
                        <input id="withdraw-amount" type="number" name="nominal" min="10000" max="{{ (int) $wallet->saldo_available }}" value="{{ old('nominal') }}" required>
                        @error('nominal')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="withdraw-bank">Bank / E-wallet</label>
                        <input id="withdraw-bank" name="bank" value="{{ old('bank') }}" maxlength="50" required>
                        @error('bank')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="withdraw-account">Nomor rekening</label>
                        <input id="withdraw-account" name="no_rekening" value="{{ old('no_rekening') }}" maxlength="50" required>
                        @error('no_rekening')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="withdraw-name">Atas nama</label>
                        <input id="withdraw-name" name="atas_nama" value="{{ old('atas_nama') }}" maxlength="100" required>
                        @error('atas_nama')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <button class="seller-submit-button" type="submit">Ajukan penarikan <span aria-hidden="true">→</span></button>
                </form>
            </section>
        @endif

        <section class="seller-wallet-history">
            <header class="seller-panel-heading">
                <div><p class="marketplace-kicker">AKTIVITAS KEUANGAN</p><h2>Riwayat transaksi</h2></div>
            </header>
            @forelse ($transactions as $transaction)
                <article class="seller-wallet-history-row">
                    <span class="seller-wallet-transaction-icon" aria-hidden="true">{{ $transaction->tipe === 'withdraw' ? '↗' : '↙' }}</span>
                    <span class="seller-wallet-transaction-main">
                        <strong>{{ ucfirst($transaction->tipe) }}</strong>
                        <small>{{ $transaction->keterangan }}</small>
                        <time datetime="{{ $transaction->created_at->toIso8601String() }}">{{ $transaction->created_at->format('d M Y · H:i') }}</time>
                    </span>
                    <strong>Rp{{ number_format($transaction->nominal, 0, ',', '.') }}</strong>
                </article>
            @empty
                <p class="seller-dashboard-empty">Transaksi saldo akan muncul setelah ada aktivitas penjualan.</p>
            @endforelse
        </section>

        <section class="seller-wallet-history">
            <header class="seller-panel-heading">
                <div><p class="marketplace-kicker">STATUS PERMINTAAN</p><h2>Riwayat penarikan</h2></div>
            </header>
            @forelse ($withdrawals as $withdrawal)
                <article class="seller-wallet-history-row">
                    <span class="seller-wallet-transaction-icon" aria-hidden="true">↗</span>
                    <span class="seller-wallet-transaction-main">
                        <strong>{{ $withdrawal->bank }} · {{ $withdrawal->no_rekening }}</strong>
                        <small>Atas nama {{ $withdrawal->atas_nama }}</small>
                        <time datetime="{{ $withdrawal->created_at->toIso8601String() }}">{{ $withdrawal->created_at->format('d M Y') }}</time>
                    </span>
                    <span class="seller-workflow-status seller-workflow-status--{{ $withdrawal->status === 'success' ? 'approved' : ($withdrawal->status === 'rejected' ? 'rejected' : 'pending') }}">{{ ucfirst($withdrawal->status) }}</span>
                    <strong>Rp{{ number_format($withdrawal->nominal, 0, ',', '.') }}</strong>
                </article>
            @empty
                <p class="seller-dashboard-empty">Belum ada permintaan penarikan.</p>
            @endforelse
        </section>
    </div>
@endsection
