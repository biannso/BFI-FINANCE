<?php

namespace Tests\Feature;

use App\Models\NeedRequest;
use App\Models\NeedRequestItem;
use App\Models\ProcurementApprovalHistory;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProcurementApprovalControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_approval_is_recorded_before_operational_staff_forwards_order(): void
    {
        $manager = $this->account('operation_manager', 'manager@example.test');
        $operator = $this->account('operational_staff', 'operator@example.test');
        $support = $this->account('support_staff', 'support@example.test');
        $vendor = Vendor::create(['vendor_code' => 'VND-00001', 'name' => 'Vendor A', 'status' => 'active']);
        $need = NeedRequest::create(['user_id' => $support->id, 'department' => 'Finance', 'required_on' => now()->addWeek()->toDateString(), 'reason' => 'Kebutuhan kantor', 'status' => 'submitted', 'inspection_status' => 'checked']);
        $purchase = PurchaseRequest::create(['need_request_id' => $need->id, 'submitted_by' => $operator->id, 'vendor_id' => $vendor->id, 'procurement_number' => 'PNG-2026-00001', 'status' => 'submitted', 'total_amount' => 25000]);

        $this->actingAs($manager)->post('/manager/procurements/'.$purchase->id.'/decision', ['decision' => 'approved'])
            ->assertRedirect('/manager/procurements/'.$purchase->id);
        $this->get('/manager/procurements')
            ->assertOk()
            ->assertSee('Persetujuan Pengadaan Mandiri')
            ->assertSee('class="nav-link active"', false);
        $this->get('/manager/procurements/'.$purchase->id)
            ->assertOk()
            ->assertSee('Kembali ke Persetujuan Pengadaan')
            ->assertSee('status-pill status-approved', false)
            ->assertSee('Riwayat Keputusan')
            ->assertDontSee('Setujui Pengadaan');
        $this->get('/manager/reports/assets')->assertOk();
        $this->get('/manager/reports/expenses')->assertOk();
        $this->assertDatabaseHas('purchase_requests', ['id' => $purchase->id, 'status' => 'approved', 'approved_by' => $manager->id]);
        $this->assertSame(1, ProcurementApprovalHistory::query()->where('purchase_request_id', $purchase->id)->count());

        $this->actingAs($operator)->post('/operational/procurement/'.$purchase->id.'/forward')->assertSessionHas('status');
        $this->assertDatabaseHas('purchase_requests', ['id' => $purchase->id, 'status' => 'forwarded', 'forwarded_by' => $operator->id]);
    }

    public function test_operational_staff_can_save_and_submit_a_procurement_draft(): void
    {
        $operator = $this->account('operational_staff', 'draft-operator@example.test');
        $support = $this->account('support_staff', 'draft-support@example.test');
        $vendor = Vendor::create(['vendor_code' => 'VND-00002', 'name' => 'Vendor B', 'status' => 'active']);
        $need = NeedRequest::create(['user_id' => $support->id, 'department' => 'Finance', 'required_on' => now()->addWeek()->toDateString(), 'reason' => 'Kebutuhan kantor', 'status' => 'submitted', 'inspection_status' => 'checked']);
        $needItem = NeedRequestItem::create(['need_request_id' => $need->id, 'item_name' => 'Kertas A4', 'unit' => 'rim', 'quantity' => 2]);

        $this->actingAs($operator)->post('/support/procurement/'.$need->id, ['submit_action' => 'draft', 'vendor_id' => $vendor->id, 'prices' => [$needItem->id => 25000]])
            ->assertRedirect('/support/procurement');
        $purchase = PurchaseRequest::query()->firstOrFail();
        $this->assertDatabaseHas('purchase_requests', ['id' => $purchase->id, 'status' => 'draft', 'total_amount' => 50000]);
        $this->get('/support/procurement/'.$purchase->id.'/draft')->assertOk();

        $this->put('/support/procurement/'.$purchase->id.'/draft', ['submit_action' => 'submit', 'vendor_id' => $vendor->id, 'prices' => [$needItem->id => 25000]])
            ->assertRedirect('/support/procurement');
        $this->assertDatabaseHas('purchase_requests', ['id' => $purchase->id, 'status' => 'submitted']);
        $this->assertDatabaseHas('need_requests', ['id' => $need->id, 'procurement_status' => 'submitted']);

        $manager = $this->account('operation_manager', 'draft-manager@example.test');
        $this->actingAs($manager)->post('/manager/procurements/'.$purchase->id.'/decision', ['decision' => 'revision', 'comment' => 'Lampirkan rincian harga pembanding.'])
            ->assertRedirect('/manager/procurements/'.$purchase->id);
        $this->assertDatabaseHas('purchase_requests', ['id' => $purchase->id, 'status' => 'revision']);
        $this->actingAs($operator)->get('/support/procurement/'.$purchase->id.'/revise')->assertOk()->assertSee('Lampirkan rincian harga pembanding.');
        $this->put('/support/procurement/'.$purchase->id.'/revise', ['vendor_id' => $vendor->id, 'prices' => [$needItem->id => 24000], 'note' => 'Harga telah dibandingkan.'])
            ->assertRedirect('/support/procurement');
        $this->assertDatabaseHas('purchase_requests', ['id' => $purchase->id, 'status' => 'submitted', 'total_amount' => 48000]);
        $this->assertSame(1, ProcurementApprovalHistory::query()->where('purchase_request_id', $purchase->id)->count());
    }

    private function account(string $role, string $email): User
    {
        return User::create(['name' => $role, 'company_name' => 'Cabang Timur', 'username' => str_replace(['@', '.'], '', $email), 'email' => $email, 'password' => 'StrongPassword123', 'role' => $role, 'status' => 'active']);
    }
}
