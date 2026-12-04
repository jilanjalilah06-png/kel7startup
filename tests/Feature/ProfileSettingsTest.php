<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_displays_buyer_balance_notice_order_history_and_settings(): void
    {
        $buyer = User::factory()->create([
            'name' => 'Alya Putri',
            'role' => 'pembeli',
        ]);

        $this->actingAs($buyer)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Alya Putri')
            ->assertSee('Saldo pembeli belum tersedia')
            ->assertSee('Riwayat pesanan')
            ->assertSee('Pengaturan akun')
            ->assertSee(route('profile.settings.update'), false);
    }

    public function test_profile_settings_can_update_name_without_changing_password(): void
    {
        $user = User::factory()->create([
            'name' => 'Nama Lama',
            'password' => 'current-password',
        ]);
        $originalPassword = $user->fresh()->password;

        $this->actingAs($user)
            ->put(route('profile.settings.update'), [
                'name' => 'Nama Baru',
                'current_password' => '',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirectToRoute('profile')
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $user->fresh()->name);
        $this->assertSame($originalPassword, $user->fresh()->password);
    }

    public function test_unverified_user_can_access_and_update_profile_settings(): void
    {
        $user = User::factory()->unverified()->create([
            'role' => 'pembeli',
            'name' => 'Nama Lama',
        ]);

        $this->actingAs($user)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('KELENGKAPAN AKUN');

        $this->actingAs($user)
            ->put(route('profile.settings.update'), [
                'name' => 'Nama Baru',
                'current_password' => '',
                'password' => '',
                'password_confirmation' => '',
            ])
            ->assertRedirectToRoute('profile')
            ->assertSessionHasNoErrors();

        $this->assertSame('Nama Baru', $user->fresh()->name);
    }

    public function test_profile_settings_require_the_current_password_to_change_password(): void
    {
        $user = User::factory()->create(['password' => 'current-password']);

        $this->actingAs($user)
            ->from(route('profile'))
            ->put(route('profile.settings.update'), [
                'name' => $user->name,
                'current_password' => 'wrong-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertSessionHasErrors('current_password');

        $this->assertTrue(password_verify('current-password', $user->fresh()->password));
    }

    public function test_profile_settings_can_change_password_after_current_password_validation(): void
    {
        $user = User::factory()->create(['password' => 'current-password']);

        $this->actingAs($user)
            ->put(route('profile.settings.update'), [
                'name' => $user->name,
                'current_password' => 'current-password',
                'password' => 'new-password',
                'password_confirmation' => 'new-password',
            ])
            ->assertRedirectToRoute('profile')
            ->assertSessionHasNoErrors();

        $this->assertTrue(password_verify('new-password', $user->fresh()->password));
    }

    public function test_seller_profile_links_to_their_existing_wallet_balance(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);
        $seller->wallet()->create([
            'saldo_available' => 75000,
            'saldo_pending' => 25000,
        ]);

        $this->actingAs($seller)
            ->get(route('profile'))
            ->assertOk()
            ->assertSee('Saldo tersedia: <strong>Rp75.000</strong>', false)
            ->assertSee('Saldo ditahan: Rp25.000')
            ->assertSee(route('penjual.dompet'), false);
    }
}
