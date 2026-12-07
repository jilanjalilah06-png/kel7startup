@extends('layouts.marketplace')
@section('title', 'Checkout — Reloop')
@section('content')
<section class="marketplace-screen checkout-screen">
    <header class="welcome-panel checkout-hero">
        <div class="welcome-copy">
            <p class="welcome-eyebrow">CHECKOUT AMAN</p>
            <h1>Selesaikan pesananmu</h1>
            <p>Atur alamat, pilih pengiriman, lalu lanjutkan pembayaran melalui Midtrans.</p>
        </div>
        <span class="checkout-security-pill"><span aria-hidden="true">✓</span> Pembayaran aman</span>
    </header>

    @if ($errors->any())
        <div class="checkout-alert checkout-alert--error" role="alert">
            <strong>Pesanan belum dapat diproses.</strong>
            <ul>
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="checkout-layout">
        <div class="checkout-primary-column">
            <article class="checkout-card">
                <header class="checkout-card-heading">
                    <div>
                        <p class="checkout-step-label">01 · RINCIAN PRODUK</p>
                        <h2>Detail pesanan</h2>
                    </div>
                </header>

                <div class="checkout-product">
                    <img
                        src="{{ $product->foto ? asset('storage/'.$product->foto) : 'https://placehold.co/160x160/f1f5e9/48634a?text=Reloop' }}"
                        alt="{{ $product->nama }}"
                        class="checkout-product-image"
                    >
                    <div class="checkout-product-info">
                        <span class="checkout-product-category">{{ $product->kategori ?: 'Preloved pilihan' }}</span>
                        <h3>{{ $product->nama }}</h3>
                        <div class="checkout-product-price">
                            Rp{{ number_format($hargaSatuan, 0, ',', '.') }}
                            @if ($offer)
                                <span class="checkout-badge">Harga disepakati</span>
                            @endif
                        </div>
                        <p>Jumlah: {{ $qty }} barang</p>
                    </div>
                </div>

                <form method="POST" action="{{ route('chats.start', $product, absolute: false) }}" class="checkout-chat-form">
                    @csrf
                    <button class="checkout-text-action" type="submit">Tanya penjual tentang barang ini <span aria-hidden="true">→</span></button>
                </form>
            </article>

            <article class="checkout-card">
                <header class="checkout-card-heading checkout-card-heading--spread">
                    <div>
                        <p class="checkout-step-label">02 · TUJUAN PENGIRIMAN</p>
                        <h2>Alamat pengiriman</h2>
                        <p class="checkout-card-description">Simpan dan gunakan kembali alamat pengirimanmu.</p>
                    </div>
                    <span class="checkout-count-badge">{{ $addresses->count() }} alamat</span>
                </header>

                @if ($addresses->isNotEmpty())
                    <form method="GET" action="{{ route('pembeli.checkout', $product) }}" class="checkout-address-list" id="address-select-form">
                        @if ($offer)
                            <input type="hidden" name="offer_id" value="{{ $offer->id }}">
                        @endif
                        <input type="hidden" name="qty" value="{{ $qty }}">
                        <input type="hidden" name="voucher_code" value="{{ old('voucher_code', $voucherCode) }}">
                        @foreach ($addresses as $address)
                            <label class="checkout-address-choice">
                                <input
                                    class="checkout-radio"
                                    type="radio"
                                    name="address_id"
                                    value="{{ $address->id }}"
                                    @checked($selectedAddress?->id === $address->id)
                                    onchange="this.form.submit()"
                                >
                                <span class="checkout-address-copy">
                                    <span class="checkout-address-title">
                                        {{ $address->label }}
                                        @if ($address->is_default)
                                            <span class="checkout-badge checkout-badge--soft">Utama</span>
                                        @endif
                                    </span>
                                    <span>{{ $address->nama_penerima }} · {{ $address->telepon_penerima }}</span>
                                    <span class="checkout-address-muted">{{ $address->alamat }}, {{ $address->kota }}, {{ $address->provinsi }} {{ $address->kode_pos }}</span>
                                </span>
                            </label>
                        @endforeach
                    </form>

                    <div class="checkout-address-management">
                        @foreach ($addresses as $address)
                            <details class="checkout-details">
                                <summary>Kelola alamat: {{ $address->label }}</summary>
                                <form method="POST" action="{{ route('pembeli.alamat.update', [$product, $address]) }}" class="checkout-form-grid">
                                    @csrf
                                    @method('PUT')
                                    <label class="checkout-field checkout-field--half">
                                        <span>Label alamat</span>
                                        <input name="label" value="{{ $address->label }}" class="checkout-input" maxlength="40" required>
                                    </label>
                                    <label class="checkout-field checkout-field--half">
                                        <span>Nama penerima</span>
                                        <input name="nama_penerima" value="{{ $address->nama_penerima }}" class="checkout-input" maxlength="120" required>
                                    </label>
                                    <label class="checkout-field checkout-field--half">
                                        <span>Nomor HP</span>
                                        <input name="telepon_penerima" value="{{ $address->telepon_penerima }}" class="checkout-input" maxlength="30" required>
                                    </label>
                                    <label class="checkout-field checkout-field--full">
                                        <span>Alamat lengkap</span>
                                        <textarea name="alamat" class="checkout-input" rows="2" minlength="10" maxlength="2000" required>{{ $address->alamat }}</textarea>
                                    </label>
                                    <label class="checkout-field checkout-field--third">
                                        <span>Kota/Kabupaten</span>
                                        <input name="kota" value="{{ $address->kota }}" class="checkout-input" maxlength="100" required>
                                    </label>
                                    <label class="checkout-field checkout-field--third">
                                        <span>Provinsi</span>
                                        <input name="provinsi" value="{{ $address->provinsi }}" class="checkout-input" maxlength="100" required>
                                    </label>
                                    <label class="checkout-field checkout-field--third">
                                        <span>Kode pos</span>
                                        <input name="kode_pos" value="{{ $address->kode_pos }}" class="checkout-input" maxlength="10" required>
                                    </label>
                                    <input type="hidden" name="latitude" value="{{ $address->latitude }}">
                                    <input type="hidden" name="longitude" value="{{ $address->longitude }}">
                                    <label class="checkout-checkbox-field checkout-field--full">
                                        <input type="checkbox" name="is_default" value="1" @checked($address->is_default)>
                                        <span>Jadikan alamat utama</span>
                                    </label>
                                    <div class="checkout-field--full">
                                        <button class="checkout-button checkout-button--secondary" type="submit">Simpan perubahan</button>
                                    </div>
                                </form>
                                <div class="checkout-address-actions">
                                    @unless ($address->is_default)
                                        <form method="POST" action="{{ route('pembeli.alamat.default', [$product, $address]) }}">
                                            @csrf
                                            @method('PATCH')
                                            <button class="checkout-button checkout-button--outline" type="submit">Jadikan utama</button>
                                        </form>
                                    @endunless
                                    <form method="POST" action="{{ route('pembeli.alamat.destroy', [$product, $address]) }}" onsubmit="return confirm('Hapus alamat ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button class="checkout-button checkout-button--danger" type="submit">Hapus</button>
                                    </form>
                                </div>
                            </details>
                        @endforeach
                    </div>
                @else
                    <div class="checkout-alert checkout-alert--info">Tambahkan alamat lengkap dan kode pos agar pilihan kurir dapat dihitung.</div>
                @endif

                <details class="checkout-details checkout-details--new" @if ($addresses->isEmpty()) open @endif>
                    <summary>Tambah alamat baru</summary>
                    <form method="POST" action="{{ route('pembeli.alamat.store', $product) }}" class="checkout-form-grid">
                        @csrf
                        <label class="checkout-field checkout-field--half">
                            <span>Label alamat</span>
                            <input name="label" value="{{ old('label', 'Rumah') }}" class="checkout-input" maxlength="40" required>
                        </label>
                        <label class="checkout-field checkout-field--half">
                            <span>Nama penerima</span>
                            <input name="nama_penerima" value="{{ old('nama_penerima', auth()->user()->name) }}" class="checkout-input" maxlength="120" required>
                        </label>
                        <label class="checkout-field checkout-field--half">
                            <span>Nomor HP penerima</span>
                            <input name="telepon_penerima" value="{{ old('telepon_penerima') }}" class="checkout-input" maxlength="30" placeholder="08xxxxxxxxxx" required>
                        </label>
                        <label class="checkout-field checkout-field--full">
                            <span>Alamat lengkap</span>
                            <textarea name="alamat" id="new-address-line" class="checkout-input" rows="2" minlength="10" maxlength="2000" placeholder="Nama jalan, nomor rumah, kelurahan, kecamatan" required>{{ old('alamat') }}</textarea>
                        </label>
                        <label class="checkout-field checkout-field--third">
                            <span>Kota/Kabupaten</span>
                            <input name="kota" id="new-address-city" value="{{ old('kota') }}" class="checkout-input" maxlength="100" required>
                        </label>
                        <label class="checkout-field checkout-field--third">
                            <span>Provinsi</span>
                            <input name="provinsi" id="new-address-province" value="{{ old('provinsi') }}" class="checkout-input" maxlength="100" required>
                        </label>
                        <label class="checkout-field checkout-field--third">
                            <span>Kode pos</span>
                            <input name="kode_pos" id="new-address-postal-code" value="{{ old('kode_pos') }}" class="checkout-input" maxlength="10" required>
                        </label>
                        <div class="checkout-field checkout-field--full">
                            <div id="new-address-map" class="checkout-map">
                                @if (config('services.google_maps.key'))
                                    Peta alamat dan pencarian Google Maps
                                @else
                                    Pencarian peta tersedia setelah Google Maps dikonfigurasi.
                                @endif
                            </div>
                        </div>
                        <input type="hidden" name="latitude" id="new-address-latitude" value="{{ old('latitude') }}">
                        <input type="hidden" name="longitude" id="new-address-longitude" value="{{ old('longitude') }}">
                        <label class="checkout-checkbox-field checkout-field--full">
                            <input type="checkbox" name="is_default" value="1" id="new-address-default">
                            <span>Jadikan alamat utama</span>
                        </label>
                        <div class="checkout-field--full">
                            <button class="checkout-button checkout-button--secondary" type="submit">Simpan alamat</button>
                        </div>
                    </form>
                </details>
            </article>

            <form method="POST" action="{{ route('pembeli.checkout.store', $product) }}" class="checkout-order-form" id="checkout-form">
                @csrf
                <input type="hidden" name="qty" value="{{ $qty }}">
                <input type="hidden" name="address_id" value="{{ $selectedAddress?->id }}">
                @if ($offer)
                    <input type="hidden" name="offer_id" value="{{ $offer->id }}">
                @endif
                <input type="hidden" name="voucher_code" value="{{ old('voucher_code', $voucherCode) }}">
                <input type="hidden" name="payment_method" value="midtrans">

                <article class="checkout-card">
                    <header class="checkout-card-heading">
                        <div>
                            <p class="checkout-step-label">03 · PENGIRIMAN & PEMBAYARAN</p>
                            <h2>Opsi pengiriman</h2>
                            <p class="checkout-card-description">Tarif dihitung langsung dari Biteship berdasarkan kode pos toko dan tujuan.</p>
                        </div>
                    </header>

                    @if ($shippingError)
                        <div class="checkout-alert checkout-alert--warning" role="status">{{ $shippingError }}</div>
                    @elseif (! $selectedAddress)
                        <div class="checkout-alert checkout-alert--info">Pilih atau tambahkan alamat untuk melihat tarif pengiriman.</div>
                    @elseif (empty($rates))
                        <div class="checkout-alert checkout-alert--warning">Belum ada kurir yang tersedia untuk alamat ini.</div>
                    @else
                        <div class="checkout-option-list">
                            @foreach ($rates as $rate)
                                @php($choice = $rate['company'].'|'.$rate['service_code'])
                                <label class="checkout-shipping-choice">
                                    <input
                                        type="radio"
                                        class="checkout-radio"
                                        name="shipping_choice"
                                        value="{{ $choice }}"
                                        data-price="{{ $rate['price'] }}"
                                        @checked($selectedRateChoice === $choice)
                                        required
                                    >
                                    <span class="checkout-shipping-copy">
                                        <strong>{{ $rate['courier_name'] }} · {{ $rate['service_name'] }}</strong>
                                        @if ($rate['duration'] !== '')
                                            <small>Estimasi {{ $rate['duration'] }}</small>
                                        @endif
                                        @if ($rate['description'] !== '')
                                            <small>{{ $rate['description'] }}</small>
                                        @endif
                                    </span>
                                    <strong class="checkout-shipping-price">Rp{{ number_format($rate['price'], 0, ',', '.') }}</strong>
                                </label>
                            @endforeach
                        </div>
                    @endif

                    <div class="checkout-payment-block">
                        <h2>Metode pembayaran</h2>
                        <label class="checkout-payment-choice">
                            <input type="radio" class="checkout-radio" checked disabled>
                            <span>
                                <strong>Midtrans</strong>
                                <small>Pilih transfer bank, kartu, QRIS, atau e-wallet pada halaman pembayaran Midtrans.</small>
                            </span>
                            <span class="checkout-payment-mark" aria-hidden="true">✓</span>
                        </label>
                        @if (! $midtrans->isConfigured())
                            <div class="checkout-alert checkout-alert--warning">Pembayaran belum tersedia karena konfigurasi Midtrans Sandbox belum lengkap.</div>
                        @endif
                    </div>

                    @if (auth()->user()->hasVerifiedEmail())
                        <button
                            class="checkout-button checkout-button--primary checkout-submit"
                            type="submit"
                            @disabled(! $selectedAddress || empty($rates) || ! $midtrans->isConfigured())
                        >
                            Lanjutkan ke pembayaran <span aria-hidden="true">→</span>
                        </button>
                    @else
                        <a class="checkout-button checkout-button--primary checkout-submit" href="{{ route('verification.notice') }}">
                            Verifikasi email untuk memesan <span aria-hidden="true">→</span>
                        </a>
                    @endif
                </article>
            </form>
        </div>

        <aside class="checkout-summary-column">
            <article class="checkout-card checkout-summary-card">
                <header class="checkout-card-heading">
                    <div>
                        <p class="checkout-step-label">RINGKASAN</p>
                        <h2>Rincian pembayaran</h2>
                    </div>
                </header>

                <section class="checkout-voucher">
                    <h3>Voucher</h3>
                    <form method="GET" action="{{ route('pembeli.checkout', $product) }}" class="checkout-voucher-form">
                        @if ($selectedAddress)
                            <input type="hidden" name="address_id" value="{{ $selectedAddress->id }}">
                        @endif
                        @if ($offer)
                            <input type="hidden" name="offer_id" value="{{ $offer->id }}">
                        @endif
                        <input type="hidden" name="qty" value="{{ $qty }}">
                        <input type="text" name="voucher_code" value="{{ old('voucher_code', $voucherCode) }}" class="checkout-input" placeholder="Masukkan kode voucher" aria-label="Kode voucher">
                        <button class="checkout-button checkout-button--outline" type="submit">Gunakan</button>
                    </form>
                    @if ($voucherError)
                        <p class="checkout-voucher-message checkout-voucher-message--error">{{ $voucherError }}</p>
                    @elseif ($voucher)
                        <p class="checkout-voucher-message">Voucher {{ $voucher->code }} berhasil digunakan.</p>
                    @endif
                </section>

                <div class="checkout-summary-lines">
                    <div class="checkout-summary-row">
                        <span>Total produk ({{ $qty }} barang)</span>
                        <strong>Rp{{ number_format($subtotal, 0, ',', '.') }}</strong>
                    </div>
                    <div class="checkout-summary-row">
                        <span>Diskon voucher</span>
                        <strong class="checkout-discount">− Rp{{ number_format($discount, 0, ',', '.') }}</strong>
                    </div>
                    <div class="checkout-summary-row">
                        <span>Ongkos kirim</span>
                        <strong id="shipping-amount">
                            {{ $selectedRate ? 'Rp'.number_format($ongkir, 0, ',', '.') : 'Pilih opsi pengiriman' }}
                        </strong>
                    </div>
                </div>

                <div class="checkout-summary-total">
                    <span>Total pembayaran</span>
                    <strong id="order-total">
                        {{ $selectedRate ? 'Rp'.number_format($total, 0, ',', '.') : 'Menunggu tarif' }}
                    </strong>
                </div>
                <p class="checkout-payment-note">Pembayaran baru dianggap berhasil setelah dikonfirmasi oleh Midtrans.</p>
            </article>
        </aside>
    </div>
