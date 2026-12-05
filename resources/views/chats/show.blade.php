@extends('layouts.marketplace')

@section('title', 'Chat dengan '.($conversation->buyer_id === $user->id ? ($conversation->seller->sellerProfile?->nama_toko ?? $conversation->seller->name) : $conversation->buyer->name).' — Reloop')

@section('content')
    @php
        $otherUser = $conversation->buyer_id === $user->id ? $conversation->seller : $conversation->buyer;
    @endphp
    <div class="chat-page chat-thread-page" id="top">
        <a class="chat-back-link" href="{{ route('chats.index', absolute: false) }}">
            <span class="chat-back-icon" aria-hidden="true">←</span>
            <span>Riwayat chat</span>
        </a>
        <section class="chat-thread">
            <header class="chat-thread-header">
                <span class="conversation-avatar" aria-hidden="true">{{ mb_substr($otherUser->sellerProfile?->nama_toko ?? $otherUser->name, 0, 1) }}</span>
                <div>
                    <h1>{{ $otherUser->sellerProfile?->nama_toko ?? $otherUser->name }}</h1>
                    <a href="{{ route('produk.show', $conversation->product) }}">{{ $conversation->product->nama }} · Rp{{ number_format($conversation->product->harga, 0, ',', '.') }}</a>
                </div>
                <div class="chat-thread-actions">
                    @if ($isHiddenForMe)
                        <form method="POST" action="{{ route('chats.unhide', $conversation, absolute: false) }}">
                            @csrf
                            <button type="submit">Tampilkan chat</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('chats.hide', $conversation, absolute: false) }}">
                            @csrf
                            <button type="submit">Sembunyikan</button>
                        </form>
                    @endif
                    @if ($isBlockedByMe)
                        <form method="POST" action="{{ route('chats.unblock', $conversation, absolute: false) }}">
                            @csrf
                            <button type="submit">Buka blokir</button>
                        </form>
                    @else
                        <form method="POST" action="{{ route('chats.block', $conversation, absolute: false) }}">
                            @csrf
                            <button type="submit">Blokir</button>
                        </form>
                    @endif
                </div>
            </header>

            @if (session('success'))
                <p class="chat-notice" role="status">{{ session('success') }}</p>
            @endif
            @if (session('error'))
                <p class="chat-notice chat-notice-error" role="alert">{{ session('error') }}</p>
            @endif

            <div class="chat-messages" aria-live="polite">
                @forelse ($conversation->messages as $message)
                    <article class="chat-bubble {{ $message->sender_id === $user->id ? 'chat-bubble-mine' : 'chat-bubble-theirs' }}" @if ($loop->last) id="latest-message" @endif>
                        <p>{{ $message->body }}</p>
                        <time datetime="{{ $message->created_at->toIso8601String() }}">{{ $message->created_at->format('H:i') }}</time>
                    </article>
                @empty
                    <p class="chat-first-message">Mulai obrolan dengan menyapa {{ $otherUser->sellerProfile?->nama_toko ?? $otherUser->name }}.</p>
                @endforelse
            </div>

            @if ($isBlocked)
                <p class="chat-blocked-notice" role="status">
                    @if ($isBlockedByMe)
                        Kamu memblokir chat ini. Batalkan blokir untuk mengirim pesan lagi.
                    @else
                        Pengguna ini memblokir chat. Riwayat pesan tetap dapat dilihat, tetapi pesan baru tidak bisa dikirim.
                    @endif
                </p>
            @else
                <form class="chat-compose" method="POST" action="{{ route('chats.store', $conversation, absolute: false) }}">
                    @csrf
                    <label class="sr-only" for="chat-body">Tulis pesan</label>
                    <textarea id="chat-body" name="body" rows="2" maxlength="2000" required placeholder="Tulis pesan..." aria-describedby="chat-validation">{{ old('body') }}</textarea>
                    <button type="submit">Kirim <span aria-hidden="true">↑</span></button>
                    <p id="chat-validation" class="chat-validation">@error('body'){{ $message }}@else Maksimal 2.000 karakter. @enderror</p>
                </form>
            @endif
        </section>
    </div>
@endsection
