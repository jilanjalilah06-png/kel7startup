@extends('layouts.marketplace')

@section('title', 'Chat — Reloop')

@section('content')
    <div class="chat-page" id="top">
        <a class="chat-back-link" href="{{ route('home', absolute: false) }}">← Kembali ke produk</a>
        <header class="chat-page-heading">
            <p class="marketplace-kicker">OBROLAN RELOOP</p>
            <h1>Pesan toko</h1>
            <p>Hubungi penjual langsung dari produk yang ingin kamu beli atau tawar.</p>
        </header>

        @if (session('success'))
            <p class="chat-notice" role="status">{{ session('success') }}</p>
        @endif

        <nav class="chat-filters" aria-label="Filter riwayat chat">
            <a href="{{ route('chats.index', absolute: false) }}" @if (! $showHidden) aria-current="page" @endif>Riwayat chat</a>
            <a href="{{ route('chats.index', ['hidden' => 1], absolute: false) }}" @if ($showHidden) aria-current="page" @endif>Disembunyikan</a>
        </nav>

        @if ($conversations->isEmpty())
            <section class="chat-empty">
                <span aria-hidden="true">✉</span>
                @if ($showHidden)
                    <h2>Tidak ada chat tersembunyi</h2>
                    <p>Chat yang kamu sembunyikan akan tersimpan di bagian ini.</p>
                @else
                    <h2>Belum ada riwayat chat</h2>
                    <p>Pilih produk, lalu tekan “Pesan toko” untuk terhubung langsung dengan penjualnya.</p>
                    <a class="market-button market-button-dark" href="{{ route('home') }}">Cari produk</a>
                @endif
            </section>
        @else
            <section class="conversation-list" aria-label="Daftar percakapan">
                @foreach ($conversations as $conversation)
                    @php
                        $otherUser = $conversation->buyer_id === $user->id ? $conversation->seller : $conversation->buyer;
                    @endphp
                    <article class="conversation-card">
                        <a class="conversation-card-link" href="{{ route('chats.show', $conversation, absolute: false) }}">
                            <span class="conversation-avatar" aria-hidden="true">{{ mb_substr($otherUser->sellerProfile?->nama_toko ?? $otherUser->name, 0, 1) }}</span>
                            <span class="conversation-main">
                                <strong>{{ $otherUser->sellerProfile?->nama_toko ?? $otherUser->name }}</strong>
                                <span class="conversation-product">{{ $conversation->product->nama }}</span>
                                <span class="conversation-preview">
                                    @if ($conversation->isBlocked())
                                        Chat diblokir
                                    @else
                                        {{ $conversation->latestMessage?->body ?? 'Mulai percakapan tentang produk ini.' }}
                                    @endif
                                </span>
                            </span>
                            <span class="conversation-date">{{ ($conversation->latestMessage?->created_at ?? $conversation->updated_at)->format('d M') }}</span>
                        </a>
                        <div class="conversation-actions">
                            @if ($showHidden)
                                <form method="POST" action="{{ route('chats.unhide', $conversation, absolute: false) }}">
                                    @csrf
                                    <button type="submit">Tampilkan</button>
                                </form>
                            @else
                                <form method="POST" action="{{ route('chats.hide', $conversation, absolute: false) }}">
                                    @csrf
                                    <button type="submit">Sembunyikan</button>
                                </form>
                            @endif
                            <a href="{{ route('chats.show', $conversation, absolute: false) }}">Buka chat</a>
                        </div>
                    </article>
                @endforeach
            </section>
        @endif
    </div>
@endsection
