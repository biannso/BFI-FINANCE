<?php

namespace Tests\Feature;

use App\Models\AtkItem;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorManagementStatusTest extends TestCase
{
    use RefreshDatabase;

    public function test_operational_staff_can_activate_and_deactivate_vendor_login_with_email_search(): void
    {
        $operator = User::create(['name' => 'Operator', 'company_name' => 'Cabang Timur', 'username' => 'operator', 'email' => 'operator@example.test', 'password' => 'StrongPassword123', 'role' => 'operational_staff', 'status' => 'active']);
        $vendorUser = User::create(['name' => 'Vendor User', 'company_name' => null, 'username' => 'rifqivendor', 'email' => 'rifqivendor@mail.com', 'password' => 'StrongPassword123', 'role' => 'vendor', 'status' => 'inactive']);
        $vendor = Vendor::create(['vendor_code' => 'VEN-00001', 'user_id' => $vendorUser->id, 'name' => 'Rifqi Vendor', 'email' => 'rifqivendor@mail.com', 'status' => 'inactive']);

        $this->actingAs($operator)->get(route('support.vendors.index', ['search' => 'rifqivendor@mail.com']))->assertOk()->assertSee('Rifqi Vendor')->assertSee('Aktifkan');
        $this->post(route('support.vendors.toggle-status', $vendor))->assertRedirect(route('support.vendors.index'));
        $this->assertDatabaseHas('vendors', ['id' => $vendor->id, 'status' => 'active']);
        $this->assertDatabaseHas('users', ['id' => $vendorUser->id, 'status' => 'active']);
        $this->post(route('support.vendors.toggle-status', $vendor))->assertRedirect(route('support.vendors.index'));
        $this->assertDatabaseHas('vendors', ['id' => $vendor->id, 'status' => 'inactive']);
        $this->assertDatabaseHas('users', ['id' => $vendorUser->id, 'status' => 'inactive']);
    }

    public function test_stock_mutation_dropdown_loads_active_catalog_items_independently_of_table_filters(): void
    {
        $operator = User::create(['name' => 'Operator', 'company_name' => 'Cabang Timur', 'username' => 'operator2', 'email' => 'operator2@example.test', 'password' => 'StrongPassword123', 'role' => 'operational_staff', 'status' => 'active']);
        $item = AtkItem::create(['code' => 'ATK-DROPDOWN', 'name' => 'Map Dropdown', 'category' => 'Arsip', 'unit' => 'Buah', 'stock' => 0, 'minimum_stock' => 0, 'status' => 'active', 'created_by' => $operator->id]);

        $this->actingAs($operator)->get(route('operational.stock.index', ['search' => 'does-not-match']))
            ->assertOk()->assertSee('value="'.$item->id.'"', false)->assertSee('Map Dropdown');
    }
}
