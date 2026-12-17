<?php

namespace Tests\Feature;

use App\Models\AccountActivity;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class VendorManagementControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_operational_staff_creates_a_vendor_login_with_a_one_time_password(): void
    {
        $operator = $this->account('operational_staff', 'vendor-creator@example.test');

        $response = $this->actingAs($operator)->post(route('support.vendors.store'), [
            'name' => 'Vendor Baru',
            'contact_person' => 'Kontak Vendor',
            'email' => 'login@vendor.test',
            'phone' => '08123456789',
            'address' => 'Jakarta',
            'username' => 'vendorbaru',
            'password' => 'VendorPass1234',
            'password_confirmation' => 'VendorPass1234',
        ]);

        $vendor = Vendor::query()->with('user')->firstOrFail();
        $response->assertRedirect(route('support.vendors.password.show', $vendor));
        $this->assertSame('vendor', $vendor->user->role);
        $this->assertSame('active', $vendor->user->status);
        $this->assertTrue($vendor->user->password_reset_required);
        $this->assertTrue(Hash::check('VendorPass1234', $vendor->user->password));

        $credentialPage = $this->get(route('support.vendors.password.show', $vendor));
        $credentialPage->assertOk()->assertSee('login@vendor.test')->assertSee('vendorbaru')->assertSee('VendorPass1234');

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => 'login@vendor.test', 'password' => 'VendorPass1234'])
            ->assertRedirect(route('account.password.change'));
        $this->put(route('account.password.update'), [
            'current_password' => 'VendorPass1234',
            'password' => 'VendorChanged987',
            'password_confirmation' => 'VendorChanged987',
        ])->assertRedirect(route('vendor.dashboard'));
        $this->assertDatabaseHas('users', ['id' => $vendor->user->id, 'password_reset_required' => false]);
    }

    public function test_operational_staff_can_reset_an_active_vendor_password_and_the_new_password_is_one_time(): void
    {
        $operator = $this->account('operational_staff', 'vendor-resetter@example.test');
        $vendorUser = $this->account('vendor', 'reset@vendor.test');
        $vendor = Vendor::create(['vendor_code' => 'VEN-00001', 'user_id' => $vendorUser->id, 'name' => 'Vendor Reset', 'email' => $vendorUser->email, 'status' => 'active']);

        $response = $this->actingAs($operator)->post(route('support.vendors.reset-password', $vendor));

        $response->assertRedirect(route('support.vendors.password.show', $vendor));
        $credentialPage = $this->get(route('support.vendors.password.show', $vendor));
        $credentialPage->assertOk()->assertSee('Kata sandi sementara dibuat');
        preg_match('/<code id="temporary-password">([^<]+)<\/code>/', $credentialPage->getContent(), $matches);
        $this->assertArrayHasKey(1, $matches);
        $temporaryPassword = $matches[1];
        $vendorUser->refresh();
        $this->assertTrue(Hash::check($temporaryPassword, $vendorUser->password));
        $this->assertTrue($vendorUser->password_reset_required);

        $this->post(route('logout'));
        $this->post(route('login.store'), ['email' => $vendorUser->email, 'password' => $temporaryPassword])
            ->assertRedirect(route('account.password.change'));
    }

    public function test_editing_a_vendor_with_an_existing_login_does_not_require_a_new_password(): void
    {
        $operator = $this->account('operational_staff', 'vendor-editor@example.test');
        $vendorUser = $this->account('vendor', 'edit@vendor.test');
        $vendor = Vendor::create(['vendor_code' => 'VEN-00007', 'user_id' => $vendorUser->id, 'name' => 'Vendor Lama', 'email' => $vendorUser->email, 'status' => 'active']);

        $this->actingAs($operator)->put(route('support.vendors.update', $vendor), [
            'name' => 'Vendor Diperbarui',
            'contact_person' => 'Kontak Baru',
            'email' => 'updated@vendor.test',
            'phone' => '08120000000',
            'address' => 'Bandung',
            'username' => $vendorUser->username,
        ])->assertRedirect(route('support.vendors.index'));

        $this->assertDatabaseHas('vendors', ['id' => $vendor->id, 'name' => 'Vendor Diperbarui', 'email' => 'updated@vendor.test']);
        $this->assertDatabaseHas('users', ['id' => $vendorUser->id, 'name' => 'Kontak Baru', 'email' => 'updated@vendor.test']);
        $this->assertTrue(Hash::check('StrongPassword123', $vendorUser->fresh()->password));
    }

    public function test_operational_staff_can_permanently_delete_a_vendor_and_preserve_order_history(): void
    {
        $operator = $this->account('operational_staff', 'vendor-archiver@example.test');
        $vendorUser = $this->account('vendor', 'archived@vendor.test');
        $vendor = Vendor::create(['vendor_code' => 'VEN-00002', 'user_id' => $vendorUser->id, 'name' => 'Vendor Arsip', 'email' => $vendorUser->email, 'status' => 'active']);
        $purchase = PurchaseRequest::create(['submitted_by' => $operator->id, 'vendor_id' => $vendor->id, 'status' => 'completed', 'total_amount' => 1000]);

        $this->actingAs($operator)->delete(route('support.vendors.destroy', $vendor))
            ->assertRedirect(route('support.vendors.index'));

        $this->assertDatabaseMissing('vendors', ['id' => $vendor->id]);
        $this->assertDatabaseMissing('users', ['id' => $vendorUser->id]);
        $this->assertDatabaseHas('purchase_requests', ['id' => $purchase->id, 'vendor_id' => null, 'vendor_name' => 'Vendor Arsip', 'vendor_code' => 'VEN-00002']);
        $this->assertSame('Vendor Arsip', $purchase->fresh()->vendor_display_name);
    }

    public function test_operational_staff_cannot_delete_a_vendor_with_an_open_order(): void
    {
        $operator = $this->account('operational_staff', 'vendor-open-order@example.test');
        $vendor = Vendor::create(['vendor_code' => 'VEN-00003', 'name' => 'Vendor Pesanan', 'status' => 'active']);
        PurchaseRequest::create(['submitted_by' => $operator->id, 'vendor_id' => $vendor->id, 'status' => 'shipped', 'total_amount' => 1000]);

        $this->actingAs($operator)->delete(route('support.vendors.destroy', $vendor))
            ->assertSessionHasErrors('vendor');

        $this->assertDatabaseHas('vendors', ['id' => $vendor->id, 'status' => 'active']);
    }

    public function test_operational_staff_can_permanently_delete_a_vendor_without_history(): void
    {
        $operator = $this->account('operational_staff', 'vendor-delete@example.test');
        $vendorUser = $this->account('vendor', 'delete@vendor.test');
        $vendor = Vendor::create(['vendor_code' => 'VEN-00005', 'user_id' => $vendorUser->id, 'name' => 'Vendor Tanpa Riwayat', 'email' => $vendorUser->email, 'status' => 'active']);

        $this->actingAs($operator)->delete(route('support.vendors.destroy', $vendor))
            ->assertRedirect(route('support.vendors.index'));

        $this->assertDatabaseMissing('vendors', ['id' => $vendor->id]);
        $this->assertDatabaseMissing('users', ['id' => $vendorUser->id]);
    }

    public function test_vendor_with_account_audit_is_deleted_and_login_account_is_retained_as_inactive(): void
    {
        $operator = $this->account('operational_staff', 'vendor-audit@example.test');
        $manager = $this->account('operation_manager', 'vendor-audit-manager@example.test');
        $vendorUser = $this->account('vendor', 'audit@vendor.test');
        $vendor = Vendor::create(['vendor_code' => 'VEN-00006', 'user_id' => $vendorUser->id, 'name' => 'Vendor Ada Audit', 'email' => $vendorUser->email, 'status' => 'active']);
        AccountActivity::create(['manager_id' => $manager->id, 'target_user_id' => $vendorUser->id, 'action' => 'vendor_approved']);

        $this->actingAs($operator)->delete(route('support.vendors.destroy', $vendor))
            ->assertRedirect(route('support.vendors.index'));

        $this->assertDatabaseMissing('vendors', ['id' => $vendor->id]);
        $this->assertDatabaseHas('users', ['id' => $vendorUser->id, 'status' => 'inactive']);
        $this->assertDatabaseHas('account_activities', ['target_user_id' => $vendorUser->id, 'action' => 'vendor_approved']);
    }

    public function test_manager_cannot_use_operational_vendor_account_actions(): void
    {
        $manager = $this->account('operation_manager', 'vendor-manager@example.test');
        $vendorUser = $this->account('vendor', 'protected@vendor.test');
        $vendor = Vendor::create(['vendor_code' => 'VEN-00004', 'user_id' => $vendorUser->id, 'name' => 'Vendor Terlindungi', 'email' => $vendorUser->email, 'status' => 'active']);

        $this->actingAs($manager)->post(route('support.vendors.reset-password', $vendor))->assertForbidden();

        $this->assertDatabaseHas('users', ['id' => $vendorUser->id, 'password_reset_required' => false]);
    }

    private function account(string $role, string $email): User
    {
        return User::create([
            'name' => $role,
            'company_name' => $role === 'operational_staff' ? 'Cabang Timur' : null,
            'username' => str_replace(['@', '.'], '', $email),
            'email' => $email,
            'password' => 'StrongPassword123',
            'role' => $role,
            'status' => 'active',
        ]);
    }
}
