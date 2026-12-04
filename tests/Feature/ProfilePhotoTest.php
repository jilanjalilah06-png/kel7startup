<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ProfilePhotoTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_can_upload_and_replace_their_profile_photo(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'pembeli']);

        $this->actingAs($user)
            ->put(route('profile.photo.update'), [
                'profile_photo' => UploadedFile::fake()->image('first-photo.jpg'),
            ])
            ->assertRedirectToRoute('profile')
            ->assertSessionHasNoErrors();

        $user->refresh();
        $firstPhotoPath = $user->profile_photo_path;
        $this->assertNotNull($firstPhotoPath);
        $this->assertTrue(Storage::disk('public')->exists($firstPhotoPath));

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('profile-avatar profile-avatar-image')
            ->assertSee('Pesanan Saya')
            ->assertSee('Belum Bayar')
            ->assertSee('Dikemas')
            ->assertSee('Dikirim')
            ->assertSee('Beri Penilaian')
            ->assertSee(asset('storage/'.$firstPhotoPath), false);

        $this->actingAs($user)
            ->put(route('profile.photo.update'), [
                'profile_photo' => UploadedFile::fake()->image('replacement-photo.png'),
            ])
            ->assertRedirectToRoute('profile')
            ->assertSessionHasNoErrors();

        $user->refresh();
        $this->assertNotSame($firstPhotoPath, $user->profile_photo_path);
        $this->assertFalse(Storage::disk('public')->exists($firstPhotoPath));
        $this->assertTrue(Storage::disk('public')->exists($user->profile_photo_path));
    }

    public function test_profile_photo_upload_rejects_non_image_files(): void
    {
        Storage::fake('public');
        $user = User::factory()->create(['role' => 'pembeli']);

        $this->actingAs($user)
            ->from(route('profile'))
            ->put(route('profile.photo.update'), [
                'profile_photo' => UploadedFile::fake()->create('document.txt', 10, 'text/plain'),
            ])
            ->assertSessionHasErrors('profile_photo');

        $this->assertNull($user->fresh()->profile_photo_path);
        $this->assertSame([], Storage::disk('public')->allFiles());
    }

    public function test_buyer_profile_order_shortcuts_show_counts_and_filter_orders(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);
        $otherBuyer = User::factory()->create(['role' => 'pembeli']);
        $statuses = ['unpaid', 'paid', 'shipped', 'completed'];

        foreach ($statuses as $index => $status) {
            Order::query()->create([
                'kode_order' => 'RLP-PROFILE-'.$index,
                'buyer_id' => $buyer->id,
                'total' => 25000,
                'ongkir' => 5000,
                'alamat_kirim' => 'Jalan Merdeka nomor '.$index,
                'status' => $status,
            ]);
        }

        Order::query()->create([
            'kode_order' => 'RLP-OTHER-BUYER',
            'buyer_id' => $otherBuyer->id,
            'total' => 25000,
            'ongkir' => 5000,
            'alamat_kirim' => 'Jalan lain nomor 5',
            'status' => 'unpaid',
        ]);

        $this->actingAs($buyer)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee(route('pembeli.pesanan', ['status' => 'unpaid']), false)
            ->assertSee(route('pembeli.pesanan', ['status' => 'paid']), false)
            ->assertSee(route('pembeli.pesanan', ['status' => 'shipped']), false)
            ->assertSee(route('pembeli.pesanan', ['status' => 'completed']), false);

        foreach ($statuses as $index => $status) {
            $this->actingAs($buyer)
                ->get(route('pembeli.pesanan', ['status' => $status]))
                ->assertOk()
                ->assertSee('RLP-PROFILE-'.$index)
                ->assertDontSee('RLP-OTHER-BUYER');
        }
    }
}
