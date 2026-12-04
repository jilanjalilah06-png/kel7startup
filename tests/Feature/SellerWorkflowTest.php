<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\SellerProfile;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SellerWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_seller_dashboard_shows_marketplace_workflow_and_store_actions(): void
    {
        $seller = User::factory()->create([
            'role' => 'penjual',
            'email_verified_at' => now(),
            'google_id' => 'google-seller-id',
        ]);
        SellerProfile::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Toko Reloop',
            'is_verified' => false,
        ]);

        $this->actingAs($seller)
            ->get(route('penjual.dashboard'))
            ->assertOk()
            ->assertSee('Terhubung dengan Google')
            ->assertSee('Identitas & foto wajah', false)
            ->assertSee('Atur profil seller')
            ->assertSee('Tambah barang jualan')
            ->assertSee('Kelola pesanan masuk')
            ->assertSee('Chat dengan pembeli')
            ->assertSee('Pantau penghasilan')
            ->assertSee(route('penjual.profile.edit'), false)
            ->assertSee(route('penjual.verification.store'), false);
    }

    public function test_seller_can_submit_private_identity_and_face_documents_for_admin_review(): void
    {
        Storage::fake('local');
        $seller = User::factory()->create([
            'role' => 'penjual',
            'email_verified_at' => now(),
        ]);
        $profile = SellerProfile::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Toko Pribadi',
        ]);
        $identityDocument = UploadedFile::fake()->image('identitas.png');
        $facePhoto = UploadedFile::fake()->image('wajah.png');

        $this->actingAs($seller)
            ->from(route('penjual.dashboard'))
            ->post(route('penjual.verification.store'), [
                'identity_document' => $identityDocument,
                'face_photo' => $facePhoto,
            ])
            ->assertSessionHasErrors('verification_consent');

        $this->actingAs($seller)
            ->post(route('penjual.verification.store'), [
                'identity_document' => $identityDocument,
                'face_photo' => $facePhoto,
                'verification_consent' => '1',
            ])
            ->assertRedirectToRoute('penjual.dashboard');

        $profile->refresh();
        $this->assertSame('pending', $profile->identity_verification_status);
        $this->assertFalse($profile->is_verified);
        $this->assertTrue(Storage::disk('local')->exists($profile->identity_document_path));
        $this->assertTrue(Storage::disk('local')->exists($profile->face_photo_path));

        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        config(['admin.email' => $admin->email]);
        $this->actingAs($admin)
            ->get(route('admin.dashboard'))
            ->assertOk()
            ->assertSee('Verifikasi identitas seller')
            ->assertSee('Persetujuan produk');

        $this->actingAs($admin)
            ->get(route('admin.seller-verifications.index'))
            ->assertOk()
            ->assertSee('Toko Pribadi')
            ->assertSee('Unduh kartu identitas');

        $this->actingAs($admin)
            ->get(route('admin.seller-verifications.document', [$profile, 'identity']))
            ->assertOk()
            ->assertHeader('content-disposition');

        $this->actingAs($seller)
            ->get(route('admin.seller-verifications.document', [$profile, 'identity']))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('admin.seller-verifications.review', $profile), [
                'decision' => 'approved',
            ])
            ->assertRedirect();

        $profile->refresh();
        $this->assertSame('approved', $profile->identity_verification_status);
        $this->assertTrue($profile->is_verified);
        $this->assertNull($profile->identity_document_path);
        $this->assertNull($profile->face_photo_path);
        $this->assertFalse(Storage::disk('local')->exists($identityDocument->hashName('seller-verifications/'.$seller->id)));
        $this->assertFalse(Storage::disk('local')->exists($facePhoto->hashName('seller-verifications/'.$seller->id)));
    }

    public function test_unverified_buyer_can_submit_seller_information_and_see_store_link(): void
    {
        Storage::fake('local');
        $buyer = User::factory()->unverified()->create([
            'role' => 'pembeli',
        ]);
        $identityDocument = UploadedFile::fake()->image('ktp.png');

        $this->actingAs($buyer)
            ->get(route('pembeli.jadipenjual'))
            ->assertOk()
            ->assertSee('name="no_rekening"', false)
            ->assertSee('name="atas_nama"', false)
            ->assertSee('name="bank"', false)
            ->assertSee('name="identity_document"', false);

        $this->actingAs($buyer)
            ->post(route('pembeli.jadipenjual.store'), [
                'bank' => 'BCA',
                'no_rekening' => '1234567890',
                'atas_nama' => 'Alya Putri',
                'identity_document' => $identityDocument,
                'verification_consent' => '1',
            ])
            ->assertRedirectToRoute('profile');

        $buyer->refresh();
        $profile = $buyer->sellerProfile;

        $this->assertSame('penjual', $buyer->role);
        $this->assertSame('bank', $profile->payout_method);
        $this->assertSame('BCA', $profile->bank);
        $this->assertSame('1234567890', $profile->no_rekening);
        $this->assertSame('Alya Putri', $profile->atas_nama);
        $this->assertSame('Lainnya', $profile->kategori_barang);
        $this->assertSame('Toko '.$buyer->id, $profile->nama_toko);
        $this->assertTrue(Storage::disk('local')->exists($profile->identity_document_path));

        $this->get(route('profile'))
            ->assertOk()
            ->assertSee('Lihat toko saya')
            ->assertSee(route('penjual.dashboard'), false)
            ->assertSee('Verifikasi email untuk membuka dashboard dan mengelola tokomu.');

        $this->actingAs($buyer)
            ->get(route('penjual.dashboard'))
            ->assertRedirectToRoute('verification.notice');
    }

    public function test_verified_buyer_can_continue_seller_identity_verification_after_application(): void
    {
        Storage::fake('local');
        $buyer = User::factory()->create([
            'role' => 'pembeli',
            'email_verified_at' => now(),
        ]);
        $identityDocument = UploadedFile::fake()->image('ktp.png');

        $this->actingAs($buyer)
            ->post(route('pembeli.jadipenjual.store'), [
                'bank' => 'BCA',
                'no_rekening' => '1234567890',
                'atas_nama' => 'Alya Putri',
                'identity_document' => $identityDocument,
                'verification_consent' => '1',
            ])
            ->assertRedirectToRoute('profile');

        $buyer->refresh();
        $profile = $buyer->sellerProfile;

        $this->actingAs($buyer)
            ->get(route('penjual.dashboard'))
            ->assertOk()
            ->assertSee('KTP sudah diunggah')
            ->assertDontSee('name="identity_document"', false);

        $this->actingAs($buyer)
            ->post(route('penjual.verification.store'), [
                'face_photo' => UploadedFile::fake()->image('wajah.png'),
                'verification_consent' => '1',
            ])
            ->assertRedirectToRoute('penjual.dashboard');

        $profile->refresh();
        $this->assertSame('pending', $profile->identity_verification_status);
        $this->assertTrue(Storage::disk('local')->exists($profile->identity_document_path));
        $this->assertTrue(Storage::disk('local')->exists($profile->face_photo_path));
    }

    public function test_seller_application_rejects_missing_identity_and_bank_fields(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);

        $this->actingAs($buyer)
            ->post(route('pembeli.jadipenjual.store'), [])
            ->assertSessionHasErrors(['bank', 'no_rekening', 'atas_nama', 'identity_document', 'verification_consent']);

        $this->assertSame('pembeli', $buyer->fresh()->role);
        $this->assertDatabaseMissing('seller_profiles', ['user_id' => $buyer->id]);
    }

    public function test_seller_can_update_store_profile_details(): void
    {
        $seller = User::factory()->create([
            'role' => 'penjual',
            'email_verified_at' => now(),
        ]);
        $profile = SellerProfile::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Nama lama',
        ]);

        $this->actingAs($seller)
            ->put(route('penjual.profile.update'), [
                'nama_toko' => 'Nama toko baru',
                'telepon' => '081234567890',
                'alamat' => 'Jalan Merdeka nomor 10',
                'bank' => 'BCA',
                'no_rekening' => '1234567890',
                'atas_nama' => 'Alya Putri',
                'payout_method' => 'bank',
                'kategori_barang' => 'Fashion',
                'kota' => 'Bandung',
                'provinsi' => 'Jawa Barat',
                'kode_pos' => '40111',
                'latitude' => '-6.917464',
                'longitude' => '107.619123',
            ])
            ->assertRedirectToRoute('penjual.profile.edit');

        $profile->refresh();
        $this->assertDatabaseHas('seller_profiles', [
            'id' => $profile->id,
            'nama_toko' => 'Nama toko baru',
            'telepon' => '081234567890',
            'kota' => 'Bandung',
            'bank' => 'BCA',
            'no_rekening' => '1234567890',
            'atas_nama' => 'Alya Putri',
            'payout_method' => 'bank',
            'kategori_barang' => 'Fashion',
        ]);
        $this->assertEquals(-6.917464, (float) $profile->latitude);
        $this->assertEquals(107.619123, (float) $profile->longitude);
    }

    public function test_seller_location_coordinates_are_validated_and_map_picker_is_available(): void
    {
        $seller = User::factory()->create([
            'role' => 'penjual',
            'email_verified_at' => now(),
        ]);
        SellerProfile::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Toko Peta',
        ]);

        $response = $this->actingAs($seller)
            ->get(route('penjual.profile.edit'))
            ->assertOk()
            ->assertSee('Titik lokasi toko')
            ->assertSee('seller-profile-map');

        if (! config('services.google_maps.key')) {
            $response->assertSee('GOOGLE_MAPS_API_KEY');
        } else {
            $response->assertSee('initSellerProfileMap');
        }

        $this->actingAs($seller)
            ->from(route('penjual.profile.edit'))
            ->put(route('penjual.profile.update'), [
                'nama_toko' => 'Toko Peta',
                'latitude' => '91',
                'longitude' => '200',
            ])
            ->assertSessionHasErrors(['latitude', 'longitude']);
    }

    public function test_new_products_are_hidden_until_admin_approves_them(): void
    {
        $seller = User::factory()->create([
            'role' => 'penjual',
            'email_verified_at' => now(),
        ]);
        SellerProfile::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Toko Disetujui',
            'is_verified' => true,
            'identity_verification_status' => 'approved',
        ]);
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        config(['admin.email' => $admin->email]);
        $buyer = User::factory()->create([
            'role' => 'pembeli',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($seller)
            ->post(route('penjual.products.store'), [
                'nama' => 'Lampu meja preloved',
                'deskripsi' => 'Lampu masih berfungsi baik.',
                'harga' => 45000,
                'stok' => 2,
                'berat' => 800,
                'kategori' => 'Elektronik',
            ])
            ->assertRedirectToRoute('penjual.products.index');

        $product = Product::query()->where('nama', 'Lampu meja preloved')->firstOrFail();
        $this->assertSame('pending', $product->approval_status);

        $this->get(route('home'))
            ->assertDontSee('Lampu meja preloved');

        $this->actingAs($admin)
            ->get(route('admin.product-approvals.index'))
            ->assertOk()
            ->assertSee('Lampu meja preloved');

        $this->actingAs($buyer)
            ->get(route('produk.show', $product))
            ->assertNotFound();

        $this->actingAs($buyer)
            ->get(route('pembeli.checkout', $product))
            ->assertNotFound();

        $this->actingAs($admin)
            ->post(route('admin.product-approvals.review', $product), [
                'decision' => 'approved',
            ])
            ->assertRedirect();

        $this->get(route('home'))
            ->assertSee('Lampu meja preloved');

        $this->actingAs($seller)
            ->patch(route('penjual.products.update', $product), [
                'nama' => 'Lampu meja diperbarui',
                'deskripsi' => 'Lampu telah dibersihkan.',
                'harga' => 47000,
                'berat' => 800,
                'kategori' => 'Elektronik',
            ])
            ->assertRedirectToRoute('penjual.products.index');

        $this->get(route('home'))
            ->assertDontSee('Lampu meja diperbarui');

        $this->assertDatabaseHas('products', [
            'id' => $product->id,
            'approval_status' => 'pending',
        ]);
    }

    public function test_product_rejection_requires_a_note_and_is_visible_to_the_seller(): void
    {
        $seller = User::factory()->create([
            'role' => 'penjual',
            'email_verified_at' => now(),
        ]);
        SellerProfile::create([
            'user_id' => $seller->id,
            'nama_toko' => 'Toko Ditinjau',
            'is_verified' => true,
        ]);
        $product = Product::create([
            'seller_id' => $seller->id,
            'nama' => 'Barang menunggu review',
            'harga' => 25000,
            'stok' => 1,
            'berat' => 500,
            'approval_status' => 'pending',
        ]);
        $admin = User::factory()->create([
            'role' => 'admin',
            'email_verified_at' => now(),
        ]);
        config(['admin.email' => $admin->email]);

        $this->actingAs($admin)
            ->from(route('admin.product-approvals.index'))
            ->post(route('admin.product-approvals.review', $product), [
                'decision' => 'rejected',
            ])
            ->assertRedirect(route('admin.product-approvals.index'))
            ->assertSessionHasErrors('approval_note');

        $this->actingAs($admin)
            ->post(route('admin.product-approvals.review', $product), [
                'decision' => 'rejected',
                'approval_note' => 'Tambahkan informasi kondisi barang.',
            ])
            ->assertRedirect();

        $this->actingAs($seller)
            ->get(route('penjual.products.index'))
            ->assertOk()
            ->assertSee('Perlu diperbaiki')
            ->assertSee('Tambahkan informasi kondisi barang.');
    }
}
