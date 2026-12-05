@extends('layouts.marketplace')

@section('title', 'Chat — Reloop')

@section('content')
    <div class="chat-page" id="top">
        <a class="chat-back-link" href="{{ route('home', absolute: false) }}">
            <span class="chat-back-icon" aria-hidden="true">←</span>
            <span>Kembali ke beranda</span>
        </a>
        <header class="chat-page-heading">
            <h1>Pesan toko</h1>
            <p>Hubungi penjual langsung dari produk yang ingin kamu beli atau tawar.</p>
        </header>

        @if (session('success'))
            <p class="chat-notice" role="status">{{ session('success') }}</p>
        @endif

        <section class="chat-inbox-panel" aria-label="Daftar dan filter percakapan">
            <div class="chat-inbox-toolbar">
                <form class="chat-search" method="GET" action="{{ route('chats.index', absolute: false) }}" role="search">
                    @if ($showHidden)
                        <input type="hidden" name="hidden" value="1">
                    @endif
                    <label class="sr-only" for="conversation-search">Cari isi pesan</label>
                    <span class="chat-search-icon" aria-hidden="true">⌕</span>
                    <input id="conversation-search" type="search" name="q" value="{{ $searchTerm }}" placeholder="Cari isi pesan..." autocomplete="off">
                    <button type="submit">Cari</button>
                </form>

                <nav class="chat-filters" aria-label="Filter riwayat chat">
                    <a href="{{ route('chats.index', absolute: false) }}" aria-label="Riwayat chat" title="Riwayat chat" @if (! $showHidden) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M5 5.5h14a2 2 0 0 1 2 2v8a2 2 0 0 1-2 2h-7l-5 3v-3H5a2 2 0 0 1-2-2v-8a2 2 0 0 1 2-2Z" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/><path d="M7.5 10h9m-9 4h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                    </a>
                    <a href="{{ route('chats.index', ['hidden' => 1], absolute: false) }}" aria-label="Disembunyikan" title="Disembunyikan" @if ($showHidden) aria-current="page" @endif>
                        <svg viewBox="0 0 24 24" fill="none" aria-hidden="true"><path d="M4 5h16l1.5 4H2.5L4 5Z" stroke="currentColor" stroke-width="1.7" stroke-linejoin="round"/><path d="M4 9v10h16V9m-11 4h6" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round"/></svg>
                    </a>
                </nav>
            </div>

            @if ($conversations->isEmpty())
                <section class="chat-empty">
                    <span aria-hidden="true">✉</span>
                    @if ($searchTerm !== '')
                        <h2>Pesan tidak ditemukan</h2>
                        <p>Tidak ada isi pesan yang cocok dengan pencarianmu.</p>
                        <a class="market-button market-button-dark" href="{{ route('chats.index', $showHidden ? ['hidden' => 1] : [], absolute: false) }}">Hapus pencarian</a>
                    @elseif ($showHidden)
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
        </section>
    </div>
@endsection
