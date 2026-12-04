@extends('layouts.marketplace')

@section('title', 'Reloop Assistant — Teman belanja hemat')

@section('content')
    <section class="assistant-page" aria-labelledby="assistant-title">
        <a class="chat-back-link" href="{{ route('home') }}">← Kembali ke beranda</a>
        <header class="assistant-heading">
            <p class="marketplace-kicker">TEMAN BELANJA DAN JUALANMU</p>
            <h1 id="assistant-title">Reloop Assistant <span aria-hidden="true">✦</span></h1>
            <p>Tanya tentang Reloop, cari inspirasi barang, atau minta ide menata kamar dengan hemat.</p>
        </header>

        <section class="assistant-chat" aria-label="Percakapan dengan Reloop Assistant">
            <div class="assistant-messages" data-assistant-messages aria-live="polite" aria-relevant="additions">
                <article class="assistant-message assistant-message-bot">
                    <span aria-hidden="true">✦</span>
                    <p>Hai! Aku Reloop Assistant. Ada yang bisa kubantu hari ini?</p>
                </article>
            </div>
            <form class="assistant-form" action="{{ route('assistant.respond') }}" method="POST" data-assistant-form>
                @csrf
                <label class="sr-only" for="assistant-message">Tulis pertanyaan</label>
                <textarea id="assistant-message" name="message" rows="1" maxlength="1000" placeholder="Contoh: bantu cari ide kamar nyaman dengan budget hemat..." required data-assistant-input></textarea>
                <button type="submit" aria-label="Kirim pesan" data-assistant-submit>
                    <span aria-hidden="true">↑</span>
                </button>
            </form>
            <p class="assistant-disclaimer">Jawaban dibuat oleh AI. Periksa kembali detail produk dan harga di halaman barang.</p>
        </section>
    </section>
@endsection
