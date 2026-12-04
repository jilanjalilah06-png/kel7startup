@php($product = $product ?? null)
<form class="seller-product-form" method="POST" enctype="multipart/form-data"
    action="{{ $product ? route('penjual.products.update', $product) : route('penjual.products.store') }}">
    @csrf
    @if ($product)
        @method('PATCH')
    @endif

    <div class="seller-product-form-grid">
        <div class="seller-form-field seller-form-field-wide">
            <label for="product-name">Nama produk <span aria-hidden="true">*</span></label>
            <input id="product-name" name="nama" value="{{ old('nama', $product?->nama) }}" required maxlength="150">
            @error('nama')<small class="seller-form-error">{{ $message }}</small>@enderror
        </div>
        <div class="seller-form-field">
            <label for="product-price">Harga (Rp) <span aria-hidden="true">*</span></label>
            <input id="product-price" type="number" name="harga" value="{{ old('harga', $product?->harga) }}" min="1000" required>
            @error('harga')<small class="seller-form-error">{{ $message }}</small>@enderror
        </div>
        <div class="seller-form-field">
            <label for="product-weight">Berat (gram) <span aria-hidden="true">*</span></label>
            <input id="product-weight" type="number" name="berat" value="{{ old('berat', $product?->berat ?? 500) }}" min="100" required>
            @error('berat')<small class="seller-form-error">{{ $message }}</small>@enderror
        </div>
        @if (! $product)
            <div class="seller-form-field">
                <label for="product-stock">Stok awal <span aria-hidden="true">*</span></label>
                <input id="product-stock" type="number" name="stok" value="{{ old('stok', 0) }}" min="0" required>
                @error('stok')<small class="seller-form-error">{{ $message }}</small>@enderror
            </div>
        @endif
        <div class="seller-form-field">
            <label for="product-category">Kategori</label>
            <input id="product-category" name="kategori" value="{{ old('kategori', $product?->kategori) }}" maxlength="50" placeholder="Contoh: Furniture">
            @error('kategori')<small class="seller-form-error">{{ $message }}</small>@enderror
        </div>
        <div class="seller-form-field seller-form-field-wide">
            <label for="product-description">Deskripsi</label>
            <textarea id="product-description" name="deskripsi" rows="4" placeholder="Ceritakan kondisi dan detail barang">{{ old('deskripsi', $product?->deskripsi) }}</textarea>
            @error('deskripsi')<small class="seller-form-error">{{ $message }}</small>@enderror
        </div>
        <div class="seller-form-field seller-form-field-wide">
            <label for="product-photo">Foto produk <span class="seller-field-hint">(JPG/PNG, maksimal 2 MB)</span></label>
            @if ($product?->foto)
                <img class="seller-current-product-image" src="{{ asset('storage/'.$product->foto) }}" alt="Foto {{ $product->nama }}">
            @endif
            <input id="product-photo" type="file" name="foto" accept="image/jpeg,image/png">
            @error('foto')<small class="seller-form-error">{{ $message }}</small>@enderror
        </div>
    </div>

    @if ($product)
        <p class="seller-resubmission-note">Setelah perubahan disimpan, produk akan dikirim ulang untuk persetujuan admin.</p>
    @endif
    <button class="seller-submit-button w-100 mt-3" type="submit">
        {{ $product ? 'Simpan & kirim untuk persetujuan' : 'Kirim produk untuk persetujuan' }}
        <span aria-hidden="true">→</span>
    </button>
</form>
