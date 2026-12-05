@extends('layouts.marketplace')

@section('title', 'Notifikasi — Reloop')

@section('content')
    <div class="marketplace-screen notification-page">
        <header class="welcome-panel" aria-labelledby="notification-page-title">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">PEMBARUAN AKTIVITAS</p>
                <h1 id="notification-page-title">Notifikasi</h1>
                <p>Info terbaru tentang aktivitasmu di Reloop.</p>
            </div>
        </header>

        <section class="notification-page-card" aria-label="Daftar notifikasi">
            <span class="notification-empty-icon" aria-hidden="true">
                <svg viewBox="0 0 24 24" fill="none">
                    <path d="M18 8a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9ZM10 21h4" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"/>
                </svg>
            </span>
            <div>
                <h2>Belum ada notifikasi</h2>
                <p>Aktivitas terbaru akan muncul di sini.</p>
            </div>
        </section>
    </div>
@endsection
