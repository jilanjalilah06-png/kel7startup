<p align="center"><a href="https://laravel.com" target="_blank"><img src="https://raw.githubusercontent.com/laravel/art/master/logo-lockup/5%20SVG/2%20CMYK/1%20Full%20Color/laravel-logolockup-cmyk-red.svg" width="400" alt="Laravel Logo"></a></p>

<p align="center">
<a href="https://github.com/laravel/framework/actions"><img src="https://github.com/laravel/framework/workflows/tests/badge.svg" alt="Build Status"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/dt/laravel/framework" alt="Total Downloads"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/v/laravel/framework" alt="Latest Stable Version"></a>
<a href="https://packagist.org/packages/laravel/framework"><img src="https://img.shields.io/packagist/l/laravel/framework" alt="License"></a>
</p>

## About Laravel

Laravel is a web application framework with expressive, elegant syntax. We believe development must be an enjoyable and creative experience to be truly fulfilling. Laravel takes the pain out of development by easing common tasks used in many web projects, such as:

- [Simple, fast routing engine](https://laravel.com/docs/routing).
- [Powerful dependency injection container](https://laravel.com/docs/container).
- Multiple back-ends for [session](https://laravel.com/docs/session) and [cache](https://laravel.com/docs/cache) storage.
- Expressive, intuitive [database ORM](https://laravel.com/docs/eloquent).
- Database agnostic [schema migrations](https://laravel.com/docs/migrations).
- [Robust background job processing](https://laravel.com/docs/queues).
- [Real-time event broadcasting](https://laravel.com/docs/broadcasting).

Laravel is accessible, powerful, and provides tools required for large, robust applications.

## Learning Laravel

Laravel has the most extensive and thorough [documentation](https://laravel.com/docs) and video tutorial library of all modern web application frameworks, making it a breeze to get started with the framework.

In addition, [Laracasts](https://laracasts.com) contains thousands of video tutorials on a range of topics including Laravel, modern PHP, unit testing, and JavaScript. Boost your skills by digging into our comprehensive video library.

You can also watch bite-sized lessons with real-world projects on [Laravel Learn](https://laravel.com/learn), where you will be guided through building a Laravel application from scratch while learning PHP fundamentals.

## Agentic Development

Laravel's predictable structure and conventions make it ideal for AI coding agents like Claude Code, Cursor, and GitHub Copilot. Install [Laravel Boost](https://laravel.com/docs/ai) to supercharge your AI workflow:

```bash
composer require laravel/boost --dev

php artisan boost:install
```

Boost provides your agent 15+ tools and skills that help agents build Laravel applications while following best practices.

## Contributing

Thank you for considering contributing to the Laravel framework! The contribution guide can be found in the [Laravel documentation](https://laravel.com/docs/contributions).

## Code of Conduct

In order to ensure that the Laravel community is welcoming to all, please review and abide by the [Code of Conduct](https://laravel.com/docs/contributions#code-of-conduct).

## Security Vulnerabilities

If you discover a security vulnerability within Laravel, please send an e-mail to Taylor Otwell via [taylor@laravel.com](mailto:taylor@laravel.com). All security vulnerabilities will be promptly addressed.

## License

The Laravel framework is open-sourced software licensed under the [MIT license](https://opensource.org/licenses/MIT).

## Fitur marketplace (workflow lanjutan)

- Role terpisah: `pembeli`, `penjual`, dan `admin`. Registrasi publik selalu membuat role `pembeli`; role `admin` harus ditetapkan secara manual oleh administrator tepercaya.
- Verifikasi email wajib untuk membuka dashboard dan fitur transaksi. Atur SMTP pada `.env` (`MAIL_MAILER`, `MAIL_HOST`, `MAIL_PORT`, `MAIL_USERNAME`, `MAIL_PASSWORD`, `MAIL_FROM_ADDRESS`).
- Penawaran harga: pembeli dapat menawar dari halaman detail produk; penjual menerima/menolak lewat menu **Penawaran masuk**.
- Checkout menyimpan nama/telepon penerima, alamat, koordinat, pilihan kurir, dan status pengiriman.
- Google Maps: isi `GOOGLE_MAPS_API_KEY` dan aktifkan Maps JavaScript API serta Places API di Google Cloud. Batasi key berdasarkan HTTP referrer dan API yang diperlukan.
- JNE/J&T: pemilihan kurir dan penyimpanan resi tersedia, tetapi **tarif live / pembuatan resi otomatis belum aktif**. Tambahkan kredensial dari akun resmi/aggregator pengiriman ke `SHIPPING_PROVIDER`, `SHIPPING_API_KEY`, dan `SHIPPING_API_BASE_URL`, lalu implementasikan request sesuai dokumentasi provider yang dipilih. Nominal Rp10.000 di checkout masih estimasi sementara, bukan tarif resmi.
- Pembayaran saat ini simulasi; jangan digunakan untuk transaksi uang sungguhan sebelum mengintegrasikan payment gateway dan webhook terverifikasi.

Setelah mengambil versi ini, jalankan `php artisan migrate`, `php artisan storage:link`, `npm install`, `npm run build`, lalu `php artisan serve`. Konfigurasikan `.env` lokal terlebih dahulu.

### Menjalankan setelah ZIP diekstrak

```bash
composer install
copy .env.example .env
php artisan key:generate
# isi DB_* dan MAIL_* di .env
php artisan migrate
php artisan storage:link
npm install
npm run build
php artisan serve
```

Akun pada `DatabaseSeeder` adalah akun demo lokal dengan password `password`; gunakan hanya untuk pengembangan lokal. Jangan seed akun demo tersebut di production. Untuk mencoba demo lokal, jalankan `php artisan db:seed` setelah migration.
