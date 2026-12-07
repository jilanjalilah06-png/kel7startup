<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HomePageTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_required_to_sign_in_before_opening_the_marketplace(): void
    {
        $this->get(route('home'))
            ->assertRedirectToRoute('login');
    }

    public function test_homepage_shows_active_products_with_their_seller_and_price(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);
        SellerProfile::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Toko Barang Baik',
            'is_verified' => true,
        ]);
        Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Meja belajar kayu solid',
            'deskripsi' => 'Masih kokoh dan siap dipakai.',
            'harga' => 85000,
            'stok' => 1,
            'berat' => 12000,
            'kategori' => 'Furniture',
            'foto' => 'produk/meja-belajar.jpg',
            'is_active' => true,
        ]);

        $buyer = User::factory()->create([
            'name' => 'anak kos',
            'role' => 'pembeli',
        ]);

        $response = $this->actingAs($buyer)->get(route('home'));

        $response->assertSee('Meja belajar kayu solid');
        $response->assertSee('Toko Barang Baik');
        $response->assertSee('Rp85.000');
        $response->assertSee(asset('storage/produk/meja-belajar.jpg'), false);
        $response->assertSee('alt="Meja belajar kayu solid"', false);
        $response->assertSee('seller-rating');
        $response->assertDontSee('Detail produk');
        $response->assertDontSee('data-add-to-cart', false);
        $response->assertDontSee('Pesan toko');
        $response->assertDontSee('Checkout');
        $response->assertSee('Belum ada rating');
        $response->assertSee(route('produk.show', Product::query()->first()), false);
        $response->assertDontSee(route('pembeli.checkout', Product::query()->first()), false);
        $response->assertDontSee('Barang baik segera hadir');
    }

    public function test_homepage_can_search_and_sort_active_products(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Meja lipat kayu',
            'harga' => 85000,
            'stok' => 1,
            'berat' => 2000,
            'kategori' => 'Furniture',
            'is_active' => true,
        ]);
        Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Lampu meja',
            'harga' => 25000,
            'stok' => 1,
            'berat' => 500,
            'kategori' => 'Elektronik',
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->get(route('home', ['q' => 'meja lipat']))
            ->assertOk()
            ->assertSee('Hasil untuk “meja lipat”')
            ->assertSee('Meja lipat kayu')
            ->assertDontSee('Lampu meja');

        $this->get(route('home', ['sort' => 'termurah']))
            ->assertOk()
            ->assertSee('value="termurah" selected', false);
    }

    public function test_authenticated_buyer_lands_on_the_marketplace_after_login(): void
    {
        $buyer = User::factory()->create([
            'name' => 'Alya Putri',
            'role' => 'pembeli',
            'password' => 'correct-password',
        ]);

        $this->post(route('login'), [
            'email' => $buyer->email,
            'password' => 'correct-password',
        ])->assertRedirectToRoute('dashboard');

        $this->get(route('dashboard'))
            ->assertRedirectToRoute('home');

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Hai, Alya!')
            ->assertSee('Beranda')
            ->assertSee('Pesan')
            ->assertSee('Assistant')
            ->assertSee('aria-label="Bergabung menjadi seller"', false)
            ->assertSee('Akun');
    }

    public function test_authenticated_buyer_gets_nav_search_and_cart_without_install_prompt(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Meja untuk keranjang',
            'harga' => 45000,
            'stok' => 1,
            'berat' => 2000,
            'kategori' => 'Furniture',
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('id="header-product-search"', false)
            ->assertSee('data-header-cart', false)
            ->assertSee('data-cart-link', false)
            ->assertDontSee('data-add-to-cart', false)
            ->assertDontSee('Pesan toko')
            ->assertDontSee('Checkout')
            ->assertDontSee('Pasang Reloop');
    }

    public function test_guest_landing_page_shows_approved_marketplace_products_by_category(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Kursi kayu preloved',
            'harga' => 35000,
            'stok' => 1,
            'berat' => 500,
            'kategori' => 'Furniture',
            'foto' => 'produk/kursi.jpg',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);
        Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Jaket denim klasik',
            'harga' => 50000,
            'stok' => 1,
            'berat' => 500,
            'kategori' => 'Fashion',
            'foto' => 'produk/jaket.jpg',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);
        Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Lampu meja vintage',
            'harga' => 30000,
            'stok' => 1,
            'berat' => 500,
            'kategori' => 'Elektronik',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);
        Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Produk belum disetujui',
            'harga' => 10000,
            'stok' => 1,
            'berat' => 500,
            'kategori' => 'Dekorasi',
            'is_active' => true,
            'approval_status' => 'pending',
        ]);

        $this->get('/')
            ->assertOk()
            ->assertSee('Barang baik')
            ->assertSee('Reloop adalah marketplace')
            ->assertDontSee('Hai, anak kos!');

        $this->get(route('landing'))
            ->assertOk()
            ->assertSee('Barang baik')
            ->assertSee('Reloop adalah marketplace')
            ->assertSee('Barang trending')
            ->assertSee('Wujudkan kamar impian')
            ->assertSee('Jelajahi lebih jauh bersama Reloop.')
            ->assertSee('Masuk untuk menjelajah')
            ->assertSee('Kursi kayu preloved')
            ->assertSee('Jaket denim klasik')
            ->assertSee('Lampu meja vintage')
            ->assertSee('landing-trending-rail', false)
            ->assertSee('data-product-image', false)
            ->assertSee('data-product-image-fallback', false)
            ->assertSee('class="market-product-emoji" aria-hidden="true">💡</span>', false)
            ->assertSee(asset('storage/produk/kursi.jpg'), false)
            ->assertDontSee('Produk belum disetujui')
            ->assertSee('href="'.route('login').'"', false)
            ->assertSee(route('register'), false)
            ->assertDontSee(route('home'), false)
            ->assertDontSee(route('produk.show', $product), false)
            ->assertDontSee('mobile-tabbar', false);
    }

    public function test_mobile_navigation_is_hidden_for_guests_and_shown_after_login(): void
    {
        $this->get(route('home'))
            ->assertRedirectToRoute('login');

        $buyer = User::factory()->create([
            'role' => 'pembeli',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($buyer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('mobile-tabbar', false)
            ->assertSee('aria-label="Bergabung menjadi seller"', false);

        $this->actingAs($buyer)
            ->get(route('landing'))
            ->assertOk()
            ->assertSee('mobile-tabbar', false)
            ->assertSee(route('pembeli.jadipenjual'), false)
            ->assertSee('Jelajahi marketplace')
            ->assertDontSee('Daftar gratis')
            ->assertDontSee(route('register'), false)
            ->assertDontSee(route('login'), false);

        $this->actingAs($buyer)
            ->get(route('pembeli.jadipenjual'))
            ->assertOk()
            ->assertSee('Bergabung menjadi seller');
    }

    public function test_homepage_shows_trending_products_before_the_full_listing(): void
    {
        $buyer = User::factory()->create([
            'name' => 'anak kos',
            'role' => 'pembeli',
        ]);
        $seller = User::factory()->create(['role' => 'penjual']);
        Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Lampu trending pilihan',
            'harga' => 35000,
            'stok' => 1,
            'berat' => 500,
            'kategori' => 'Elektronik',
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->get(route('home'))
            ->assertOk()
            ->assertSeeInOrder(['Hai, anak!', 'Barang trending', 'Lampu trending pilihan']);
    }

    public function test_buyer_can_open_checkout_for_a_product(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Meja kecil untuk kamar',
            'harga' => 55000,
            'stok' => 1,
            'berat' => 3000,
            'kategori' => 'Furniture',
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->get(route('pembeli.checkout', $product))
            ->assertOk()
            ->assertSee('Meja kecil untuk kamar')
            ->assertSee('Alamat pengiriman')
            ->assertSee('Tanya penjual tentang barang ini');
    }

    public function test_guest_cannot_open_the_marketplace_without_authentication(): void
    {
        $this->get(route('home'))
            ->assertRedirectToRoute('login');
    }

    public function test_guest_is_redirected_to_login_when_opening_a_product_directly(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Lampu pilihan Reloop',
            'harga' => 35000,
            'stok' => 1,
            'berat' => 500,
            'kategori' => 'Elektronik',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);

        $this->get(route('produk.show', $product))
            ->assertRedirectToRoute('login');
    }

    public function test_become_seller_page_shows_the_required_bank_and_identity_fields(): void
    {
        $buyer = User::factory()->create([
            'role' => 'pembeli',
        ]);

        $this->actingAs($buyer)
            ->get(route('pembeli.jadipenjual'))
            ->assertOk()
            ->assertSee('Bergabung menjadi seller')
            ->assertSee('id="header-product-search"', false)
            ->assertSee('name="bank"', false)
            ->assertSee('name="no_rekening"', false)
            ->assertSee('name="atas_nama"', false)
            ->assertSee('name="identity_document"', false)
            ->assertSee('Nama sesuai KTP')
            ->assertSee('Nomor rekening bank')
            ->assertSee('Kirim pengajuan seller')
            ->assertDontSee('name="payout_method"', false);
    }

    public function test_buyer_and_seller_order_pages_use_the_marketplace_layout(): void
    {
        $buyer = User::factory()->create([
            'role' => 'pembeli',
            'email_verified_at' => now(),
        ]);
        $seller = User::factory()->create([
            'role' => 'penjual',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($buyer)
            ->get(route('pembeli.pesanan'))
            ->assertOk()
            ->assertSee('Pesanan saya')
            ->assertSee('id="header-product-search"', false)
            ->assertSee('Belum ada pesanan');

        $this->actingAs($seller)
            ->get(route('penjual.pesanan'))
            ->assertOk()
            ->assertSee('Pesanan masuk')
            ->assertSee('id="header-product-search"', false)
            ->assertSee('Belum ada pesanan masuk');
    }

    public function test_product_detail_uses_marketplace_layout_and_has_buyer_actions(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Meja belajar kayu solid',
            'deskripsi' => 'Masih kokoh dan siap dipakai.',
            'harga' => 85000,
            'stok' => 1,
            'berat' => 12000,
            'kategori' => 'Furniture',
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->get(route('produk.show', $product))
            ->assertOk()
            ->assertSee('Meja belajar kayu solid')
            ->assertSee('Chat')
            ->assertSee('+ Keranjang')
            ->assertSee('Tawar harga')
            ->assertSee('Checkout')
            ->assertDontSee('product-qty')
            ->assertDontSee('offer-qty')
            ->assertSee('type="hidden" name="qty" value="1"', false)
            ->assertSee('Belum ada rating')
            ->assertSee('data-share-product', false)
            ->assertSee('Akun');
    }
}
