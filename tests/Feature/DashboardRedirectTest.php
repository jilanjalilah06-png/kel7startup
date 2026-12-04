<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardRedirectTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_is_redirected_to_the_admin_dashboard(): void
    {
        $admin = User::factory()->create(['role' => 'admin']);

        $response = $this->actingAs($admin)->get(route('dashboard'));

        $response->assertRedirectToRoute('admin.dashboard');
    }

    public function test_seller_is_redirected_to_the_seller_dashboard(): void
    {
        $seller = User::factory()->create(['role' => 'penjual']);

        $response = $this->actingAs($seller)->get(route('dashboard'));

        $response->assertRedirectToRoute('penjual.dashboard');
    }

    public function test_buyer_is_redirected_to_the_homepage(): void
    {
        $buyer = User::factory()->create(['role' => 'pembeli']);

        $response = $this->actingAs($buyer)->get(route('dashboard'));

        $response->assertRedirectToRoute('home');
    }
}
