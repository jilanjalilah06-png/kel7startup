<?php

namespace Tests\Feature;

use App\Models\Conversation;
use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ChatFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_buyer_can_start_product_chat_and_both_participants_can_send_messages(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Kursi kayu',
            'deskripsi' => 'Masih bagus.',
            'harga' => 50000,
            'stok' => 1,
            'berat' => 2000,
            'kategori' => 'Furniture',
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->post(route('chats.start', $product))
            ->assertRedirect();

        $conversation = Conversation::query()->firstOrFail();

        $this->actingAs($buyer)
            ->post(route('chats.store', $conversation), ['body' => 'Apakah barang masih tersedia?'])
            ->assertRedirectToRoute('chats.show', $conversation);

        $this->actingAs($seller)
            ->post(route('chats.store', $conversation), ['body' => 'Masih tersedia.'])
            ->assertRedirectToRoute('chats.show', $conversation);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $buyer->id,
            'body' => 'Apakah barang masih tersedia?',
        ]);
        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $seller->id,
            'body' => 'Masih tersedia.',
        ]);

        $this->actingAs($buyer)
            ->get(route('chats.show', $conversation))
            ->assertOk()
            ->assertSee('Masih tersedia.');

        $this->actingAs($buyer)
            ->get(route('chats.index'))
            ->assertOk()
            ->assertSee('Kursi kayu')
            ->assertSee('Masih tersedia.');

        $this->actingAs($buyer)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee($buyer->name);
    }

    public function test_chat_search_matches_message_bodies_including_older_messages_only(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        $matchingProduct = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Kursi kayu',
            'harga' => 50000,
            'stok' => 1,
            'berat' => 2000,
            'is_active' => true,
        ]);
        $matchingConversation = Conversation::query()->create([
            'product_id' => $matchingProduct->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);
        $matchingConversation->messages()->create([
            'sender_id' => $buyer->id,
            'body' => 'Tolong simpan kode bunga-ungu.',
        ]);
        $matchingConversation->messages()->create([
            'sender_id' => $seller->id,
            'body' => 'Baik, saya cek stoknya.',
        ]);

        $unmatchedProduct = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Meja rotan',
            'harga' => 75000,
            'stok' => 1,
            'berat' => 2500,
            'is_active' => true,
        ]);
        $unmatchedConversation = Conversation::query()->create([
            'product_id' => $unmatchedProduct->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);
        $unmatchedConversation->messages()->create([
            'sender_id' => $seller->id,
            'body' => 'Pesan lain.',
        ]);

        $this->actingAs($buyer)
            ->get(route('chats.index', ['q' => 'bunga-ungu']))
            ->assertOk()
            ->assertSee(route('chats.show', $matchingConversation, absolute: false), false)
            ->assertDontSee(route('chats.show', $unmatchedConversation, absolute: false), false);

        $this->actingAs($buyer)
            ->get(route('chats.index', ['q' => 'Kursi kayu']))
            ->assertSee('Pesan tidak ditemukan');
    }

    public function test_unverified_buyer_can_open_profile_and_start_a_product_chat(): void
    {
        $buyer = User::factory()->unverified()->create(['role' => 'pembeli']);
        $seller = User::factory()->unverified()->create(['role' => 'penjual']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Meja belajar',
            'harga' => 75000,
            'stok' => 1,
            'berat' => 2000,
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Email')
            ->assertSee('belum terverifikasi')
            ->assertSee('Kirim ulang tautan verifikasi');

        $this->actingAs($buyer)
            ->get(route('produk.show', $product))
            ->assertOk()
            ->assertSee('Chat')
            ->assertDontSee('Verifikasi untuk pesan toko');

        $this->actingAs($buyer)
            ->post(route('chats.start', $product))
            ->assertRedirect();

        $conversation = Conversation::query()->firstOrFail();

        $this->actingAs($buyer)
            ->post(route('chats.store', $conversation), ['body' => 'Apakah meja masih tersedia?'])
            ->assertRedirectToRoute('chats.show', $conversation);

        $this->actingAs($seller)
            ->post(route('chats.store', $conversation), ['body' => 'Masih tersedia.'])
            ->assertRedirectToRoute('chats.show', $conversation);

        $this->actingAs($buyer)
            ->get(route('chats.show', $conversation))
            ->assertOk()
            ->assertSee('Masih tersedia.');
    }

    public function test_buyer_cannot_access_a_conversation_they_do_not_participate_in(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $otherBuyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Lampu meja',
            'harga' => 25000,
            'stok' => 1,
            'berat' => 500,
            'is_active' => true,
        ]);
        $conversation = Conversation::query()->create([
            'product_id' => $product->id,
            'buyer_id' => $otherBuyer->id,
            'seller_id' => $seller->id,
        ]);

        $this->actingAs($buyer)
            ->get(route('chats.show', $conversation))
            ->assertNotFound();
    }

    public function test_each_participant_can_hide_and_restore_their_own_chat_history(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Meja rotan',
            'harga' => 35000,
            'stok' => 1,
            'berat' => 1500,
            'is_active' => true,
        ]);
        $conversation = Conversation::query()->create([
            'product_id' => $product->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);

        $this->actingAs($buyer)
            ->post(route('chats.hide', $conversation))
            ->assertRedirectToRoute('chats.index');

        $this->actingAs($buyer)
            ->get(route('chats.index'))
            ->assertDontSee('Meja rotan');

        $this->actingAs($buyer)
            ->get(route('chats.index', ['hidden' => 1]))
            ->assertSee('Meja rotan')
            ->assertSee('Tampilkan');

        $this->actingAs($seller)
            ->get(route('chats.index'))
            ->assertSee('Meja rotan');

        $this->actingAs($buyer)
            ->post(route('chats.unhide', $conversation))
            ->assertRedirectToRoute('chats.index');

        $this->actingAs($buyer)
            ->get(route('chats.index'))
            ->assertSee('Meja rotan');

        $this->actingAs($seller)
            ->post(route('chats.hide', $conversation))
            ->assertRedirectToRoute('chats.index');

        $this->actingAs($seller)
            ->get(route('chats.index'))
            ->assertDontSee('Meja rotan');

        $this->actingAs($seller)
            ->get(route('chats.index', ['hidden' => 1]))
            ->assertSee('Meja rotan');

        $this->actingAs($buyer)
            ->get(route('chats.index'))
            ->assertSee('Meja rotan');
    }

    public function test_either_participant_can_block_chat_and_only_the_blocker_can_unblock_it(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Rak buku',
            'harga' => 40000,
            'stok' => 1,
            'berat' => 1200,
            'is_active' => true,
        ]);
        $conversation = Conversation::query()->create([
            'product_id' => $product->id,
            'buyer_id' => $buyer->id,
            'seller_id' => $seller->id,
        ]);
        $conversation->messages()->create([
            'sender_id' => $buyer->id,
            'body' => 'Apakah rak ini masih ada?',
        ]);

        $this->actingAs($buyer)
            ->post(route('chats.block', $conversation))
            ->assertRedirectToRoute('chats.show', $conversation);

        $this->actingAs($seller)
            ->post(route('chats.store', $conversation), ['body' => 'Masih ada.'])
            ->assertRedirectToRoute('chats.show', $conversation)
            ->assertSessionHas('error');

        $this->actingAs($seller)
            ->post(route('chats.unblock', $conversation))
            ->assertRedirectToRoute('chats.show', $conversation);

        $this->actingAs($buyer)
            ->post(route('chats.store', $conversation), ['body' => 'Pesan ini harus ditolak.'])
            ->assertSessionHas('error');

        $this->actingAs($seller)
            ->post(route('chats.block', $conversation))
            ->assertRedirectToRoute('chats.show', $conversation);

        $this->actingAs($buyer)
            ->post(route('chats.unblock', $conversation))
            ->assertRedirectToRoute('chats.show', $conversation);

        $this->actingAs($seller)
            ->post(route('chats.unblock', $conversation))
            ->assertRedirectToRoute('chats.show', $conversation);

        $this->actingAs($buyer)
            ->post(route('chats.store', $conversation), ['body' => 'Saya bisa mengirim setelah dibuka blokir.'])
            ->assertRedirectToRoute('chats.show', $conversation);

        $this->assertDatabaseHas('messages', [
            'conversation_id' => $conversation->id,
            'sender_id' => $buyer->id,
            'body' => 'Saya bisa mengirim setelah dibuka blokir.',
        ]);
    }

    public function test_product_page_offers_chat_and_bottom_navigation_has_profile_and_seller_entry(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $seller = User::factory()->create(['role' => 'penjual']);
        $product = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Tas preloved',
            'harga' => 30000,
            'stok' => 1,
            'berat' => 500,
            'is_active' => true,
        ]);

        $this->actingAs($buyer)
            ->get(route('produk.show', $product))
            ->assertOk()
            ->assertSee('Chat')
            ->assertSee('Jadi seller')
            ->assertSee('Akun');
    }

    public function test_authenticated_buyer_chat_navigation_uses_a_same_origin_relative_url(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);

        $this->actingAs($buyer)
            ->get(route('home'))
            ->assertOk()
            ->assertSee('href="/pesan"', false);

        $this->actingAs($buyer)
            ->get('/pesan')
            ->assertOk()
            ->assertDontSee('Masuk');
    }
}
