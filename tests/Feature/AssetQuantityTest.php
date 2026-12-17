<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AssetQuantityTest extends TestCase
{
    use RefreshDatabase;

    public function test_manual_asset_quantity_is_saved_and_used_for_inventory_totals(): void
    {
        $operator = $this->account('operational_staff', 'ops-assets@example.test');
        $manager = $this->account('operation_manager', 'manager-assets@example.test');

        $this->actingAs($operator)
            ->post(route('operational.assets.store'), [
                'asset_code' => 'PRINTER-01',
                'name' => 'Printer Kantor',
                'quantity' => 3,
                'condition' => 'good',
                'acquisition_value' => 2500000,
                'status' => 'active',
            ])
            ->assertRedirect(route('operational.assets.index'));

        $this->assertDatabaseHas('assets', [
            'asset_code' => 'PRINTER-01',
            'quantity' => 3,
            'acquisition_value' => 2500000,
        ]);

        $this->actingAs($operator)
            ->get(route('operational.assets.index'))
            ->assertOk()
            ->assertSee('3 unit aset sesuai filter')
            ->assertSee('Rp 7.500.000');

        $this->actingAs($manager)
            ->get(route('manager.reports.assets'))
            ->assertOk()
            ->assertSee('Unduh CSV')
            ->assertSee('3')
            ->assertSee('Rp 7.500.000');

        $csvResponse = $this->actingAs($manager)->get(route('manager.reports.assets.export', [
            'search' => 'PRINTER',
            'condition' => 'good',
        ]));

        $csvResponse->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString('PRINTER-01', $csvResponse->streamedContent());
        $this->assertStringContainsString('7500000.00', $csvResponse->streamedContent());

        $this->actingAs($operator)
            ->from(route('operational.assets.create'))
            ->post(route('operational.assets.store'), [
                'asset_code' => 'PRINTER-02',
                'name' => 'Printer Kantor',
                'quantity' => 2,
                'serial_number' => 'SN-ONE-ONLY',
                'condition' => 'good',
                'status' => 'active',
            ])
            ->assertSessionHasErrors('serial_number');

        $this->assertDatabaseMissing('assets', ['asset_code' => 'PRINTER-02']);
    }

    private function account(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role),
            'username' => str_replace(['@', '.'], '-', $email),
            'email' => $email,
            'company_name' => 'BFI Finance · Cabang Jakarta Timur',
            'password' => 'StrongPassword123',
            'role' => $role,
            'status' => 'active',
        ]);
    }
}
