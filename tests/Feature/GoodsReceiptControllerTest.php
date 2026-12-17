<?php

namespace Tests\Feature;

use App\Models\GoodsReceipt;
use App\Models\NeedRequest;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\User;
use App\Models\Vendor;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class GoodsReceiptControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_zero_total_receipt_returns_a_warning_and_does_not_create_a_receipt(): void
    {
        $operator = $this->account('operational_staff');
        $requester = $this->account('support_staff');
        $vendor = Vendor::create(['vendor_code' => 'VND-RECEIPT-01', 'name' => 'Vendor Penerimaan', 'status' => 'active']);
        $need = NeedRequest::create([
            'user_id' => $requester->id,
            'department' => 'Finance',
            'required_on' => now()->addWeek()->toDateString(),
            'reason' => 'Pengadaan barang kantor.',
            'status' => 'approved',
        ]);
        $order = PurchaseRequest::create([
            'need_request_id' => $need->id,
            'submitted_by' => $operator->id,
            'vendor_id' => $vendor->id,
            'procurement_number' => 'PNG-RECEIPT-00001',
            'status' => 'arrived',
            'total_amount' => 10000,
        ]);
        $item = PurchaseRequestItem::create([
            'purchase_request_id' => $order->id,
            'item_name' => 'Kertas A4',
            'unit' => 'Rim',
            'quantity' => 2,
            'unit_price' => 5000,
            'subtotal' => 10000,
        ]);
        $formUrl = route('operational.receipts.create', $order);
        $message = 'Jumlah diterima tidak boleh semuanya 0. Masukkan jumlah lebih dari 0 setidaknya untuk satu barang.';

        $response = $this->actingAs($operator)
            ->from($formUrl)
            ->followingRedirects()
            ->post(route('operational.receipts.store', $order), [
                'received_on' => now()->toDateString(),
                'items' => [[
                    'purchase_request_item_id' => $item->id,
                    'quantity_received' => 0,
                ]],
            ]);

        $response->assertOk()->assertSee($message);
        $this->assertDatabaseCount('goods_receipts', 0);
    }

    public function test_receipt_allows_zero_for_one_item_when_another_item_is_received(): void
    {
        $operator = $this->account('operational_staff');
        $requester = $this->account('support_staff');
        $vendor = Vendor::create(['vendor_code' => 'VND-RECEIPT-02', 'name' => 'Vendor Penerimaan', 'status' => 'active']);
        $need = NeedRequest::create([
            'user_id' => $requester->id,
            'department' => 'Finance',
            'required_on' => now()->addWeek()->toDateString(),
            'reason' => 'Pengadaan barang kantor.',
            'status' => 'approved',
        ]);
        $order = PurchaseRequest::create([
            'need_request_id' => $need->id,
            'submitted_by' => $operator->id,
            'vendor_id' => $vendor->id,
            'procurement_number' => 'PNG-RECEIPT-00002',
            'status' => 'arrived',
            'total_amount' => 15000,
        ]);
        $unreceivedItem = PurchaseRequestItem::create([
            'purchase_request_id' => $order->id,
            'item_name' => 'Pulpen',
            'unit' => 'Buah',
            'quantity' => 2,
            'unit_price' => 5000,
            'subtotal' => 10000,
        ]);
        $receivedItem = PurchaseRequestItem::create([
            'purchase_request_id' => $order->id,
            'item_name' => 'Buku catatan',
            'unit' => 'Buah',
            'quantity' => 1,
            'unit_price' => 5000,
            'subtotal' => 5000,
        ]);

        $response = $this->actingAs($operator)->post(route('operational.receipts.store', $order), [
            'received_on' => now()->toDateString(),
            'items' => [
                ['purchase_request_item_id' => $unreceivedItem->id, 'quantity_received' => 0],
                ['purchase_request_item_id' => $receivedItem->id, 'quantity_received' => 1],
            ],
        ]);
        $receipt = GoodsReceipt::query()->firstOrFail();

        $response->assertRedirect(route('operational.receipts.show', $receipt));
        $this->assertDatabaseHas('goods_receipt_items', [
            'goods_receipt_id' => $receipt->id,
            'purchase_request_item_id' => $receivedItem->id,
            'quantity_received' => 1,
        ]);
        $this->assertDatabaseMissing('goods_receipt_items', [
            'goods_receipt_id' => $receipt->id,
            'purchase_request_item_id' => $unreceivedItem->id,
        ]);
    }

    private function account(string $role): User
    {
        return User::create([
            'name' => ucfirst($role).' User',
            'company_name' => 'Cabang Timur',
            'username' => fake()->unique()->userName(),
            'email' => fake()->unique()->safeEmail(),
            'password' => 'StrongPassword123',
            'role' => $role,
            'status' => 'active',
        ]);
    }
}
