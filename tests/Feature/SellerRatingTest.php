<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\SellerRating;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SellerRatingTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_rate_a_completed_order_and_rating_appears_on_product_surfaces(): void
    {
        $buyer = User::factory()->create([
            'role' => 'pembeli',
            'email_verified_at' => now(),
        ]);
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = $this->createProduct($seller);
        $firstOrder = $this->createOrder($buyer, $seller, $product, 'RLP-RATE001');
        $secondOrder = $this->createOrder($buyer, $seller, $product, 'RLP-RATE002');

        $this->actingAs($buyer)
            ->post(route('pembeli.seller-ratings.store', $firstOrder), [
                'rating' => 5,
                'review' => 'Barang sesuai deskripsi.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->post(route('pembeli.seller-ratings.store', $secondOrder), [
            'rating' => 4,
        ])->assertRedirect()->assertSessionHas('success');

        $this->assertDatabaseHas('seller_ratings', [
            'order_id' => $firstOrder->id,
            'seller_id' => $seller->id,
            'buyer_id' => $buyer->id,
            'rating' => 5,
            'review' => 'Barang sesuai deskripsi.',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('4,5')
            ->assertSee('(2 ulasan)');

        $this->get(route('produk.show', $product))
            ->assertOk()
            ->assertSee('4,5')
            ->assertSee('(2 ulasan)');

        $this->get(route('pembeli.pesanan'))
            ->assertOk()
            ->assertSee('Rating toko: 5/5')
            ->assertSee('Barang sesuai deskripsi.');
    }

    public function test_only_the_buyer_can_rate_a_completed_order_once_it_is_complete(): void
    {
        $buyer = User::factory()->create([
            'role' => 'pembeli',
            'email_verified_at' => now(),
        ]);
        $otherBuyer = User::factory()->create([
            'role' => 'pembeli',
            'email_verified_at' => now(),
        ]);
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = $this->createProduct($seller);
        $shippedOrder = $this->createOrder($buyer, $seller, $product, 'RLP-RATE003', Order::STATUS_SHIPPED);
        $completedOrder = $this->createOrder($buyer, $seller, $product, 'RLP-RATE004');

        $this->actingAs($buyer)
            ->post(route('pembeli.seller-ratings.store', $shippedOrder), ['rating' => 5])
            ->assertUnprocessable();

        $this->actingAs($otherBuyer)
            ->post(route('pembeli.seller-ratings.store', $completedOrder), ['rating' => 5])
            ->assertForbidden();

        $this->actingAs($buyer)
            ->post(route('pembeli.seller-ratings.store', $completedOrder), ['rating' => 5])
            ->assertRedirect()
            ->assertSessionHas('success');

        $this->post(route('pembeli.seller-ratings.store', $completedOrder), ['rating' => 4])
            ->assertRedirect()
            ->assertSessionHas('error');

        $this->assertSame(1, SellerRating::query()->where('order_id', $completedOrder->id)->count());
        $this->assertDatabaseMissing('seller_ratings', ['order_id' => $shippedOrder->id]);
    }

    private function createProduct(User $seller): Product
    {
        return Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Kursi kayu preloved',
            'deskripsi' => 'Kondisi masih baik.',
            'harga' => 75000,
            'stok' => 2,
            'berat' => 3000,
            'kategori' => 'Furniture',
            'is_active' => true,
            'approval_status' => 'approved',
        ]);
    }

    private function createOrder(
        User $buyer,
        User $seller,
        Product $product,
        string $orderCode,
        string $status = Order::STATUS_COMPLETED
    ): Order {
        $order = Order::create([
            'kode_order' => $orderCode,
            'buyer_id' => $buyer->id,
            'total' => 85000,
            'ongkir' => 10000,
            'alamat_kirim' => 'Jalan Melati nomor 10',
            'status' => $status,
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'seller_id' => $seller->id,
            'qty' => 1,
            'harga' => 75000,
        ]);

        return $order;
    }
}
