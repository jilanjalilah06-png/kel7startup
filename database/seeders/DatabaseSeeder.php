<?php

namespace Database\Seeders;

use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Wallet;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(AdminUserSeeder::class);

        // === 3 AKUN UJI COBA ===
        $penjual = User::create([
            'name' => 'Budi Penjual', 'email' => 'penjual@reloop.test',
            'password' => Hash::make('password'), 'role' => 'penjual', 'email_verified_at' => now(),
        ]);

        User::create([
            'name' => 'Sinta Pembeli', 'email' => 'pembeli@reloop.test',
            'password' => Hash::make('password'), 'role' => 'pembeli', 'email_verified_at' => now(),
        ]);

        // Profil toko (sudah terverifikasi) + dompet penjual
        SellerProfile::create([
            'user_id' => $penjual->id, 'nama_toko' => 'Toko Budi Jaya',
            'is_verified' => true,
        ]);
        Wallet::create(['user_id' => $penjual->id]);

        // === PRODUK CONTOH ===
        $produk = [
            ['nama' => 'Kaos Recycle "Reloop"',  'harga' => 95000,  'stok' => 50,  'kategori' => 'Fashion'],
            ['nama' => 'Tote Bag Kanvas',         'harga' => 45000,  'stok' => 30,  'kategori' => 'Fashion'],
            ['nama' => 'Tumbler Stainless',       'harga' => 120000, 'stok' => 15,  'kategori' => 'Rumah Tangga'],
            ['nama' => 'Sabun Padat Organik',     'harga' => 25000,  'stok' => 100, 'kategori' => 'Perawatan'],
            ['nama' => 'Notebook Kertas Daur Ulang', 'harga' => 38000, 'stok' => 40, 'kategori' => 'Stationery'],
            ['nama' => 'Sandal Ban Bekas',        'harga' => 55000,  'stok' => 25,  'kategori' => 'Fashion'],
        ];

        foreach ($produk as $p) {
            $product = Product::create([
                ...$p,
                'seller_id' => $penjual->id,
                'deskripsi' => 'Produk ramah lingkungan dari Reloop.',
                'berat' => 500,
            ]);

            // Setiap stok awal dicatat sebagai "barang masuk"
            StockMovement::create([
                'product_id' => $product->id, 'tipe' => 'masuk',
                'qty' => $p['stok'], 'referensi' => 'stok-awal',
                'catatan' => 'Stok awal dari seeder',
            ]);
        }
    }
}
