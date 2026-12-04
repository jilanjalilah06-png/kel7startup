@extends('layouts.admin')

@section('title', 'Verifikasi seller — Admin Reloop')
@section('page-title', 'Moderasi seller')

@section('content')
    <div class="marketplace-screen">
        <a class="chat-back-link" href="{{ route('admin.dashboard') }}">← Dashboard admin</a>
        <header class="welcome-panel">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">PEMERIKSAAN AKUN SELLER</p>
                <h1>Verifikasi identitas</h1>
                <p>Tinjau kartu identitas dan foto wajah secara manual. Berkas hanya tersedia untuk admin.</p>
            </div>
        </header>

        @if (session('success'))
            <p class="order-notice" role="status">{{ session('success') }}</p>
        @endif

        @forelse ($profiles as $profile)
            <article class="admin-review-card">
                <header class="order-card-heading">
                    <div><span class="order-meta-label">PENGAJUAN {{ $profile->verification_submitted_at?->format('d M Y H:i') }}</span><strong>{{ $profile->nama_toko }}</strong></div>
                    <span class="order-status order-status--pending">Menunggu pemeriksaan</span>
                </header>
                <p class="admin-review-seller">{{ $profile->user->name }} · {{ $profile->user->email }}</p>
                <div class="admin-review-documents">
                    <a href="{{ route('admin.seller-verifications.document', [$profile, 'identity']) }}">Unduh kartu identitas <span aria-hidden="true">↓</span></a>
                    <a href="{{ route('admin.seller-verifications.document', [$profile, 'face']) }}">Unduh foto wajah <span aria-hidden="true">↓</span></a>
                </div>
                <form class="admin-review-form" method="POST" action="{{ route('admin.seller-verifications.review', $profile) }}">
                    @csrf
                    <label for="verification-note-{{ $profile->id }}">Catatan (wajib jika ditolak)</label>
                    <textarea id="verification-note-{{ $profile->id }}" name="verification_note" rows="2" maxlength="1000" placeholder="Tulis catatan untuk seller"></textarea>
                    @error('verification_note')<small class="seller-form-error">{{ $message }}</small>@enderror
                    <div>
                        <button class="order-secondary-action" type="submit" name="decision" value="rejected">Tolak pengajuan</button>
                        <button class="order-primary-action" type="submit" name="decision" value="approved">Setujui verifikasi</button>
                    </div>
                </form>
            </article>
        @empty
            <section class="order-empty-state"><span aria-hidden="true">✓</span><h2>Tidak ada pengajuan baru</h2><p>Pengajuan verifikasi seller akan muncul di sini.</p></section>
        @endforelse
        {{ $profiles->links() }}
    </div>
@endsection