</section>

<script>
document.querySelectorAll('.checkout-shipping-choice input').forEach((choice) => {
    choice.addEventListener('change', () => {
        const shipping = Number(choice.dataset.price || 0);
        const subtotal = {{ (int) round($subtotal) }};
        const discount = {{ (int) round($discount) }};
        const format = (amount) => 'Rp' + new Intl.NumberFormat('id-ID').format(amount);
        document.getElementById('shipping-amount').textContent = format(shipping);
        document.getElementById('order-total').textContent = format(subtotal + shipping - discount);
    });
});
</script>

@if (config('services.google_maps.key'))
    <script>
        function initReloopAddressMap() {
            const mapElement = document.getElementById('new-address-map');
            const addressInput = document.getElementById('new-address-line');
            if (!mapElement || !addressInput) {
                return;
            }

            mapElement.innerHTML = '';
            const map = new google.maps.Map(mapElement, {
                center: { lat: -2.5, lng: 118 },
                zoom: 4,
                mapTypeControl: false,
                streetViewControl: false,
            });
            const autocomplete = new google.maps.places.Autocomplete(addressInput, {
                fields: ['address_components', 'formatted_address', 'geometry'],
                componentRestrictions: { country: 'id' },
            });
            autocomplete.bindTo('bounds', map);
            let marker;

            autocomplete.addListener('place_changed', () => {
                const place = autocomplete.getPlace();
                if (!place.geometry) {
                    return;
                }

                const location = place.geometry.location;
                map.setCenter(location);
                map.setZoom(16);
                if (marker) {
                    marker.setMap(null);
                }
                marker = new google.maps.Marker({ map, position: location });
                document.getElementById('new-address-latitude').value = location.lat();
                document.getElementById('new-address-longitude').value = location.lng();
                if (place.formatted_address) {
                    addressInput.value = place.formatted_address;
                }

                const component = (type) => place.address_components.find((item) => item.types.includes(type))?.long_name || '';
                document.getElementById('new-address-city').value =
                    component('administrative_area_level_2') || component('locality');
                document.getElementById('new-address-province').value = component('administrative_area_level_1');
                document.getElementById('new-address-postal-code').value = component('postal_code');
            });
        }
    </script>
    <script src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&libraries=places&callback=initReloopAddressMap" async defer></script>
@endif
@endsection
