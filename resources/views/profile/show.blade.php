@extends('layouts.marketplace')

@section('title', 'Profil — Reloop')

@section('content')
    <div class="chat-page profile-page" id="top">
        <section class="profile-hero">
            <form class="profile-photo-form" method="POST" action="{{ route('profile.photo.update') }}" enctype="multipart/form-data">
                @csrf
                @method('PUT')
                <label class="profile-photo-picker" for="profile-photo">
                    @if ($user->profile_photo_path)
                        <img class="profile-avatar profile-avatar-image" src="{{ asset('storage/'.$user->profile_photo_path) }}" alt="Foto profil {{ $user->name }}">
                    @else
                        <span class="profile-avatar" aria-hidden="true">{{ mb_substr($user->name, 0, 1) }}</span>
                    @endif
                    <span class="profile-photo-edit" aria-hidden="true">✎</span>
                    <span class="sr-only">Pilih foto profil</span>
                </label>
                <input class="profile-photo-input" id="profile-photo" type="file" name="profile_photo" accept="image/jpeg,image/png,image/webp" required>
                @error('profile_photo')<small class="profile-photo-error">{{ $message }}</small>@enderror
                <button class="profile-photo-submit" type="submit" aria-label="Simpan foto profil" title="Simpan foto profil">
                    <span aria-hidden="true">✓</span>
                </button>
            </form>

            <div class="profile-hero-details">
                <p class="profile-hero-eyebrow">AKUN RELOOP</p>
                <h1>{{ $user->name }}</h1>
                <p>{{ $user->email }}</p>
                <span class="profile-role">{{ match ($user->role) { 'penjual' => 'Penjual', 'admin' => 'Admin', default => 'Pembeli' } }}</span>
            </div>

            <nav class="profile-hero-actions" aria-label="Pintasan akun">
                @if ($user->role === 'pembeli')
                    <a href="{{ route('pembeli.pesanan') }}" aria-label="Pesanan" title="Pesanan">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M8 6h12v14H5V6h3Zm0 0V3h10v3" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M9 11h7M9 15h7" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>
                        </svg>
                    </a>
                @elseif ($user->role === 'penjual')
                    <a href="{{ route('penjual.dashboard') }}" aria-label="Dashboard seller" title="Dashboard seller">▦</a>
                @else
                    <a href="{{ route('admin.dashboard') }}" aria-label="Dashboard admin" title="Dashboard admin">▦</a>
                @endif
                @if (in_array($user->role, ['pembeli', 'penjual'], true))
                    <a href="{{ route('chats.index', absolute: false) }}" aria-label="Pesan" title="Pesan">
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true">
                            <path d="M20 11.5a7.5 7.5 0 0 1-7.5 7.5c-1.1 0-2.2-.24-3.15-.69L4 20l1.69-4.1A7.48 7.48 0 1 1 20 11.5Z" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                            <path d="M8.5 12h.01M12 12h.01M15.5 12h.01" stroke="currentColor" stroke-width="2.4" stroke-linecap="round"/>
                        </svg>
                    </a>
                @endif
            </nav>
        </section>

        @if (session('success'))
            <p class="order-notice" role="status">{{ session('success') }}</p>
        @endif
        @if ($errors->has('profile_photo'))
            <p class="order-notice order-notice-error" role="alert">{{ $errors->first('profile_photo') }}</p>
        @endif

        @if (session('status'))
            <p class="order-notice" role="status">{{ session('status') }}</p>
        @endif
        @if (session('error'))
            <p class="order-notice order-notice-error" role="alert">{{ session('error') }}</p>
        @endif

        <section class="profile-balance-card" id="account-completion" aria-labelledby="account-completion-title">
            <div>
                <p class="profile-settings-eyebrow">KELENGKAPAN AKUN</p>
                <h2 id="account-completion-title">Verifikasi email</h2>
                @if ($user->hasVerifiedEmail())
                    <p>Email <strong>{{ $user->email }}</strong> sudah terverifikasi.</p>
                @else
                    <p>Email <strong>{{ $user->email }}</strong> belum terverifikasi. Verifikasi email untuk membuka dashboard toko dan menggunakan fitur transaksi.</p>
                @endif
            </div>
            @unless ($user->hasVerifiedEmail())
                <form method="POST" action="{{ route('verification.send') }}">
                    @csrf
                    <button class="profile-inline-action" type="submit">Kirim ulang tautan verifikasi <span aria-hidden="true">→</span></button>
                </form>
            @endunless
        </section>

        @if ($user->role === 'penjual')
            <section class="profile-balance-card profile-store-card" aria-labelledby="profile-store-title">
                <div>
                    <p class="profile-settings-eyebrow">TOKO SAYA</p>
                    <h2 id="profile-store-title">{{ $sellerProfile?->nama_toko ?? 'Toko Reloop' }}</h2>
                    <p>
                        @if ($sellerProfile?->identity_verification_status === 'approved')
                            Toko sudah terverifikasi.
                        @elseif (! $user->hasVerifiedEmail())
                            Verifikasi email untuk membuka dashboard dan mengelola tokomu.
                        @else
                            Lengkapi verifikasi identitas untuk mulai menjual barang.
                        @endif
                    </p>
                </div>
                <a class="profile-inline-action" href="{{ route('penjual.dashboard') }}">Lihat toko saya <span aria-hidden="true">→</span></a>
            </section>
        @elseif ($user->role === 'pembeli')
            <section class="profile-order-card" aria-labelledby="profile-orders-title">
                <header class="profile-order-heading">
                    <h2 id="profile-orders-title">Pesanan Saya</h2>
                    <a href="{{ route('pembeli.pesanan') }}">Lihat Riwayat Pesanan <span aria-hidden="true">›</span></a>
                </header>
                <nav class="profile-order-shortcuts" aria-label="Status pesanan">
                    <a href="{{ route('pembeli.pesanan', ['status' => 'unpaid']) }}">
                        <span class="profile-order-icon profile-order-icon--unpaid" aria-hidden="true">▤</span>
                        <span>Belum Bayar</span>
                        <small>{{ $orderCounts->get('unpaid', 0) }}</small>
                    </a>
                    <a href="{{ route('pembeli.pesanan', ['status' => 'paid']) }}">
                        <span class="profile-order-icon profile-order-icon--packed" aria-hidden="true">▣</span>
                        <span>Dikemas</span>
                        <small>{{ $orderCounts->get('paid', 0) }}</small>
                    </a>
                    <a href="{{ route('pembeli.pesanan', ['status' => 'shipped']) }}">
                        <span class="profile-order-icon profile-order-icon--shipped" aria-hidden="true">➜</span>
                        <span>Dikirim</span>
                        <small>{{ $orderCounts->get('shipped', 0) }}</small>
                    </a>
                    <a href="{{ route('pembeli.pesanan', ['status' => 'completed']) }}">
                        <span class="profile-order-icon profile-order-icon--review" aria-hidden="true">☆</span>
                        <span>Beri Penilaian</span>
                        <small>{{ $orderCounts->get('completed', 0) }}</small>
                    </a>
                </nav>
            </section>
        @endif

        <section class="profile-balance-card" aria-labelledby="profile-balance-title">
            <div>
                <p class="profile-settings-eyebrow">SALDO & TRANSAKSI</p>
                <h2 id="profile-balance-title">{{ $user->role === 'penjual' ? 'Saldo toko' : 'Saldo akun' }}</h2>
                @if ($user->role === 'penjual')
                    <p>Saldo tersedia: <strong>Rp{{ number_format((float) ($wallet?->saldo_available ?? 0), 0, ',', '.') }}</strong></p>
                    <small>Saldo ditahan: Rp{{ number_format((float) ($wallet?->saldo_pending ?? 0), 0, ',', '.') }}</small>
                @elseif ($user->role === 'pembeli')
                    <p>Saldo pembeli belum tersedia. Pembayaran pesanan saat ini dilakukan melalui alur checkout.</p>
                @else
                    <p>Ringkasan saldo hanya tersedia untuk akun penjual.</p>
                @endif
            </div>
            @if ($user->role === 'penjual')
                <a class="profile-inline-action" href="{{ route('penjual.dompet') }}">Buka dompet <span aria-hidden="true">→</span></a>
            @elseif ($user->role === 'pembeli')
                <a class="profile-inline-action" href="{{ route('pembeli.pesanan') }}">Riwayat pesanan <span aria-hidden="true">→</span></a>
            @endif
        </section>

        <details class="profile-settings" @if ($errors->hasAny(['name', 'current_password', 'password'])) open @endif>
            <summary>
                <span><strong>Pengaturan akun</strong><small>Ubah nama dan password akunmu.</small></span>
                <span aria-hidden="true">⌄</span>
            </summary>
            <form method="POST" action="{{ route('profile.settings.update') }}" class="profile-settings-form">
                @csrf
                @method('PUT')
                <label for="profile-name">Nama lengkap</label>
                <input id="profile-name" name="name" value="{{ old('name', $user->name) }}" autocomplete="name" maxlength="255" required>
                @error('name')<small class="profile-settings-error">{{ $message }}</small>@enderror

                <p class="profile-settings-email">Email akun: <strong>{{ $user->email }}</strong></p>

                <label for="profile-current-password">Password saat ini <span>(isi jika ingin mengubah password)</span></label>
                <input id="profile-current-password" type="password" name="current_password" autocomplete="current-password">
                @error('current_password')<small class="profile-settings-error">{{ $message }}</small>@enderror

                <label for="profile-new-password">Password baru</label>
                <input id="profile-new-password" type="password" name="password" autocomplete="new-password" minlength="8">
                @error('password')<small class="profile-settings-error">{{ $message }}</small>@enderror

                <label for="profile-password-confirmation">Konfirmasi password baru</label>
                <input id="profile-password-confirmation" type="password" name="password_confirmation" autocomplete="new-password">
                <button class="profile-settings-submit" type="submit">Simpan pengaturan <span aria-hidden="true">→</span></button>
            </form>
        </details>

        <section class="profile-links" aria-label="Aktivitas akun">
            @if (in_array($user->role, ['pembeli', 'penjual'], true))
                <a href="{{ route('chats.index', absolute: false) }}">Pesan dan percakapan <span aria-hidden="true">→</span></a>
            @endif
            @if ($user->role === 'pembeli')
                <a href="{{ route('pembeli.pesanan') }}">Riwayat pesanan <span aria-hidden="true">→</span></a>
                <a href="{{ route('pembeli.jadipenjual') }}">Jadi seller <span aria-hidden="true">→</span></a>
            @elseif ($user->role === 'penjual')
                <a href="{{ route('penjual.dashboard') }}">Dashboard penjual <span aria-hidden="true">→</span></a>
                <a href="{{ route('penjual.products.index') }}">Produk saya <span aria-hidden="true">→</span></a>
                <a href="{{ route('penjual.dompet') }}">Saldo dan riwayat transaksi <span aria-hidden="true">→</span></a>
            @else
                <a href="{{ route('admin.dashboard') }}">Dashboard admin <span aria-hidden="true">→</span></a>
            @endif
            <form method="POST" action="{{ route('logout') }}">
                @csrf
                <button type="submit">Keluar dari akun <span aria-hidden="true">→</span></button>
            </form>
        </section>
    </div>
    <script>
        const profilePhotoInput = document.getElementById('profile-photo');

        profilePhotoInput.addEventListener('change', () => {
            const [photo] = profilePhotoInput.files;
            if (!photo) {
                return;
            }

            const reader = new FileReader();
            reader.addEventListener('load', () => {
                const picker = profilePhotoInput.closest('.profile-photo-form').querySelector('.profile-photo-picker');
                let avatar = picker.querySelector('.profile-avatar');

                if (avatar.tagName !== 'IMG') {
                    const image = document.createElement('img');
                    image.className = 'profile-avatar profile-avatar-image';
                    image.alt = 'Pratinjau foto profil';
                    avatar.replaceWith(image);
                    avatar = image;
                }

                avatar.src = reader.result;
            });
            reader.readAsDataURL(photo);
        });
    </script>
@endsection
