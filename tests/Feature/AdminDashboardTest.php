<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\SellerRating;
use App\Models\User;
use App\Models\Wallet;
use Database\Seeders\AdminUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_one_admin_account_can_be_created_once_and_redirected_to_dashboard(): void
    {
        $this->get(route('admin.setup'))
            ->assertOk()
            ->assertSee('Buat akun admin utama');

        $response = $this->post(route('admin.setup.store'), [
            'name' => 'Admin Utama Reloop',
            'email' => 'admin@reloop.test',
            'password' => 'ReloopAdmin2026!',
            'password_confirmation' => 'ReloopAdmin2026!',
        ]);

        $admin = User::query()->where('email', 'admin@reloop.test')->firstOrFail();
        $response->assertRedirectToRoute('admin.dashboard');
        $this->assertAuthenticatedAs($admin);
        $this->assertSame('admin', $admin->role);
        $this->assertSame('aktif', $admin->status);
        $this->assertNull($admin->email_verified_at);

        $this->post(route('logout'))->assertRedirectToRoute('admin.login');
        $this->post(route('admin.login.store'), [
            'email' => 'admin@reloop.test',
            'password' => 'ReloopAdmin2026!',
        ])->assertRedirectToRoute('admin.dashboard');
        $this->get(route('admin.dashboard'))->assertOk();
        $this->assertDatabaseCount('users', 1);
    }

    public function test_configured_admin_can_sign_in_and_open_the_admin_dashboard(): void
    {
        $email = 'admin@reloop.test';
        $password = 'ReloopAdminPassword2026!';
        config(['admin.email' => $email, 'admin.password' => $password]);
        $this->seed(AdminUserSeeder::class);

        $this->get(route('admin.login'))
            ->assertOk()
            ->assertSee('Masuk admin');

        $this->post(route('admin.login.store'), [
            'email' => $email,
            'password' => $password,
        ])->assertRedirectToRoute('admin.dashboard');

        $this->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Kelola pengguna')
            ->assertSee('Produk terjual · 30 hari')
            ->assertSee('Rating terbaik')
            ->assertSee('Log / riwayat');
    }

    public function test_only_the_configured_admin_account_can_log_in_or_open_admin_routes(): void
    {
        $configuredEmail = 'admin@reloop.test';
        $password = 'ReloopAdminPassword2026!';
        config(['admin.email' => $configuredEmail, 'admin.password' => $password]);
        $configuredAdmin = User::factory()->create([
            'email' => $configuredEmail,
            'password' => $password,
            'role' => 'admin',
            'status' => 'aktif',
        ]);
        $otherAdmin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);

        $this->post(route('admin.login.store'), [
            'email' => $otherAdmin->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');

        $this->post(route('admin.login.store'), [
            'email' => $configuredEmail,
            'password' => 'wrong-password',
        ])->assertSessionHasErrors('email');

        $this->actingAs($otherAdmin)
            ->get(route('admin.dashboard'))
            ->assertForbidden();

        $this->actingAs($configuredAdmin)
            ->get(route('admin.dashboard'))
            ->assertOk();
    }

    public function test_admin_user_list_shows_buyer_and_seller_wallet_balances(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@reloop.test',
            'role' => 'admin',
        ]);
        config(['admin.email' => $admin->email]);

        $buyer = User::factory()->create([
            'name' => 'Nadia Pembeli',
            'role' => 'pembeli',
        ]);
        $seller = User::factory()->create([
            'name' => 'Raka Penjual',
            'role' => 'penjual',
        ]);
        Wallet::create([
            'user_id' => $buyer->id,
            'saldo_available' => 125000,
            'saldo_pending' => 10000,
        ]);
        Wallet::create([
            'user_id' => $seller->id,
            'saldo_available' => 275000,
            'saldo_pending' => 50000,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.users'))
            ->assertOk()
            ->assertSee('Nadia Pembeli')
            ->assertSee('Raka Penjual')
            ->assertSee('125.000')
            ->assertSee('10.000')
            ->assertSee('275.000')
            ->assertSee('50.000');
    }

    public function test_dashboard_shows_category_sales_and_highly_rated_stores(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@reloop.test',
            'role' => 'admin',
        ]);
        config(['admin.email' => $admin->email]);

        $seller = User::factory()->create(['role' => 'penjual']);
        SellerProfile::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Toko Rating Bagus',
        ]);
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Tas daur ulang',
            'harga' => 15000,
            'stok' => 3,
            'berat' => 500,
            'kategori' => 'Fashion',
        ]);
        $order = Order::create([
            'kode_order' => 'RLP-ADMIN-0001',
            'buyer_id' => $buyer->id,
            'total' => 30000,
            'alamat_kirim' => 'Alamat pembeli',
            'status' => Order::STATUS_COMPLETED,
            'paid_at' => now(),
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'seller_id' => $seller->id,
            'qty' => 2,
            'harga' => 15000,
        ]);
        SellerRating::create([
            'order_id' => $order->id,
            'seller_id' => $seller->id,
            'buyer_id' => $buyer->id,
            'rating' => 5,
            'review' => 'Sangat baik',
        ]);
        Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Meja bekas',
            'harga' => 50000,
            'stok' => 1,
            'berat' => 500,
            'kategori' => 'Furniture',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Fashion')
            ->assertSee('Furniture')
            ->assertSee('2 unit terjual')
            ->assertSee('Rp30.000')
            ->assertSee('Toko Rating Bagus')
            ->assertSee('★ 5.0/5');
    }

    public function test_admin_changes_are_recorded_in_the_activity_history(): void
    {
        $admin = User::factory()->create([
            'email' => 'admin@reloop.test',
            'role' => 'admin',
        ]);
        config(['admin.email' => $admin->email]);
        $buyer = User::factory()->create([
            'name' => 'Pembeli Dicatat',
            'role' => 'pembeli',
        ]);

        $this->actingAs($admin)
            ->post(route('admin.users.status', $buyer))
            ->assertRedirect();

        $this->assertDatabaseHas('admin_activity_logs', [
            'admin_id' => $admin->id,
            'action' => 'user_blocked',
            'subject_type' => 'user',
            'subject_id' => $buyer->id,
        ]);

        $this->actingAs($admin)
            ->get(route('admin.history'))
            ->assertOk()
            ->assertSee('Pembeli Dicatat')
            ->assertSee('Admin mengubah status pembeli Pembeli Dicatat menjadi blocked.');
    }
}
