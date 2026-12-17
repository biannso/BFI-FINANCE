<?php

namespace Tests\Feature;

use App\Models\NeedRequest;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class VendorOrderControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_vendor_cannot_view_another_vendors_order(): void
    {
        $vendorUser = $this->account('vendor', 'own@example.test');
        $otherVendorUser = $this->account('vendor', 'other@example.test');
        $submitter = $this->account('operational_staff', 'ops@example.test');
        $requester = $this->account('support_staff', 'support@example.test');
        $vendor = Vendor::create(['vendor_code' => 'VND-00001', 'user_id' => $vendorUser->id, 'name' => 'Vendor A', 'status' => 'active']);
        $otherVendor = Vendor::create(['vendor_code' => 'VND-00002', 'user_id' => $otherVendorUser->id, 'name' => 'Vendor B', 'status' => 'active']);
        $need = NeedRequest::create(['user_id' => $requester->id, 'department' => 'Finance', 'required_on' => now()->addWeek()->toDateString(), 'reason' => 'Kebutuhan kantor', 'status' => 'approved']);
        $order = PurchaseRequest::create(['need_request_id' => $need->id, 'submitted_by' => $submitter->id, 'vendor_id' => $otherVendor->id, 'procurement_number' => 'PNG-2026-00001', 'status' => 'forwarded', 'total_amount' => 1000]);
        $visibleOrder = PurchaseRequest::create(['need_request_id' => $need->id, 'submitted_by' => $submitter->id, 'vendor_id' => $vendor->id, 'procurement_number' => 'PNG-2026-00002', 'status' => 'forwarded', 'total_amount' => 1000]);

        $this->actingAs($vendorUser)->get('/vendor/orders/'.$order->id)->assertNotFound();
        $this->post('/vendor/orders/'.$order->id.'/ship')->assertNotFound();
        $this->get('/vendor/orders/'.$visibleOrder->id)->assertOk()->assertSee('PNG-2026-00002');
    }

    public function test_vendor_can_ship_a_forwarded_order_for_operational_receipt(): void
    {
        $vendorUser = $this->account('vendor', 'ship-vendor@example.test');
        $submitter = $this->account('operational_staff', 'ship-ops@example.test');
        $requester = $this->account('support_staff', 'ship-support@example.test');
        $vendor = Vendor::create(['vendor_code' => 'VND-SHIP-01', 'user_id' => $vendorUser->id, 'name' => 'Vendor Kirim', 'status' => 'active']);
        $need = NeedRequest::create(['user_id' => $requester->id, 'department' => 'Finance', 'required_on' => now()->addWeek()->toDateString(), 'reason' => 'Kebutuhan kantor', 'status' => 'approved']);
        $order = PurchaseRequest::create(['need_request_id' => $need->id, 'submitted_by' => $submitter->id, 'vendor_id' => $vendor->id, 'procurement_number' => 'PNG-SHIP-00001', 'status' => 'forwarded', 'total_amount' => 1000]);

        $this->actingAs($vendorUser)
            ->get('/vendor/orders')
            ->assertOk()
            ->assertSee('Kirim Pesanan');
        $this->get('/vendor/orders/'.$order->id)
            ->assertOk()
            ->assertSee('Kirim Pesanan');

        $this->post('/vendor/orders/'.$order->id.'/ship')
            ->assertRedirect('/vendor/orders/'.$order->id)
            ->assertSessionHas('status', 'Status pesanan berubah menjadi sedang dikirim.');
        $this->assertDatabaseHas('purchase_requests', ['id' => $order->id, 'status' => 'shipped']);
        $this->assertDatabaseHas('activity_logs', ['action' => 'procurement_shipped_by_vendor', 'entity_id' => $order->id]);

        $this->actingAs($submitter)->get('/operational/receipts')->assertOk()->assertDontSee('PNG-SHIP-00001');
        $this->actingAs($vendorUser)->post('/vendor/orders/'.$order->id.'/arrive')
            ->assertRedirect('/vendor/orders/'.$order->id)
            ->assertSessionHas('status', 'Pesanan ditandai sudah sampai. Operasional dapat mencatat penerimaan.');
        $this->assertDatabaseHas('purchase_requests', ['id' => $order->id, 'status' => 'arrived']);

        $this->actingAs($submitter)
            ->get('/operational/receipts')
            ->assertOk()
            ->assertSee('PNG-SHIP-00001')
            ->assertSee('Pesanan sampai');
    }

    private function account(string $role, string $email): User
    {
        return User::create(['name' => $role, 'company_name' => 'Cabang Timur', 'username' => str_replace(['@', '.'], '', $email), 'email' => $email, 'password' => 'StrongPassword123', 'role' => $role, 'status' => 'active']);
    }
}
