@extends('layouts.marketplace')

@section('title', 'Profil toko — Reloop')

@section('content')
    <div class="marketplace-screen">
        <a class="chat-back-link" href="{{ route('penjual.dashboard') }}">← Beranda seller</a>
        <header class="welcome-panel seller-profile-welcome">
            <div class="welcome-copy">
                <p class="welcome-eyebrow">PENGATURAN TOKO</p>
                <h1>Profil seller</h1>
                <p>Informasi ini membantu pembeli mengenali tokomu.</p>
            </div>
            <span class="location-pill">{{ $profile->nama_toko }}</span>
        </header>

        @if (session('success'))
            <p class="order-notice" role="status">{{ session('success') }}</p>
        @endif

        <section class="seller-onboarding-card">
            <form class="seller-onboarding-form" method="POST" action="{{ route('penjual.profile.update') }}">
                @csrf
                @method('PUT')
                <div class="seller-form-grid">
                    <div class="seller-form-field">
                        <label for="seller-name">Nama toko <span aria-hidden="true">*</span></label>
                        <input id="seller-name" name="nama_toko" value="{{ old('nama_toko', $profile->nama_toko) }}" required maxlength="100">
                        @error('nama_toko')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="seller-phone">Nomor HP toko</label>
                        <input id="seller-phone" name="telepon" type="tel" value="{{ old('telepon', $profile->telepon) }}" maxlength="30" required>
                        @error('telepon')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="seller-form-field seller-form-field-wide">
                        <label for="seller-address">Alamat asal pengiriman</label>
                        <input id="seller-address" name="alamat" value="{{ old('alamat', $profile->alamat) }}" maxlength="255" autocomplete="street-address" required>
                        @error('alamat')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="seller-payout-method">Metode pencairan dana</label>
                        <select id="seller-payout-method" name="payout_method">
                            <option value="">Pilih metode</option>
                            <option value="bank" @selected(old('payout_method', $profile->payout_method) === 'bank')>Rekening bank</option>
                            <option value="e_wallet" @selected(old('payout_method', $profile->payout_method) === 'e_wallet')>E-wallet</option>
                        </select>
                        @error('payout_method')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="seller-bank">Nama bank / e-wallet</label>
                        <input id="seller-bank" name="bank" value="{{ old('bank', $profile->bank) }}" maxlength="100">
                        @error('bank')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="seller-account-number">Nomor rekening / e-wallet</label>
                        <input id="seller-account-number" name="no_rekening" value="{{ old('no_rekening', $profile->no_rekening) }}" maxlength="50" inputmode="numeric">
                        @error('no_rekening')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="seller-account-name">Nama pemilik rekening</label>
                        <input id="seller-account-name" name="atas_nama" value="{{ old('atas_nama', $profile->atas_nama) }}" maxlength="100" autocomplete="cc-name">
                        @error('atas_nama')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="seller-category">Kategori barang</label>
                        <select id="seller-category" name="kategori_barang">
                            <option value="">Pilih kategori</option>
                            @foreach (['Furniture', 'Elektronik', 'Fashion', 'Rumah Tangga', 'Perawatan', 'Stationery', 'Lainnya'] as $category)
                                <option value="{{ $category }}" @selected(old('kategori_barang', $profile->kategori_barang) === $category)>{{ $category }}</option>
                            @endforeach
                        </select>
                        @error('kategori_barang')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="seller-city">Kota / Kabupaten</label>
                        <input id="seller-city" name="kota" value="{{ old('kota', $profile->kota) }}" maxlength="100" autocomplete="address-level2" required>
                        @error('kota')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="seller-province">Provinsi</label>
                        <input id="seller-province" name="provinsi" value="{{ old('provinsi', $profile->provinsi) }}" maxlength="100" autocomplete="address-level1">
                        @error('provinsi')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                    <div class="seller-form-field">
                        <label for="seller-postcode">Kode pos</label>
                        <input id="seller-postcode" name="kode_pos" value="{{ old('kode_pos', $profile->kode_pos) }}" maxlength="10" autocomplete="postal-code">
                        @error('kode_pos')<small class="seller-form-error">{{ $message }}</small>@enderror
                    </div>
                </div>
                <input type="hidden" name="latitude" id="seller-latitude" value="{{ old('latitude', $profile->latitude) }}">
                <input type="hidden" name="longitude" id="seller-longitude" value="{{ old('longitude', $profile->longitude) }}">
                @error('latitude')<small class="seller-form-error">{{ $message }}</small>@enderror
                @error('longitude')<small class="seller-form-error">{{ $message }}</small>@enderror
                <div class="seller-location-picker">
                    <div class="seller-location-heading">
                        <div>
                            <strong>Titik lokasi toko</strong>
                            <p>Cari alamat, pilih hasil Google Maps, atau geser pin ke lokasi yang tepat.</p>
                        </div>
                        @if ($profile->latitude && $profile->longitude)
                            <a class="seller-location-link" href="https://www.google.com/maps/search/?api=1&amp;query={{ $profile->latitude }},{{ $profile->longitude }}" target="_blank" rel="noopener noreferrer">Lihat di Google Maps <span aria-hidden="true">↗</span></a>
                        @endif
                    </div>
                    <div id="seller-profile-map" class="seller-profile-map" role="region" aria-label="Peta lokasi toko">
                        @if (! config('services.google_maps.key'))
                            <div class="seller-map-fallback" role="status">
                                <span aria-hidden="true">⌖</span>
                                <p>Peta interaktif memerlukan <code>GOOGLE_MAPS_API_KEY</code> dengan Maps JavaScript API dan Places API aktif. Alamat tetap bisa disimpan secara manual.</p>
                            </div>
                        @endif
                    </div>
                </div>
                <div class="seller-form-footer">
                    <p>Akun login: <strong>{{ $user->email }}</strong></p>
                    <button class="seller-submit-button" type="submit">Simpan profil <span aria-hidden="true">→</span></button>
                </div>
            </form>
        </section>
    </div>
    @if (config('services.google_maps.key'))
        <script>
            window.initSellerProfileMap = function () {
                const mapElement = document.getElementById('seller-profile-map');
                const addressInput = document.getElementById('seller-address');
                const latitudeInput = document.getElementById('seller-latitude');
                const longitudeInput = document.getElementById('seller-longitude');
                const initialLatitude = Number(latitudeInput.value);
                const initialLongitude = Number(longitudeInput.value);
                const hasSavedLocation = Number.isFinite(initialLatitude)
                    && Number.isFinite(initialLongitude)
                    && latitudeInput.value !== ''
                    && longitudeInput.value !== '';
                const initialLocation = hasSavedLocation
                    ? { lat: initialLatitude, lng: initialLongitude }
                    : { lat: -2.5, lng: 118 };
                const map = new google.maps.Map(mapElement, {
                    center: initialLocation,
                    zoom: hasSavedLocation ? 15 : 4,
                    mapTypeControl: false,
                    streetViewControl: false,
                    fullscreenControl: true,
                });
                const autocomplete = new google.maps.places.Autocomplete(addressInput, {
                    fields: ['address_components', 'formatted_address', 'geometry'],
                    componentRestrictions: { country: 'id' },
                });
                autocomplete.bindTo('bounds', map);
                let marker = hasSavedLocation
                    ? new google.maps.Marker({ map, position: initialLocation, draggable: true })
                    : null;

                const saveCoordinates = (location) => {
                    latitudeInput.value = location.lat();
                    longitudeInput.value = location.lng();
                };

                const attachMarker = (location) => {
                    if (!marker) {
                        marker = new google.maps.Marker({ map, draggable: true });
                        marker.addListener('dragend', () => saveCoordinates(marker.getPosition()));
                    }

                    marker.setPosition(location);
                    marker.setMap(map);
                    saveCoordinates(location);
                };

                if (marker) {
                    marker.addListener('dragend', () => saveCoordinates(marker.getPosition()));
                }

                autocomplete.addListener('place_changed', () => {
                    const place = autocomplete.getPlace();
                    if (!place.geometry || !place.geometry.location) {
                        return;
                    }

                    const location = place.geometry.location;
                    map.setCenter(location);
                    map.setZoom(16);
                    attachMarker(location);

                    if (place.formatted_address) {
                        addressInput.value = place.formatted_address;
                    }

                    for (const component of place.address_components ?? []) {
                        if (component.types.includes('administrative_area_level_2')) {
                            document.getElementById('seller-city').value = component.long_name;
                        } else if (component.types.includes('administrative_area_level_1')) {
                            document.getElementById('seller-province').value = component.long_name;
                        } else if (component.types.includes('postal_code')) {
                            document.getElementById('seller-postcode').value = component.long_name;
                        }
                    }
                });

                map.addListener('click', (event) => {
                    if (event.latLng) {
                        attachMarker(event.latLng);
                    }
                });

                for (const fieldId of ['seller-address', 'seller-city', 'seller-province', 'seller-postcode']) {
                    document.getElementById(fieldId).addEventListener('input', () => {
                        latitudeInput.value = '';
                        longitudeInput.value = '';
                        if (marker) {
                            marker.setMap(null);
                            marker = null;
                        }
                    });
                }
            };
        </script>
        <script src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&amp;libraries=places&amp;callback=initSellerProfileMap" async defer></script>
    @endif
@endsection
