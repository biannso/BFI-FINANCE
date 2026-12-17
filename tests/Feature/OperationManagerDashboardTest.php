<?php

namespace Tests\Feature;

use App\Models\Asset;
use App\Models\DirectPurchase;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\NeedRequest;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OperationManagerDashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_dashboard_shows_branch_expenses_and_asset_conditions(): void
    {
        $manager = $this->account('operation_manager', 'manager@example.test', 'Jakarta');
        $operator = $this->account('operational_staff', 'operator@example.test', 'Jakarta');
        $support = $this->account('support_staff', 'support@example.test', 'Jakarta');
        $otherOperator = $this->account('operational_staff', 'other@example.test', 'Bandung');
        $vendor = Vendor::create(['vendor_code' => 'VND-DASH-001', 'name' => 'Vendor ATK', 'status' => 'active']);

        $need = NeedRequest::create([
            'user_id' => $support->id,
            'department' => 'Finance',
            'required_on' => now()->toDateString(),
            'reason' => 'Kebutuhan ATK',
            'status' => 'approved',
        ]);
        $purchaseRequest = PurchaseRequest::create([
            'need_request_id' => $need->id,
            'submitted_by' => $operator->id,
            'vendor_id' => $vendor->id,
            'procurement_number' => 'PNG-DASH-00001',
            'status' => 'completed',
            'total_amount' => 20000,
        ]);
        $purchaseItem = PurchaseRequestItem::create([
            'purchase_request_id' => $purchaseRequest->id,
            'item_name' => 'Kertas A4',
            'unit' => 'Rim',
            'quantity' => 2,
            'unit_price' => 10000,
            'subtotal' => 20000,
        ]);
        $receipt = GoodsReceipt::create([
            'receipt_number' => 'TRM-DASH-00001',
            'purchase_request_id' => $purchaseRequest->id,
            'received_by' => $operator->id,
            'received_on' => now()->toDateString(),
            'confirmed_at' => now(),
        ]);
        GoodsReceiptItem::create([
            'goods_receipt_id' => $receipt->id,
            'purchase_request_item_id' => $purchaseItem->id,
            'quantity_received' => 2,
        ]);
        DirectPurchase::create([
            'purchase_number' => 'PL-DASH-00001',
            'created_by' => $operator->id,
            'item_name' => 'Mouse',
            'item_type' => 'asset',
            'quantity' => 1,
            'unit' => 'Unit',
            'unit_price' => 5000,
            'total_amount' => 5000,
            'seller_name' => 'Toko ATK',
            'purchased_on' => now()->toDateString(),
        ]);
        DirectPurchase::create([
            'purchase_number' => 'PL-DASH-00002',
            'created_by' => $otherOperator->id,
            'item_name' => 'Laptop',
            'item_type' => 'asset',
            'quantity' => 1,
            'unit' => 'Unit',
            'unit_price' => 9000000,
            'total_amount' => 9000000,
            'seller_name' => 'Toko Bandung',
            'purchased_on' => now()->toDateString(),
        ]);
        Asset::create([
            'asset_code' => 'AST-DASH-001', 'name' => 'Meja', 'quantity' => 3,
            'condition' => 'good', 'created_by' => $operator->id, 'status' => 'active',
        ]);
        Asset::create([
            'asset_code' => 'AST-DASH-002', 'name' => 'Kursi', 'quantity' => 2,
            'condition' => 'needs_repair', 'created_by' => $operator->id, 'status' => 'active',
        ]);
        Asset::create([
            'asset_code' => 'AST-DASH-003', 'name' => 'Lemari', 'quantity' => 1,
            'condition' => 'damaged', 'created_by' => $operator->id, 'status' => 'active',
        ]);
        Asset::create([
            'asset_code' => 'AST-DASH-004', 'name' => 'Laptop Bandung', 'quantity' => 7,
            'condition' => 'good', 'created_by' => $otherOperator->id, 'status' => 'active',
        ]);

        $this->actingAs($manager)
            ->get(route('manager.dashboard', ['start_date' => now()->startOfMonth()->toDateString(), 'end_date' => now()->toDateString()]))
            ->assertOk()
            ->assertSee('Rp 25.000')
            ->assertSee('Rp 20.000')
            ->assertSee('Rp 5.000')
            ->assertSee('Unit aset di cabang')
            ->assertSee('>6</strong>', false)
            ->assertSee('>3</strong>', false)
            ->assertSee('Kondisi baik')
            ->assertSee('Perlu perbaikan')
            ->assertDontSee('Belum tersedia');
    }

    private function account(string $role, string $email, string $branch): User
    {
        return User::create([
            'name' => ucfirst($role),
            'username' => str_replace(['@', '.'], '-', $email),
            'email' => $email,
            'company_name' => 'BFI Finance Cabang '.$branch,
            'password' => 'StrongPassword123',
            'role' => $role,
            'status' => 'active',
        ]);
    }
}
