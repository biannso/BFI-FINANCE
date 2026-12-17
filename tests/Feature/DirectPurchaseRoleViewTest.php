<?php

namespace Tests\Feature;

use App\Models\DirectPurchase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DirectPurchaseRoleViewTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_history_links_to_manager_detail_and_renders_manager_navigation(): void
    {
        $manager = $this->account('operation_manager');
        $purchase = $this->directPurchase($this->account('operational_staff'));

        $this->actingAs($manager)
            ->get(route('manager.direct-purchases.index'))
            ->assertOk()
            ->assertSee(route('manager.direct-purchases.show', $purchase), false);

        $this->get(route('manager.direct-purchases.show', $purchase))
            ->assertOk()
            ->assertSee('id="manager-sidebar"', false)
            ->assertSee('Operational Manager')
            ->assertSee(route('manager.direct-purchases.index'), false)
            ->assertDontSee('Penerimaan Barang');
    }

    public function test_operational_staff_direct_purchase_detail_keeps_operational_navigation(): void
    {
        $operator = $this->account('operational_staff');
        $purchase = $this->directPurchase($operator);

        $this->actingAs($operator)
            ->get(route('operational.direct-purchases.show', $purchase))
            ->assertOk()
            ->assertSee('id="app-sidebar"', false)
            ->assertSee('Operational Staff')
            ->assertSee('Penerimaan Barang')
            ->assertDontSee('Operational Manager');
    }

    private function account(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'company_name' => 'Jakarta Timur',
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'StrongPassword123',
            'role' => $role,
            'status' => 'active',
        ]);
    }

    private function directPurchase(User $creator): DirectPurchase
    {
        return DirectPurchase::create([
            'purchase_number' => 'PL-2026-'.fake()->unique()->numerify('#####'),
            'created_by' => $creator->id,
            'item_name' => 'Mobil',
            'item_type' => 'asset',
            'quantity' => 1,
            'unit' => 'unit',
            'unit_price' => 7000,
            'total_amount' => 7000,
            'seller_name' => 'Honda',
            'purchased_on' => now()->toDateString(),
        ]);
    }
}
