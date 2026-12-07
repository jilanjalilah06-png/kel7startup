@extends('layouts.admin')

@section('title', 'Voucher — Admin Reloop')
@section('page-title', 'Voucher')

@section('content')
    <div class="marketplace-screen admin-voucher-page">
        <header class="welcome-panel">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">PROMOSI MARKETPLACE</p>
                <h1>Kelola voucher</h1>
                <p>Buat diskon yang bisa dipakai pembeli saat checkout.</p>
            </div>
        </header>

        @if (session('success'))
            <p class="admin-voucher-notice" role="status">{{ session('success') }}</p>
        @endif
        @if ($errors->any())
            <div class="marketplace-auth-notice is-error" role="alert">
                <ul class="mb-0">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        <section class="admin-voucher-panel" aria-labelledby="create-voucher-title">
            <h2 id="create-voucher-title">Tambah voucher</h2>
            <form method="POST" action="{{ route('admin.vouchers.store') }}">
                @csrf
                <div class="admin-voucher-grid">
                    <label class="admin-voucher-field">Kode voucher
                        <input name="code" value="{{ old('code') }}" maxlength="40" placeholder="HEMAT10" required>
                    </label>
                    <label class="admin-voucher-field">Jenis diskon
                        <select name="discount_type" required>
                            <option value="fixed" @selected(old('discount_type', 'fixed') === 'fixed')>Nominal rupiah</option>
                            <option value="percentage" @selected(old('discount_type') === 'percentage')>Persentase</option>
                        </select>
                    </label>
                    <label class="admin-voucher-field">Nilai diskon
                        <input type="number" name="discount_value" value="{{ old('discount_value') }}" min="1" step="1" required>
                    </label>
                    <label class="admin-voucher-field">Minimum belanja
                        <input type="number" name="min_subtotal" value="{{ old('min_subtotal', 0) }}" min="0" step="1" required>
                    </label>
                    <label class="admin-voucher-field">Batas diskon (opsional)
                        <input type="number" name="max_discount" value="{{ old('max_discount') }}" min="1" step="1">
                    </label>
                    <label class="admin-voucher-field">Batas penggunaan (opsional)
                        <input type="number" name="usage_limit" value="{{ old('usage_limit') }}" min="1" step="1">
                    </label>
                    <label class="admin-voucher-field">Mulai berlaku
                        <input type="datetime-local" name="starts_at" value="{{ old('starts_at') }}">
                    </label>
                    <label class="admin-voucher-field">Berakhir
                        <input type="datetime-local" name="expires_at" value="{{ old('expires_at') }}">
                    </label>
                </div>
                <label class="d-flex align-items-center gap-2 my-3">
                    <input type="checkbox" name="is_active" value="1" @checked(old('is_active', '1') === '1')>
                    <span>Voucher aktif</span>
                </label>
                <button class="admin-voucher-submit" type="submit">Simpan voucher</button>
            </form>
        </section>

        <section class="admin-voucher-panel" aria-labelledby="voucher-list-title">
            <h2 id="voucher-list-title">Daftar voucher</h2>
            <div class="admin-voucher-table-wrap">
                <table>
                <thead>
                    <tr>
                        <th>Kode</th>
                        <th>Diskon</th>
                        <th>Penggunaan</th>
                        <th>Status</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($vouchers as $voucher)
                        <tr>
                            <td>
                                <strong>{{ $voucher->code }}</strong>
                                <small class="d-block text-secondary">Min. Rp{{ number_format($voucher->min_subtotal, 0, ',', '.') }}</small>
                            </td>
                            <td>
                                {{ $voucher->discount_type === 'percentage' ? number_format($voucher->discount_value, 0). '%' : 'Rp'.number_format($voucher->discount_value, 0, ',', '.') }}
                                @if ($voucher->max_discount)
                                    <small class="d-block text-secondary">Maks. Rp{{ number_format($voucher->max_discount, 0, ',', '.') }}</small>
                                @endif
                            </td>
                            <td>{{ $voucher->used_count }} / {{ $voucher->usage_limit ?? '∞' }}</td>
                            <td>{{ $voucher->is_active ? 'Aktif' : 'Nonaktif' }}</td>
                            <td>
                                <div class="admin-voucher-actions">
                                    <details>
                                        <summary>Edit</summary>
                                        <form method="POST" action="{{ route('admin.vouchers.update', $voucher) }}" class="admin-voucher-edit">
                                            @csrf
                                            @method('PUT')
                                            <div class="admin-voucher-grid">
                                                <label class="admin-voucher-field">Kode voucher
                                                    <input name="code" value="{{ $voucher->code }}" maxlength="40" required>
                                                </label>
                                                <label class="admin-voucher-field">Jenis diskon
                                                    <select name="discount_type" required>
                                                        <option value="fixed" @selected($voucher->discount_type === 'fixed')>Nominal rupiah</option>
                                                        <option value="percentage" @selected($voucher->discount_type === 'percentage')>Persentase</option>
                                                    </select>
                                                </label>
                                                <label class="admin-voucher-field">Nilai diskon
                                                    <input type="number" name="discount_value" value="{{ $voucher->discount_value }}" min="1" step="1" required>
                                                </label>
                                                <label class="admin-voucher-field">Minimum belanja
                                                    <input type="number" name="min_subtotal" value="{{ $voucher->min_subtotal }}" min="0" step="1" required>
                                                </label>
                                                <label class="admin-voucher-field">Batas diskon
                                                    <input type="number" name="max_discount" value="{{ $voucher->max_discount }}" min="1" step="1">
                                                </label>
                                                <label class="admin-voucher-field">Batas penggunaan
                                                    <input type="number" name="usage_limit" value="{{ $voucher->usage_limit }}" min="1" step="1">
                                                </label>
                                                <label class="admin-voucher-field">Mulai berlaku
                                                    <input type="datetime-local" name="starts_at" value="{{ $voucher->starts_at?->format('Y-m-d\TH:i') }}">
                                                </label>
                                                <label class="admin-voucher-field">Berakhir
                                                    <input type="datetime-local" name="expires_at" value="{{ $voucher->expires_at?->format('Y-m-d\TH:i') }}">
                                                </label>
                                            </div>
                                            <label class="d-flex align-items-center gap-2 my-3">
                                                <input type="checkbox" name="is_active" value="1" @checked($voucher->is_active)>
                                                <span>Voucher aktif</span>
                                            </label>
                                            <button class="admin-voucher-submit" type="submit">Perbarui</button>
                                        </form>
                                    </details>
                                    <form method="POST" action="{{ route('admin.vouchers.destroy', $voucher) }}" onsubmit="return confirm('Hapus voucher {{ $voucher->code }}?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5">Belum ada voucher.</td></tr>
                    @endforelse
                </tbody>
                </table>
            </div>
            @if ($vouchers->hasPages())
                <div class="admin-user-pagination">{{ $vouchers->links() }}</div>
            @endif
        </section>
    </div>
@endsection
