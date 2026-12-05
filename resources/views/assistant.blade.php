@extends('layouts.marketplace')

@section('title', 'Reloop Assistant — Teman belanja hemat')

@section('content')
    <section class="assistant-page" aria-labelledby="assistant-title">
        <a class="chat-back-link" href="{{ route('home') }}">
            <span class="chat-back-icon" aria-hidden="true">←</span>
            <span>Kembali ke beranda</span>
        </a>
        <header class="assistant-heading">
            <p class="marketplace-kicker">TEMAN BELANJA DAN JUALANMU</p>
            <h1 id="assistant-title">Reloop Assistant <span aria-hidden="true">✦</span></h1>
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
                <label class="sr-only" for="assistant-message">Tulis pesan untuk Reloop Assistant</label>
                <div class="assistant-composer-card">
                    <textarea id="assistant-message" name="message" rows="2" maxlength="700" placeholder="Tanya tentang Reloop, cari inspirasi barang, atau minta ide menata kamar dengan hemat." required data-assistant-input></textarea>
                    <div class="assistant-composer-toolbar">
                        <details class="assistant-attachments">
                            <summary class="assistant-attach-toggle" aria-label="Tambah lampiran">
                                <span aria-hidden="true">+</span>
                                <span class="sr-only">Tambah foto, video, atau kamera</span>
                            </summary>
                            <div class="assistant-attachment-menu" role="group" aria-label="Pilihan lampiran, placeholder">
                                <button class="assistant-attachment-option" type="button" disabled>
                                    <span><span aria-hidden="true">▧</span> Foto</span>
                                    <small>Segera hadir</small>
                                </button>
                                <button class="assistant-attachment-option" type="button" disabled>
                                    <span><span aria-hidden="true">▷</span> Video</span>
                                    <small>Segera hadir</small>
                                </button>
                                <button class="assistant-attachment-option" type="button" disabled>
                                    <span><span aria-hidden="true">◉</span> Kamera</span>
                                    <small>Segera hadir</small>
                                </button>
                            </div>
                        </details>
                        <label class="sr-only" for="assistant-model">Pilih model AI</label>
                        <select class="assistant-model-select" id="assistant-model" data-assistant-model>
                            <option value="" selected>Model AI (placeholder)</option>
                            <option value="model-1">Model AI 1 (placeholder)</option>
                            <option value="model-2">Model AI 2 (placeholder)</option>
                        </select>
                    </div>
                </div>
                <button class="assistant-submit" type="submit" aria-label="Kirim pesan" data-assistant-submit>
                    <svg aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M22 2 11 13" />
                        <path d="m22 2-7 20-4-9-9-4 20-7Z" />
                    </svg>
                </button>
            </form>
            <p class="assistant-disclaimer">Jawaban dibuat oleh AI. Periksa kembali detail produk dan harga di halaman barang.</p>
        </section>
    </section>
@endsection
