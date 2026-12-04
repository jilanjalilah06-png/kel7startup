<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BuyerPriceOfferControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_submitting_an_offer_opens_a_product_chat_with_the_seller(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Kursi belajar',
            'harga' => 100000,
            'stok' => 2,
            'berat' => 3000,
            'kategori' => 'Furniture',
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->post(route('pembeli.penawaran.store', $product), [
                'harga_tawar' => 80000,
                'qty' => 1,
                'pesan' => 'Saya siap membeli hari ini.',
            ])
            ->assertRedirect();

        $conversation = Conversation::query()->firstOrFail();
        $this->assertSame($buyer->id, $conversation->buyer_id);
        $this->assertSame($seller->id, $conversation->seller_id);
        $this->assertSame($product->id, $conversation->product_id);
        $this->assertDatabaseHas('price_offers', [
            'product_id' => $product->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
            'harga_tawar' => 80000,
        ]);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $buyer->id,
            'body' => "Hai, saya mengajukan tawaran Rp80.000 untuk 1 barang Kursi belajar.\n\nPesan: Saya siap membeli hari ini.",
        ]);

        $this->get(route('chats.show', $conversation))
            ->assertOk()
            ->assertSee('Kursi belajar')
            ->assertSee('Rp80.000')
            ->assertSee('Saya siap membeli hari ini.');
    }
}
