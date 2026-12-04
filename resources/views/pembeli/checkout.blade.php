@extends('layouts.reloop')
@section('title', 'Checkout — Reloop')
@section('content')
<section class="container py-4" style="max-width:1100px">
    <div class="mb-4">
        <span class="badge rounded-pill text-bg-success mb-2">LANGKAH TERAKHIR</span>
        <h1 class="fw-bold">Checkout barang pilihanmu</h1>
        <p class="text-secondary mb-0">Pastikan detail penerima dan alamat sudah benar sebelum membuat pesanan.</p>
    </div>
    <div class="row g-4">
        <div class="col-lg-7">
            <div class="card border-0 shadow-sm rounded-4 mb-4"><div class="card-body p-4">
                <h5 class="fw-bold mb-3">Ringkasan barang</h5>
                <div class="d-flex gap-3 align-items-center">
                    <img src="{{ $product->foto ? asset('storage/'.$product->foto) : 'https://placehold.co/160x160/f1f5e9/48634a?text=Reloop' }}" alt="{{ $product->nama }}" class="rounded-3" style="width:100px;height:100px;object-fit:cover">
                    <div class="flex-grow-1"><div class="text-secondary small">{{ $product->kategori ?: 'Preloved pilihan' }}</div><h6 class="fw-bold mb-1">{{ $product->nama }}</h6><div class="fw-semibold text-success">Rp{{ number_format($hargaSatuan, 0, ',', '.') }} @if($offer)<span class="badge text-bg-success">Harga disepakati</span>@endif</div><div class="small text-secondary">Jumlah: {{ $qty }} barang</div></div>
                </div>
                <form method="POST" action="{{ route('chats.start', $product, absolute: false) }}" class="mt-3">
                    @csrf
                    <button class="btn btn-outline-success btn-sm rounded-pill" type="submit">Tanya penjual tentang barang ini</button>
                </form>
            </div></div>
            <div class="card border-0 shadow-sm rounded-4"><div class="card-body p-4">
                <h5 class="fw-bold mb-1">Alamat pengiriman</h5><p class="text-secondary small">Cari alamat di peta jika Google Maps sudah dikonfigurasi, atau isi alamat secara manual.</p>
                <form method="POST" action="{{ route('pembeli.checkout.store', $product) }}" id="checkout-form">
                    @csrf <input type="hidden" name="qty" value="{{ $qty }}">@if($offer)<input type="hidden" name="offer_id" value="{{ $offer->id }}">@endif
                    <div class="row g-3">
                        <div class="col-md-6"><label class="form-label">Nama penerima</label><input name="nama_penerima" value="{{ old('nama_penerima', auth()->user()->name) }}" class="form-control" required maxlength="120">@error('nama_penerima')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6"><label class="form-label">Nomor HP penerima</label><input name="telepon_penerima" value="{{ old('telepon_penerima') }}" class="form-control" required placeholder="08xxxxxxxxxx" maxlength="30">@error('telepon_penerima')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                        <div class="col-12"><label class="form-label">Alamat lengkap</label><input type="text" name="alamat_kirim" id="alamat_kirim" value="{{ old('alamat_kirim') }}" class="form-control" required minlength="10" placeholder="Nama jalan, nomor rumah, kelurahan, kecamatan, kota, kode pos">@error('alamat_kirim')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                        <div class="col-12"><div id="address-map" class="rounded-3 bg-body-tertiary border d-flex align-items-center justify-content-center text-secondary" style="height:210px"><div class="text-center p-3"><div class="fs-2">📍</div><div class="fw-semibold">Peta alamat</div><small>Tambahkan GOOGLE_MAPS_API_KEY untuk mengaktifkan peta dan pencarian alamat.</small></div></div></div>
                        <input type="hidden" name="latitude_kirim" id="latitude_kirim" value="{{ old('latitude_kirim') }}"><input type="hidden" name="longitude_kirim" id="longitude_kirim" value="{{ old('longitude_kirim') }}">
                        <div class="col-md-6"><label class="form-label">Kurir</label><select name="kurir" class="form-select" required><option value="JNE" @selected(old('kurir')==='JNE')>JNE</option><option value="J&T" @selected(old('kurir')==='J&T')>J&T Express</option></select>@error('kurir')<div class="text-danger small">{{ $message }}</div>@enderror</div>
                        <div class="col-md-6"><label class="form-label">Layanan (opsional)</label><input name="layanan_kurir" value="{{ old('layanan_kurir') }}" class="form-control" placeholder="Contoh: REG / EZ"></div>
                    </div>
                    <div class="alert alert-warning small mt-3 mb-0"><strong>Catatan ongkir:</strong> saat ini nominal ongkir masih estimasi sementara Rp10.000. Tarif JNE/J&T real-time belum aktif sampai kredensial API kurir/aggregator ditambahkan.</div>
                    <button class="btn btn-success btn-lg w-100 rounded-3 mt-4">Buat pesanan <span aria-hidden="true">→</span></button>
                </form>
            </div></div>
        </div>
        <div class="col-lg-5"><div class="card border-0 shadow-sm rounded-4 sticky-top" style="top:20px"><div class="card-body p-4">
            <h5 class="fw-bold mb-3">Rincian pembayaran</h5>
            <div class="d-flex justify-content-between mb-2"><span class="text-secondary">Subtotal barang</span><span>Rp{{ number_format($hargaSatuan * $qty, 0, ',', '.') }}</span></div>
            <div class="d-flex justify-content-between mb-3"><span class="text-secondary">Estimasi ongkir</span><span>Rp{{ number_format($ongkir, 0, ',', '.') }}</span></div><hr>
            <div class="d-flex justify-content-between align-items-center"><span class="fw-bold">Total sementara</span><span class="fs-4 fw-bold text-success">Rp{{ number_format($hargaSatuan * $qty + $ongkir, 0, ',', '.') }}</span></div>
            <p class="small text-secondary mt-3 mb-0">Pembayaran pada project ini masih berupa simulasi. Hubungkan payment gateway sebelum digunakan untuk transaksi sungguhan.</p>
        </div></div></div>
    </div>
</section>
@if(config('services.google_maps.key'))
<script src="https://maps.googleapis.com/maps/api/js?key={{ config('services.google_maps.key') }}&libraries=places&callback=initReloopMap" async defer></script>
<script>
function initReloopMap(){
 const mapEl=document.getElementById('address-map'); if(!mapEl)return;
 mapEl.innerHTML='';
 const map=new google.maps.Map(mapEl,{center:{lat:-2.5,lng:118},zoom:4,mapTypeControl:false,streetViewControl:false});
 const input=document.getElementById('alamat_kirim'); const autocomplete=new google.maps.places.Autocomplete(input,{fields:['formatted_address','geometry'],componentRestrictions:{country:'id'}}); autocomplete.bindTo('bounds',map);
 let marker;
 autocomplete.addListener('place_changed',()=>{const place=autocomplete.getPlace(); if(!place.geometry)return; const loc=place.geometry.location; map.setCenter(loc);map.setZoom(16);if(marker)marker.setMap(null);marker=new google.maps.Marker({map,position:loc});document.getElementById('latitude_kirim').value=loc.lat();document.getElementById('longitude_kirim').value=loc.lng();if(place.formatted_address)input.value=place.formatted_address;});
 mapEl.style.display='block'; mapEl.style.height='260px';
}
</script>
@endif
@endsection
