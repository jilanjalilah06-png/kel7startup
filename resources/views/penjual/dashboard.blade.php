@extends('layouts.marketplace')

@section('title', 'Beranda seller — Reloop')

@section('content')
    @php
        $verificationStatus = $sellerProfile?->identity_verification_status ?? 'not_submitted';
        $verificationLabels = [
            'not_submitted' => 'Belum mengajukan',
            'pending' => 'Menunggu pemeriksaan',
            'approved' => 'Terverifikasi',
            'rejected' => 'Perlu diperbaiki',
        ];
        $profileComplete = $sellerProfile
            && filled($sellerProfile->nama_toko)
            && filled($sellerProfile->telepon)
            && filled($sellerProfile->alamat)
            && filled($sellerProfile->kota);
        $readyToSell = $sellerProfile?->isReadyToSell() ?? false;
    @endphp

    <div class="marketplace-screen seller-dashboard">
        @if (session('success') || session('error'))
            <section class="marketplace-auth-notice {{ session('error') ? 'is-error' : '' }}" role="{{ session('error') ? 'alert' : 'status' }}">
                {{ session('error') ?? session('success') }}
            </section>
        @endif

        <header class="welcome-panel seller-welcome-panel">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">RUANG KERJA SELLER RELOOP</p>
                <h1>Hai, {{ explode(' ', $user->name)[0] }}! <span aria-hidden="true">👋</span></h1>
                <p>{{ $sellerProfile?->nama_toko ?? 'Mari siapkan tokomu untuk mulai berjualan.' }}</p>
            </div>
            <span class="location-pill">
                <span aria-hidden="true">♻</span>
                {{ $sellerProfile?->is_verified ? 'Toko terverifikasi' : 'Persiapan toko' }}
            </span>
        </header>

        <section class="seller-summary-grid" aria-label="Ringkasan toko">
            <a class="seller-summary-card" href="{{ route('penjual.products.index') }}">
                <span>Produk tayang</span>
                <strong>{{ $productStats['approved'] }}</strong>
                <small>{{ $productStats['pending'] }} menunggu persetujuan</small>
            </a>
            <a class="seller-summary-card" href="{{ route('penjual.pesanan') }}">
                <span>Pesanan perlu dikirim</span>
                <strong>{{ $ordersToShip }}</strong>
                <small>Pesanan yang sudah dibayar</small>
            </a>
            <a class="seller-summary-card" href="{{ route('chats.index', absolute: false) }}">
                <span>Riwayat chat</span>
                <strong>{{ $conversationCount }}</strong>
                <small>Obrolan dengan pembeli</small>
            </a>
            <a class="seller-summary-card seller-summary-card-wallet" href="{{ route('penjual.dompet') }}">
                <span>Saldo tersedia</span>
                <strong>Rp{{ number_format($wallet->saldo_available, 0, ',', '.') }}</strong>
                <small>Rp{{ number_format($wallet->saldo_pending, 0, ',', '.') }} sedang ditahan</small>
            </a>
        </section>

        <section class="seller-workflow-section" aria-labelledby="seller-workflow-title">
            <div class="marketplace-section-heading">
                <div>
                    <p class="marketplace-kicker">LANGKAH BERJUALAN</p>
                    <h2 id="seller-workflow-title">Alur tokomu di Reloop</h2>
                </div>
                <span class="seller-account-method">
                    <span aria-hidden="true">{{ $user->google_id ? '✓' : '✉' }}</span>
                    {{ $user->google_id ? 'Terhubung dengan Google' : 'Akun email terverifikasi' }}
                </span>
            </div>

            <div class="seller-workflow-grid">
                <article class="seller-workflow-card {{ $verificationStatus === 'approved' ? 'is-complete' : ($verificationStatus === 'rejected' ? 'is-attention' : '') }}">
                    <span class="seller-workflow-number">01</span>
                    <div class="seller-workflow-copy">
                        <p class="marketplace-kicker">VERIFIKASI PENJUAL</p>
                        <h3>Identitas & foto wajah</h3>
                        <p>Verifikasi identitas hanya diperlukan satu kali. Setelah verifikasi disetujui, tidak perlu mengirim ulang untuk menambah produk.</p>
                        @if ($sellerProfile?->verification_note)
                            <p class="seller-review-note">Catatan admin: {{ $sellerProfile->verification_note }}</p>
                        @endif
                    </div>
                    <span class="seller-workflow-status seller-workflow-status--{{ $verificationStatus }}">
                        {{ $verificationLabels[$verificationStatus] ?? 'Belum diperiksa' }}
                    </span>
                    @if ($verificationStatus === 'not_submitted' || $verificationStatus === 'rejected')
                        <a class="seller-workflow-link" href="#seller-verification">Kirim verifikasi <span aria-hidden="true">→</span></a>
                    @elseif ($verificationStatus === 'approved')
                        <span class="seller-workflow-complete">✓ Terverifikasi admin</span>
                    @endif
                </article>

                <article class="seller-workflow-card {{ $profileComplete ? 'is-complete' : '' }}">
                    <span class="seller-workflow-number">02</span>
                    <div class="seller-workflow-copy">
                        <p class="marketplace-kicker">PROFIL TOKO</p>
                        <h3>Atur profil seller</h3>
                        <p>Perbarui nama toko, kontak, dan lokasi asal pengiriman.</p>
                    </div>
                    <span class="seller-workflow-status {{ $profileComplete ? 'seller-workflow-status--approved' : 'seller-workflow-status--not_submitted' }}">
                        {{ $profileComplete ? 'Profil lengkap' : 'Lengkapi profil' }}
                    </span>
                    <a class="seller-workflow-link" href="{{ route('penjual.profile.edit') }}">Atur profil toko <span aria-hidden="true">→</span></a>
                </article>

                <article class="seller-workflow-card {{ $productStats['pending'] > 0 ? 'is-attention' : ($productStats['approved'] > 0 ? 'is-complete' : '') }}">
                    <span class="seller-workflow-number">03</span>
                    <div class="seller-workflow-copy">
                        <p class="marketplace-kicker">KATALOG PRODUK</p>
                        <h3>Tambah barang jualan</h3>
                        <p>Isi detail, berat, deskripsi, foto, stok, dan harga. Produk baru akan diperiksa admin sebelum tayang.</p>
                    </div>
                    <span class="seller-workflow-status {{ $productStats['pending'] > 0 ? 'seller-workflow-status--pending' : 'seller-workflow-status--approved' }}">
                        {{ $productStats['pending'] > 0 ? $productStats['pending'].' menunggu admin' : $productStats['approved'].' produk tayang' }}
                    </span>
                    @if ($readyToSell)
                        <a class="seller-workflow-link" href="{{ route('penjual.products.create') }}">Tambah produk <span aria-hidden="true">→</span></a>
                    @else
                        <a class="seller-workflow-link" href="{{ route('penjual.profile.edit') }}">Lengkapi profil toko <span aria-hidden="true">→</span></a>
                    @endif
                </article>

                <article class="seller-workflow-card {{ $ordersToShip > 0 ? 'is-attention' : '' }}">
                    <span class="seller-workflow-number">04</span>
                    <div class="seller-workflow-copy">
                        <p class="marketplace-kicker">PESANAN PEMBELI</p>
                        <h3>Kelola pesanan masuk</h3>
                        <p>Siapkan barang, tambahkan nomor resi, dan perbarui status pengiriman.</p>
                    </div>
                    <span class="seller-workflow-status seller-workflow-status--{{ $ordersToShip > 0 ? 'pending' : 'approved' }}">
                        {{ $ordersToShip > 0 ? $ordersToShip.' perlu dikirim' : 'Tidak ada yang perlu dikirim' }}
                    </span>
                    <a class="seller-workflow-link" href="{{ route('penjual.pesanan') }}">Buka pesanan <span aria-hidden="true">→</span></a>
                </article>

                <article class="seller-workflow-card">
                    <span class="seller-workflow-number">05</span>
                    <div class="seller-workflow-copy">
                        <p class="marketplace-kicker">KOMUNIKASI</p>
                        <h3>Chat dengan pembeli</h3>
                        <p>Jawab pertanyaan dan diskusikan barang langsung melalui riwayat chat.</p>
                    </div>
                    <span class="seller-workflow-status seller-workflow-status--approved">{{ $conversationCount }} percakapan</span>
                    <a class="seller-workflow-link" href="{{ route('chats.index', absolute: false) }}">Buka chat <span aria-hidden="true">→</span></a>
                </article>

                <article class="seller-workflow-card">
                    <span class="seller-workflow-number">06</span>
                    <div class="seller-workflow-copy">
                        <p class="marketplace-kicker">SALDO & TRANSAKSI</p>
                        <h3>Pantau penghasilan</h3>
                        <p>Lihat dana tersedia, saldo yang ditahan, transaksi, dan ajukan penarikan.</p>
                    </div>
                    <span class="seller-workflow-status seller-workflow-status--approved">Saldo tersedia</span>
                    <a class="seller-workflow-link" href="{{ route('penjual.dompet') }}">Buka dompet <span aria-hidden="true">→</span></a>
                </article>
            </div>
        </section>

        @if ($verificationStatus === 'not_submitted' || $verificationStatus === 'rejected')
            <section class="seller-verification-panel" id="seller-verification" aria-labelledby="seller-verification-title">
                <header class="seller-panel-heading">
                    <div>
                        <p class="marketplace-kicker">VERIFIKASI IDENTITAS</p>
                        <h2 id="seller-verification-title">{{ $verificationStatus === 'rejected' ? 'Perbarui dokumen verifikasi' : 'Kirim dokumen untuk ditinjau' }}</h2>
                        <p>Unggah foto wajah yang jelas. Jika KTP sudah diunggah saat pendaftaran, berkas itu akan digunakan; jika belum, unggah ulang di sini. Hanya admin yang dapat mengakses berkas ini; berkas dihapus setelah keputusan.</p>
                    </div>
                </header>
                <form class="seller-verification-form" method="POST" action="{{ route('penjual.verification.store') }}" enctype="multipart/form-data">
                    @csrf
                    @if ($sellerProfile?->identity_document_path && $verificationStatus !== 'rejected')
                        <div class="seller-upload-field" role="status">
                            <span class="seller-upload-icon" aria-hidden="true">✓</span>
                            <strong>KTP sudah diunggah</strong>
                            <small>Foto KTP saat pendaftaran akan digunakan untuk pemeriksaan admin.</small>
                        </div>
                    @else
                        <label class="seller-upload-field" for="identity-document">
                            <span class="seller-upload-icon" aria-hidden="true">▤</span>
                            <strong>Kartu identitas</strong>
                            <small>JPG atau PNG, maksimal 2 MB</small>
                            <input id="identity-document" type="file" name="identity_document" accept="image/jpeg,image/png" required>
                            @error('identity_document')
                                <small class="seller-form-error">{{ $message }}</small>
                            @enderror
                        </label>
                    @endif
                    <label class="seller-upload-field" for="face-photo">
                        <span class="seller-upload-icon" aria-hidden="true">◉</span>
                        <strong>Foto wajah</strong>
                        <small>Foto terbaru, wajah terlihat jelas, maksimal 2 MB</small>
                        <input id="face-photo" type="file" name="face_photo" accept="image/jpeg,image/png" capture="user" required>
                        @error('face_photo')
                            <small class="seller-form-error">{{ $message }}</small>
                        @enderror
                    </label>
                    <div class="seller-verification-consent">
                        <div class="seller-consent-copy">
                            <label><input type="checkbox" name="verification_consent" value="1" required @checked(old('verification_consent'))> Saya menyetujui pemeriksaan manual oleh admin.</label>
                            <p>Berkas identitas dan wajah disimpan privat, tidak ditampilkan kepada pembeli, dan dihapus setelah hasil pemeriksaan diberikan.</p>
                            @error('verification_consent')<small class="seller-form-error">{{ $message }}</small>@enderror
                        </div>
                        <button class="seller-submit-button" type="submit">Kirim untuk verifikasi <span aria-hidden="true">→</span></button>
                    </div>
                </form>
            </section>
        @elseif ($verificationStatus === 'pending')
            <section class="seller-verification-pending" role="status">
                <span aria-hidden="true">◷</span>
                <div><strong>Dokumen sedang diperiksa</strong><p>Admin akan memperbarui status verifikasi setelah pemeriksaan selesai.</p></div>
            </section>
        @endif

        <div class="seller-dashboard-columns">
            <section class="seller-dashboard-panel">
                <header class="seller-panel-heading">
                    <div><p class="marketplace-kicker">PRODUK TERBARU</p><h2>Kelola katalog</h2></div>
                    <a href="{{ route('penjual.products.index') }}">Semua produk <span aria-hidden="true">→</span></a>
                </header>
                @forelse ($recentProducts as $product)
                    <a class="seller-dashboard-row" href="{{ route('penjual.products.edit', $product) }}">
                        <span class="seller-dashboard-thumb">
                            @if ($product->foto)
                                <img src="{{ asset('storage/'.$product->foto) }}" alt="">
                            @else
                                <span aria-hidden="true">♻</span>
                            @endif
                        </span>
                        <span class="seller-dashboard-row-main"><strong>{{ $product->nama }}</strong><small>Rp{{ number_format($product->harga, 0, ',', '.') }} · stok {{ $product->stok }}</small></span>
                        <span class="seller-workflow-status seller-workflow-status--{{ $product->approval_status }}">{{ match ($product->approval_status) { 'approved' => 'Disetujui', 'rejected' => 'Ditolak', default => 'Menunggu' } }}</span>
                    </a>
                @empty
                    <p class="seller-dashboard-empty">Produk yang kamu tambahkan akan muncul di sini.</p>
                @endforelse
                <a class="seller-panel-cta" href="{{ route('penjual.products.create') }}">+ Tambah produk baru</a>
            </section>

            <section class="seller-dashboard-panel">
                <header class="seller-panel-heading">
                    <div><p class="marketplace-kicker">AKTIVITAS TOKO</p><h2>Saldo & chat</h2></div>
                    <a href="{{ route('penjual.dompet') }}">Dompet <span aria-hidden="true">→</span></a>
                </header>
                <div class="seller-wallet-overview">
                    <span>Saldo tersedia</span>
                    <strong>Rp{{ number_format($wallet->saldo_available, 0, ',', '.') }}</strong>
                    <small>Ditahan: Rp{{ number_format($wallet->saldo_pending, 0, ',', '.') }}</small>
                </div>
                <div class="seller-activity-heading"><strong>Transaksi terbaru</strong><a href="{{ route('penjual.dompet') }}">Lihat semua</a></div>
                @forelse ($recentTransactions as $transaction)
                    <div class="seller-transaction-row">
                        <span><strong>{{ ucfirst($transaction->tipe) }}</strong><small>{{ $transaction->keterangan }}</small></span>
                        <strong>Rp{{ number_format($transaction->nominal, 0, ',', '.') }}</strong>
                    </div>
                @empty
                    <p class="seller-dashboard-empty">Transaksi saldo akan tampil setelah ada aktivitas penjualan.</p>
                @endforelse
                <div class="seller-activity-heading seller-chat-heading"><strong>Chat terbaru</strong><a href="{{ route('chats.index', absolute: false) }}">Semua chat</a></div>
                @forelse ($recentConversations as $conversation)
                    <a class="seller-chat-row" href="{{ route('chats.show', $conversation, absolute: false) }}">
                        <span class="seller-chat-avatar">{{ mb_substr($conversation->buyer->name, 0, 1) }}</span>
                        <span><strong>{{ $conversation->buyer->name }}</strong><small>{{ $conversation->product->nama }} · {{ $conversation->latestMessage?->body ?? 'Mulai obrolan' }}</small></span>
                    </a>
                @empty
                    <p class="seller-dashboard-empty">Chat dari pembeli akan muncul di sini.</p>
                @endforelse
            </section>
        </div>
    </div>
@endsection
