@extends('layouts.marketplace')

@section('title', 'Bergabung menjadi seller — Reloop')

@section('content')
    <div class="marketplace-screen">
        <header class="welcome-panel">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">JUAL BARANG, BERI CERITA BARU</p>
                <h1>Bergabung menjadi seller <span aria-hidden="true">♻</span></h1>
                <p>Buka tokomu di Reloop dan temukan pemilik baru untuk barang preloved.</p>
            </div>
            <div class="location-pill"><span aria-hidden="true">✦</span> Langkah pertama</div>
        </header>

        <section class="seller-onboarding-card" aria-labelledby="seller-form-title">
            <header class="seller-onboarding-heading">
                <p class="marketplace-kicker">BUKA TOKO DI RELOOP</p>
                <h2 id="seller-form-title">Pengajuan seller</h2>
                <p>Lengkapi data sesuai KTP dan rekening bank untuk memulai pengajuan toko.</p>
            </header>

            <form class="seller-onboarding-form" method="POST" action="{{ route('pembeli.jadipenjual.store') }}" enctype="multipart/form-data">
                @csrf
                <div class="seller-form-grid">
                    <div class="seller-form-field">
                        <label for="seller-legal-name">Nama sesuai KTP <span aria-hidden="true">*</span></label>
                        <input id="seller-legal-name" name="atas_nama" value="{{ old('atas_nama') }}" required maxlength="100" autocomplete="name" aria-describedby="seller-legal-name-help">
                        <small id="seller-legal-name-help">Gunakan nama yang tercetak pada KTP dan rekening bank.</small>
                        @error('atas_nama')
                            <small class="seller-form-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="seller-bank">Nama bank <span aria-hidden="true">*</span></label>
                        <input id="seller-bank" name="bank" value="{{ old('bank') }}" required maxlength="100" autocomplete="organization" placeholder="Contoh: BCA">
                        @error('bank')
                            <small class="seller-form-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="seller-account-number">Nomor rekening bank <span aria-hidden="true">*</span></label>
                        <input id="seller-account-number" name="no_rekening" value="{{ old('no_rekening') }}" required maxlength="50" inputmode="numeric" autocomplete="off">
                        @error('no_rekening')
                            <small class="seller-form-error">{{ $message }}</small>
                        @enderror
                    </div>
                    <div class="seller-form-field seller-form-field-wide">
                        <label for="identity-document">Foto KTP <span aria-hidden="true">*</span></label>
                        <input id="identity-document" name="identity_document" type="file" accept="image/jpeg,image/png" capture="environment" required>
                        <small>Pastikan foto jelas dan semua informasi pada KTP terbaca. JPG/PNG, maksimal 2 MB.</small>
                        @error('identity_document')
                            <small class="seller-form-error">{{ $message }}</small>
                        @enderror
                    </div>
                </div>

                <div class="seller-form-footer">
                    <div>
                        <label><input type="checkbox" name="verification_consent" value="1" required @checked(old('verification_consent'))> Saya menyetujui pemeriksaan KTP oleh admin.</label>
                        @error('verification_consent')
                            <small class="seller-form-error">{{ $message }}</small>
                        @enderror
                        <p>Foto KTP disimpan secara privat, hanya dapat diakses admin, dan dihapus setelah keputusan verifikasi.</p>
                    </div>
                    <button class="seller-submit-button" type="submit">Kirim pengajuan seller <span aria-hidden="true">→</span></button>
                </div>
            </form>
        </section>
    </div>
@endsection
