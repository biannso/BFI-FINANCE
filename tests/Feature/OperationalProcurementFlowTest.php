<?php

namespace Tests\Feature;

use App\Models\AtkItem;
use App\Models\GoodsReceipt;
use App\Models\PurchaseRequest;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationalProcurementFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_operational_staff_can_submit_standalone_procurement_for_manager_then_forward_approved_order(): void
    {
        $operator = $this->account('operational_staff', 'ops@example.test');
        $manager = $this->account('operation_manager', 'manager@example.test');
        $vendorUser = $this->account('vendor', 'vendor@example.test');
        $vendor = Vendor::create(['vendor_code' => 'VEN-00001', 'user_id' => $vendorUser->id, 'name' => 'Vendor ATK', 'email' => $vendorUser->email, 'status' => 'active']);
        $item = AtkItem::create(['code' => 'ATK-100', 'name' => 'Kertas A4', 'category' => 'Kertas', 'unit' => 'Rim', 'stock' => 0, 'minimum_stock' => 10, 'status' => 'active', 'created_by' => $operator->id]);

        $this->actingAs($operator)->post(route('operational.procurement.store'), [
            'atk_item_id' => $item->id,
            'quantity' => 5,
            'vendor_id' => $vendor->id,
            'unit_price' => 25000,
            'request_reason' => 'Stok kertas sudah habis untuk operasional.',
            'note' => 'Mohon pengadaan segera.',
        ])->assertRedirect(route('operational.procurement.index'));

        $purchaseRequest = PurchaseRequest::query()->firstOrFail();
        $this->assertNull($purchaseRequest->need_request_id);
        $this->assertDatabaseHas('purchase_request_items', ['purchase_request_id' => $purchaseRequest->id, 'atk_item_id' => $item->id, 'quantity' => 5, 'subtotal' => 125000]);
        $this->actingAs($manager)->post(route('manager.procurements.decision', $purchaseRequest), ['decision' => 'approved'])->assertRedirect();
        $this->assertDatabaseHas('purchase_requests', ['id' => $purchaseRequest->id, 'status' => 'approved']);
        $this->actingAs($operator)->post(route('operational.procurement.forward', $purchaseRequest))->assertRedirect();
        $this->assertDatabaseHas('purchase_requests', ['id' => $purchaseRequest->id, 'status' => 'forwarded']);
        $this->actingAs($vendorUser)->get(route('vendor.orders.show', $purchaseRequest))->assertOk()->assertSee('Kertas A4');
        $this->actingAs($vendorUser)->post(route('vendor.orders.ship', $purchaseRequest))->assertRedirect();
        $this->post(route('vendor.orders.arrive', $purchaseRequest))->assertRedirect();

        $this->actingAs($operator)->get(route('operational.receipts.create', $purchaseRequest))->assertOk()->assertSee('Cabang Timur');
        $this->post(route('operational.receipts.store', $purchaseRequest), [
            'received_on' => now()->toDateString(),
            'items' => [['purchase_request_item_id' => $purchaseRequest->items()->firstOrFail()->id, 'quantity_received' => 5]],
        ])->assertSessionHasNoErrors();
        $receipt = GoodsReceipt::query()->firstOrFail();
        $this->post(route('operational.receipts.confirm', $receipt))->assertRedirect(route('operational.receipts.show', $receipt));
        $this->assertDatabaseHas('purchase_requests', ['id' => $purchaseRequest->id, 'status' => 'completed']);
        $this->assertDatabaseHas('atk_items', ['id' => $item->id, 'stock' => 5]);
    }

    private function account(string $role, string $email): User
    {
        return User::create(['name' => $role, 'company_name' => 'Cabang Timur', 'username' => str_replace(['@', '.'], '', $email), 'email' => $email, 'password' => 'StrongPassword123', 'role' => $role, 'status' => 'active']);
    }
}
