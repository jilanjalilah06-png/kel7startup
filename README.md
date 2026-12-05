# Reloop

Reloop adalah aplikasi marketplace berbasis Laravel untuk jual-beli produk daur ulang dan ramah lingkungan. Aplikasi ini memiliki peran pembeli, penjual, dan admin.

## Persyaratan

Pastikan perangkat sudah memiliki:

- PHP 8.3 atau lebih baru
- Composer
- Node.js dan npm
- MySQL
- Ekstensi PHP yang dibutuhkan oleh Laravel

## Instalasi

Masuk ke folder proyek, lalu jalankan perintah berikut:

```bash
composer install
npm install
```

Salin konfigurasi lingkungan:

```bash
cp .env.example .env
```

Untuk Windows Command Prompt, gunakan:

```bat
copy .env.example .env
```

Setelah file `.env` dibuat, hasilkan application key:

```bash
php artisan key:generate
```

## Konfigurasi Database

Buat database MySQL baru, misalnya `reloop`, lalu sesuaikan bagian berikut pada file `.env`:

```env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=reloop
DB_USERNAME=root
DB_PASSWORD=
```

Jalankan migrasi dan buat storage link agar file yang diunggah dapat diakses:

```bash
php artisan migrate
php artisan storage:link
```

Untuk membangun aset frontend untuk pertama kali:

```bash
npm run build
```

## Konfigurasi Akun Admin

Tambahkan email dan password admin pada `.env` sebelum menjalankan seeder admin:

```env
ADMIN_EMAIL=admin@contoh.com
ADMIN_PASSWORD=PasswordAdmin123
```

Password admin minimal 12 karakter.

## Menjalankan Aplikasi

Jalankan aplikasi Laravel:

```bash
php artisan serve
```

Buka aplikasi melalui browser:

```text
http://127.0.0.1:8000
```

Saat pengembangan frontend, jalankan Vite pada terminal lain:

```bash
npm run dev
```

Alternatif, jalankan server aplikasi dan Vite sekaligus:

```bash
composer run dev
```

## Akun Demo

Untuk mengisi database dengan produk dan akun uji coba, jalankan:

```bash
php artisan db:seed
```

Pastikan `ADMIN_EMAIL` dan `ADMIN_PASSWORD` sudah diatur pada `.env`. Akun demo berikut hanya digunakan pada lingkungan lokal:

| Peran | Email | Password |
|---|---|---|
| Pembeli | `pembeli@reloop.test` | `password` |
| Penjual | `penjual@reloop.test` | `password` |
| Admin | Mengikuti `ADMIN_EMAIL` | Mengikuti `ADMIN_PASSWORD` |

Jangan menjalankan seeder akun demo pada server production.

## Cara Mengakses Fitur

### Halaman Utama

- Buka `/` atau `http://127.0.0.1:8000/` untuk melihat halaman landing.
- Gunakan menu pendaftaran untuk membuat akun pembeli.
- Gunakan `/login` untuk masuk sebagai pembeli atau penjual.
- Akses marketplace dengan masuk terlebih dahulu, kemudian buka `/marketplace`.

### Pembeli

Setelah login dan verifikasi email:

- Marketplace: `/marketplace`
- Profil: `/profil`
- Pesanan: `/pembeli/pesanan`
- Penawaran: `/pembeli/penawaran`
- Checkout produk: `/pembeli/checkout/{id-produk}`
- Pesan penjual: tersedia melalui detail produk

Pembeli juga dapat mengajukan permohonan menjadi penjual melalui `/pembeli/jadi-penjual`.

### Penjual

Setelah login dan verifikasi email:

- Dashboard: `/penjual/dashboard`
- Kelola produk: `/penjual/products`
- Profil toko: `/penjual/profil-toko`
- Pesanan masuk: `/penjual/pesanan`
- Penawaran masuk: `/penjual/penawaran`
- Dompet penjual: `/penjual/dompet`

Produk dan perubahan profil dapat memerlukan persetujuan atau verifikasi oleh admin sesuai status akun.

### Admin

Masuk melalui halaman khusus admin:

```text
http://127.0.0.1:8000/admin/login
```

Fitur admin dapat diakses setelah login menggunakan akun yang terdaftar sebagai admin:

- Dashboard: `/admin/dashboard`
- Verifikasi penjual: `/admin/verifikasi-penjual`
- Persetujuan produk: `/admin/persetujuan-produk`
- Pengelolaan stok: `/admin/stok`
- Pengelolaan pengguna: `/admin/users`
- Riwayat aktivitas: `/admin/riwayat`
- Permintaan penarikan saldo: `/admin/withdrawals`

Halaman setup admin tersedia di `/admin/setup` bila belum ada admin yang dikonfigurasi.

## Konfigurasi Opsional

### Verifikasi Email

Verifikasi email membutuhkan konfigurasi SMTP pada `.env`:

```env
MAIL_MAILER=smtp
MAIL_HOST=smtp.gmail.com
MAIL_PORT=587
MAIL_USERNAME=alamat-email@gmail.com
MAIL_PASSWORD=app-password-google
MAIL_FROM_ADDRESS="${MAIL_USERNAME}"
MAIL_FROM_NAME="${APP_NAME}"
```

Gunakan Google App Password, bukan password akun Gmail biasa.

### Google Login

Isi konfigurasi OAuth Google pada `.env` dan gunakan callback berikut pada Google Cloud Console:

```env
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URI="${APP_URL}/auth/google/callback"
```

### Google Maps

Aktifkan Maps JavaScript API dan Places API pada Google Cloud, lalu atur:

```env
GOOGLE_MAPS_API_KEY=
```

Batasi API key berdasarkan domain aplikasi dan API yang dibutuhkan.

### Pengiriman

Pemilihan kurir dan penyimpanan nomor resi tersedia, tetapi tarif live dan pembuatan resi otomatis belum aktif. Konfigurasi provider dapat diisi pada `.env`:

```env
SHIPPING_PROVIDER=none
SHIPPING_API_KEY=
SHIPPING_API_BASE_URL=
```

Nominal Rp10.000 pada checkout saat ini merupakan estimasi dan bukan tarif pengiriman resmi.

### Pembayaran

Pembayaran pada aplikasi saat ini merupakan simulasi. Jangan gunakan proses pembayaran ini untuk transaksi uang sungguhan sebelum dihubungkan ke payment gateway beserta webhook yang terverifikasi.

## Perintah Pengembangan

```bash
php artisan route:list
php artisan migrate:fresh --seed
npm run build
php artisan test
```

Gunakan `php artisan migrate:fresh --seed` hanya pada environment lokal karena perintah tersebut akan menghapus dan membuat ulang seluruh data database.
