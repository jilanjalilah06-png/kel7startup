<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Pilih Lokasi Penjual</title>

    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
    >

    <style>
        body {
            font-family: Arial, sans-serif;
            padding: 20px;
        }

        #map {
            height: 450px;
            width: 100%;
            border-radius: 12px;
        }

        input {
            width: 100%;
            padding: 10px;
            margin: 8px 0 16px;
            box-sizing: border-box;
        }
    </style>
</head>
<body>

    <h2>Pilih Lokasi Penjual</h2>
    <p>Klik peta untuk menentukan lokasi barang atau titik COD.</p>

    <div id="map"></div>

    <label>Latitude</label>
    <input type="text" id="latitude" readonly>

    <label>Longitude</label>
    <input type="text" id="longitude" readonly>

    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>

    <script>
        // Titik awal peta: Bandung
        const map = L.map('map').setView(
            [-6.9175, 107.6191], 13
        );

        // Memuat peta OpenStreetMap
        L.tileLayer(
            'https://tile.openstreetmap.org/{z}/{x}/{y}.png',
            {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }
        ).addTo(map);

        let marker;

        // Klik peta untuk memasang atau memindahkan pin
        map.on('click', function (event) {
            const lat = event.latlng.lat;
            const lng = event.latlng.lng;

            if (marker) {
                marker.setLatLng(event.latlng);
            } else {
                marker = L.marker(event.latlng).addTo(map);
            }

            document.getElementById('latitude').value = lat;
            document.getElementById('longitude').value = lng;

            marker.bindPopup('Lokasi dipilih').openPopup();
        });
    </script>

</body>
</html>
