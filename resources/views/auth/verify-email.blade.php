<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Verifikasi Email — Reloop</title><link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet"></head>
<body class="bg-light"><main class="container min-vh-100 d-flex align-items-center justify-content-center py-5"><section class="card border-0 shadow-sm rounded-4" style="max-width:520px;width:100%"><div class="card-body p-4 p-md-5 text-center"><div class="rounded-circle bg-success-subtle text-success fs-1 mx-auto mb-3" style="width:76px;height:76px">✉</div><div class="text-success fw-bold small">RELOOP · SATU LANGKAH LAGI</div><h1 class="h3 fw-bold mt-2">Cek email kamu</h1><p class="text-secondary">Kami mengirim tautan verifikasi ke <strong>{{ auth()->user()->email }}</strong>. Buka email tersebut dan klik tautannya sebelum mulai membeli atau menjual barang.</p>
@if(session('status'))<div class="alert alert-success small">{{ session('status') }}</div>@endif
@if(session('error'))<div class="alert alert-danger small">{{ session('error') }}</div>@endif
<form method="POST" action="{{ route('verification.send') }}">@csrf<button class="btn btn-success w-100 rounded-3">Kirim ulang tautan verifikasi</button></form>
<form method="POST" action="{{ route('logout') }}" class="mt-3">@csrf<button class="btn btn-link text-secondary text-decoration-none">Keluar dari akun</button></form>
</div></section></main></body></html>
