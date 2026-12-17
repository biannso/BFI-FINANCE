<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorVerificationTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_reject_a_pending_vendor_from_access_management(): void
    {
        $manager = User::create([
            'name' => 'Ratna Wijaya',
            'username' => 'ratna-manager',
            'email' => 'ratna@example.test',
            'password' => 'StrongPassword123',
            'role' => 'operation_manager',
            'status' => 'active',
        ]);
        $vendor = User::create([
            'name' => 'Vendor Test',
            'company_name' => 'PT Vendor Test',
            'username' => 'vendor-test',
            'email' => 'vendor@example.test',
            'password' => 'StrongPassword123',
            'role' => 'vendor',
            'status' => 'pending',
        ]);

        $this->actingAs($manager)
            ->get(route('manager.accounts.vendors'))
            ->assertOk()
            ->assertSee('Tolak')
            ->assertSee('Konfirmasi Penolakan')
            ->assertSee('Alasan penolakan');

        $this->actingAs($manager)
            ->post(route('manager.accounts.vendors.review', $vendor), [
                'decision' => 'reject',
                'review_note' => 'Dokumen perusahaan tidak sesuai.',
            ])
            ->assertRedirect(route('manager.accounts.vendors'))
            ->assertSessionHas('status', 'Pendaftaran Vendor ditolak.');

        $this->assertDatabaseHas('users', [
            'id' => $vendor->id,
            'role' => 'vendor',
            'status' => 'inactive',
        ]);
        $this->assertDatabaseHas('account_activities', [
            'target_user_id' => $vendor->id,
            'action' => 'vendor_rejected',
        ]);
    }
}
