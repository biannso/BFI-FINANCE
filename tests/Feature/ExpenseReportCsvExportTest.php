<?php

namespace Tests\Feature;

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

class ExpenseReportCsvExportTest extends TestCase
{
    use RefreshDatabase;

    public function test_manager_can_download_expenses_csv_with_receipts_and_direct_purchases(): void
    {
        $manager = $this->account('operation_manager', 'manager@example.test');
        $operator = $this->account('operational_staff', 'operator@example.test');
        $supportStaff = $this->account('support_staff', 'support@example.test');
        $vendor = Vendor::create([
            'vendor_code' => 'VND-CSV-001',
            'name' => 'Vendor Kertas',
            'status' => 'active',
        ]);
        $needRequest = NeedRequest::create([
            'user_id' => $supportStaff->id,
            'department' => 'Finance',
            'required_on' => now()->toDateString(),
            'reason' => 'Kebutuhan alat tulis kantor.',
            'status' => 'approved',
        ]);
        $purchaseRequest = PurchaseRequest::create([
            'need_request_id' => $needRequest->id,
            'submitted_by' => $operator->id,
            'vendor_id' => $vendor->id,
            'procurement_number' => 'PNG-CSV-00001',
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
            'receipt_number' => 'TRM-CSV-00001',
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
            'purchase_number' => 'PL-CSV-00001',
            'created_by' => $operator->id,
            'item_name' => 'Mouse Wireless',
            'item_type' => 'asset',
            'quantity' => 1,
            'unit' => 'Unit',
            'unit_price' => 150000,
            'total_amount' => 150000,
            'seller_name' => 'Toko Komputer',
            'purchased_on' => now()->toDateString(),
        ]);
        $this->assertDatabaseHas('direct_purchases', [
            'purchase_number' => 'PL-CSV-00001',
            'created_by' => $operator->id,
        ]);

        $startDate = now()->startOfMonth()->toDateString();
        $endDate = now()->toDateString();
        $this->assertSame($manager->company_name, $operator->fresh()->company_name);
        $this->assertSame(1, DirectPurchase::query()
            ->whereHas('creator', fn ($query) => $query->where('company_name', $manager->company_name))
            ->count());
        $this->actingAs($manager)
            ->get(route('manager.reports.expenses'))
            ->assertOk()
            ->assertSee('Unduh CSV')
            ->assertSee('Mouse Wireless');

        $response = $this->actingAs($manager)->get(route('manager.reports.expenses.export', [
            'start_date' => $startDate,
            'end_date' => $endDate,
        ]));

        $response->assertOk()->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $csv = $response->streamedContent();
        $this->assertStringContainsString('Pengadaan rutin', $csv);
        $this->assertStringContainsString('TRM-CSV-00001', $csv);
        $this->assertStringContainsString('Kertas A4', $csv);
        $this->assertStringContainsString('Pembelian langsung', $csv);
        $this->assertStringContainsString('PL-CSV-00001', $csv);
        $this->assertStringContainsString('Mouse Wireless', $csv);

        $this->actingAs($supportStaff)
            ->get(route('manager.reports.expenses.export', ['start_date' => $startDate, 'end_date' => $endDate]))
            ->assertForbidden();
    }

    private function account(string $role, string $email): User
    {
        return User::create([
            'name' => ucfirst($role),
            'username' => str_replace(['@', '.'], '-', $email),
            'email' => $email,
            'company_name' => 'BFI Finance Cabang Jakarta Timur',
            'password' => 'StrongPassword123',
            'role' => $role,
            'status' => 'active',
        ]);
    }
}
