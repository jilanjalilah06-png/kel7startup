<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use App\Models\UserAddress;
use App\Models\Voucher;
use App\Models\WalletTransaction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class CheckoutFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_create_update_set_default_and_delete_saved_addresses(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $otherBuyer = User::factory()->create(['role' => 'pembeli']);
        $product = $this->createProduct();

        $this->actingAs($buyer)
            ->post(route('pembeli.alamat.store', $product), $this->addressData('Rumah'))
            ->assertRedirect();

        $firstAddress = UserAddress::query()->where('user_id', $buyer->id)->firstOrFail();
        $this->assertTrue($firstAddress->is_default);

        $this->actingAs($buyer)
            ->post(route('pembeli.alamat.store', $product), $this->addressData('Kantor'))
            ->assertRedirect();

        $secondAddress = UserAddress::query()->where('label', 'Kantor')->firstOrFail();

        $this->actingAs($otherBuyer)
            ->put(route('pembeli.alamat.update', [$product, $firstAddress]), $this->addressData('Milik lain'))
            ->assertNotFound();

        $this->actingAs($buyer)
            ->put(route('pembeli.alamat.update', [$product, $secondAddress]), $this->addressData('Kantor Baru'))
            ->assertRedirect();

        $this->actingAs($buyer)
            ->patch(route('pembeli.alamat.default', [$product, $secondAddress]))
            ->assertRedirect();

        $this->assertTrue($secondAddress->fresh()->is_default);
        $this->assertFalse($firstAddress->fresh()->is_default);

        $this->actingAs($buyer)
            ->delete(route('pembeli.alamat.destroy', [$product, $secondAddress]))
            ->assertRedirect();

        $this->assertDatabaseMissing('user_addresses', ['id' => $secondAddress->id]);
        $this->assertTrue($firstAddress->fresh()->is_default);
    }

    public function test_unverified_buyer_can_review_checkout_but_must_verify_before_ordering(): void
    {
        $buyer = User::factory()->unverified()->create(['role' => 'pembeli']);
        $product = $this->createProduct();

        $this->actingAs($buyer)
            ->get(route('produk.show', $product))
            ->assertOk()
            ->assertSee(route('pembeli.checkout', $product), false);

        $this->actingAs($buyer)
            ->get(route('pembeli.checkout', $product))
            ->assertOk()
            ->assertSee('Verifikasi email untuk memesan')
            ->assertSee(route('verification.notice'), false)
            ->assertDontSee('Lanjutkan ke pembayaran');

        $this->actingAs($buyer)
            ->post(route('pembeli.checkout.store', $product), [])
            ->assertRedirect(route('verification.notice'));

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_checkout_applies_voucher_and_creates_midtrans_transaction_with_live_shipping_rate(): void
    {
        config([
            'services.shipping.provider' => 'biteship',
            'services.shipping.api_key' => 'test-biteship-key',
            'services.shipping.base_url' => 'https://api.biteship.com',
            'services.shipping.couriers' => 'jne,jnt,sicepat',
            'services.midtrans.server_key' => 'test-midtrans-server-key',
            'services.midtrans.is_production' => false,
        ]);
        Http::fake([
            'https://api.biteship.com/v1/rates/couriers' => Http::response([
                'success' => true,
                'pricing' => [[
                    'company' => 'jne',
                    'courier_name' => 'JNE',
                    'courier_service_code' => 'jne_reg',
                    'courier_service_name' => 'REG',
                    'price' => 12000,
                    'duration' => '2-3 hari',
                    'courier_description' => 'Layanan reguler',
                ]],
            ]),
            'https://app.sandbox.midtrans.com/snap/v1/transactions' => Http::response([
                'token' => 'test-snap-token',
                'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v2/vtweb/test-snap-token',
            ], 201),
        ]);

        $buyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        SellerProfile::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Toko Pengujian',
            'kode_pos' => '40111',
        ]);
        $product = $this->createProduct($seller, ['harga' => 50000, 'stok' => 2]);
        $address = $buyer->addresses()->create($this->addressData());
        $voucher = Voucher::create([
            'code' => 'SAVE10',
            'discount_type' => 'percentage',
            'discount_value' => 10,
            'min_subtotal' => 0,
            'max_discount' => 5000,
            'usage_limit' => 2,
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->get(route('pembeli.checkout', [$product, 'address_id' => $address->id, 'voucher_code' => 'SAVE10']))
            ->assertOk()
            ->assertSee('Opsi pengiriman')
            ->assertSee('JNE · REG')
            ->assertSee('Rp57.000');

        $this->actingAs($buyer)
            ->post(route('pembeli.checkout.store', $product), [
                'qty' => 1,
                'address_id' => $address->id,
                'shipping_choice' => 'jne|jne_reg',
                'voucher_code' => 'SAVE10',
                'payment_method' => 'midtrans',
            ])
            ->assertRedirect();

        $order = Order::query()->firstOrFail();
        $this->assertSame(57000.0, (float) $order->total);
        $this->assertSame(5000.0, (float) $order->diskon);
        $this->assertSame(12000.0, (float) $order->ongkir);
        $this->assertSame($address->id, $order->user_address_id);
        $this->assertSame('test-snap-token', $order->midtrans_snap_token);
        $this->assertSame('SAVE10', $order->voucher_code);
        $this->assertSame(1, $product->fresh()->stok);
        $this->assertSame(1, $voucher->fresh()->used_count);

        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://api.biteship.com/v1/rates/couriers'
                && $request->hasHeader('Authorization', 'Bearer test-biteship-key')
                && $request['origin_postal_code'] === 40111
                && $request['destination_postal_code'] === 12345;
        });
        Http::assertSent(function ($request): bool {
            return $request->url() === 'https://app.sandbox.midtrans.com/snap/v1/transactions'
                && $request['transaction_details']['gross_amount'] === 57000;
        });

        $this->actingAs($buyer)
            ->get(route('pembeli.bayar', $order))
            ->assertOk()
            ->assertSee('Lanjutkan ke Midtrans')
            ->assertSee('https://app.sandbox.midtrans.com/snap/v2/vtweb/test-snap-token', false);
    }

    public function test_midtrans_notification_requires_a_valid_signature_and_is_idempotent(): void
    {
        config(['services.midtrans.server_key' => 'test-midtrans-server-key']);
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = $this->createProduct($seller);
        $order = Order::create([
            'kode_order' => 'RLP-WEBHOOK01',
            'buyer_id' => $buyer->id,
            'total' => 10000,
            'alamat_kirim' => 'Jalan Melati nomor 10, Bandung',
            'status' => Order::STATUS_UNPAID,
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'seller_id' => $seller->id,
            'qty' => 1,
            'harga' => 10000,
        ]);
        $notification = [
            'order_id' => $order->kode_order,
            'status_code' => '200',
            'gross_amount' => '10000.00',
            'transaction_status' => 'settlement',
            'fraud_status' => 'accept',
            'transaction_id' => 'midtrans-transaction-id',
        ];
        $signature = hash('sha512', $notification['order_id'].$notification['status_code'].$notification['gross_amount'].'test-midtrans-server-key');

        $this->postJson(route('midtrans.webhook'), $notification + ['signature_key' => str_repeat('0', 128)])
            ->assertUnauthorized();
        $this->assertSame(Order::STATUS_UNPAID, $order->fresh()->status);

        $notification['signature_key'] = $signature;
        $this->postJson(route('midtrans.webhook'), $notification)->assertOk();
        $this->postJson(route('midtrans.webhook'), $notification)->assertOk();

        $this->assertSame(Order::STATUS_PAID, $order->fresh()->status);
        $this->assertSame('midtrans-transaction-id', $order->fresh()->payment_reference);
        $this->assertSame(1, WalletTransaction::query()->where('order_id', $order->id)->count());
    }

    public function test_admin_can_create_vouchers_and_non_admin_cannot_manage_them(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);
        $buyer = User::factory()->create(['role' => 'pembeli']);

        $this->actingAs($admin)
            ->get(route('admin.vouchers.index'))
            ->assertOk()
            ->assertSee('Kelola voucher');

        $this->actingAs($buyer)
            ->get(route('admin.vouchers.index'))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.vouchers.store'), [
                'code' => 'hemat25',
                'discount_type' => 'percentage',
                'discount_value' => 25,
                'min_subtotal' => 10000,
                'max_discount' => 20000,
                'usage_limit' => 25,
                'is_active' => 1,
            ])
            ->assertRedirect();

        $this->assertDatabaseHas('vouchers', [
            'code' => 'HEMAT25',
            'discount_type' => 'percentage',
            'discount_value' => 25,
        ]);

        $voucher = Voucher::query()->where('code', 'HEMAT25')->firstOrFail();
        $this->actingAs($admin)
            ->put(route('admin.vouchers.update', $voucher), [
                'code' => 'hemat20',
                'discount_type' => 'fixed',
                'discount_value' => 20000,
                'min_subtotal' => 50000,
                'usage_limit' => 10,
                'is_active' => 1,
            ])
            ->assertRedirect();
        $this->assertDatabaseHas('vouchers', [
            'id' => $voucher->id,
            'code' => 'HEMAT20',
            'discount_type' => 'fixed',
        ]);

        $this->actingAs($admin)
            ->delete(route('admin.vouchers.destroy', $voucher))
            ->assertRedirect();
        $this->assertDatabaseMissing('vouchers', ['id' => $voucher->id]);
    }

    public function test_buyer_cancellation_waits_for_midtrans_and_releases_reserved_stock_and_voucher(): void
    {
        config(['services.midtrans.server_key' => 'test-midtrans-server-key']);
        Http::fake([
            'https://api.sandbox.midtrans.com/v2/RLP-CANCEL001/cancel' => Http::response([
                'status_code' => '200',
                'status_message' => 'Success, transaction is canceled',
            ]),
        ]);

        $buyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = $this->createProduct($seller, ['stok' => 0]);
        $voucher = Voucher::create([
            'code' => 'CANCEL10',
            'discount_type' => 'fixed',
            'discount_value' => 1000,
            'used_count' => 1,
            'is_active' => true,
        ]);
        $order = Order::create([
            'kode_order' => 'RLP-CANCEL001',
            'buyer_id' => $buyer->id,
            'voucher_id' => $voucher->id,
            'total' => 24000,
            'alamat_kirim' => 'Jalan Melati nomor 10, Bandung',
            'status' => Order::STATUS_UNPAID,
            'payment_gateway' => 'midtrans',
            'midtrans_snap_token' => 'snap-token',
        ]);
        OrderItem::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'seller_id' => $seller->id,
            'qty' => 1,
            'harga' => 25000,
        ]);

        $this->actingAs($buyer)
            ->post(route('pembeli.batal', $order))
            ->assertRedirect();

        $this->assertSame(Order::STATUS_CANCELLED, $order->fresh()->status);
        $this->assertSame(1, $product->fresh()->stok);
        $this->assertSame(0, $voucher->fresh()->used_count);
    }

    /**
     * @param  array<string, mixed>  $overrides
     */
    private function createProduct(?User $seller = null, array $overrides = []): Product
    {
        $seller ??= User::factory()->create(['role' => 'penjual']);

        return Product::create($overrides + [
            'seller_id' => $seller->id,
            'nama' => 'Tas preloved',
            'harga' => 25000,
            'stok' => 3,
            'berat' => 1000,
            'kategori' => 'Fashion',
            'is_active' => true,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function addressData(string $label = 'Rumah'): array
    {
        return [
            'label' => $label,
            'nama_penerima' => 'Nadia Pembeli',
            'telepon_penerima' => '081234567890',
            'alamat' => 'Jalan Melati nomor 10',
            'kota' => 'Bandung',
            'provinsi' => 'Jawa Barat',
            'kode_pos' => '12345',
            'latitude' => -6.9,
            'longitude' => 107.6,
        ];
    }
}
