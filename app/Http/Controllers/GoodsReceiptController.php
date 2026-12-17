<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AtkItem;
use App\Models\GoodsReceipt;
use App\Models\GoodsReceiptItem;
use App\Models\PurchaseRequest;
use App\Models\PurchaseRequestItem;
use App\Models\StockMutation;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class GoodsReceiptController extends Controller
{
    public function index(): View
    {
        $this->authorizeOperationalStaff();
        $orders = PurchaseRequest::query()->whereIn('status', ['arrived', 'completed'])->with(['vendor', 'needRequest', 'items'])->latest()->paginate(12);
        $receipts = GoodsReceipt::query()->with(['purchaseRequest.vendor', 'receiver'])->latest()->paginate(10, ['*'], 'receipts_page');

        return view('support.receipts.index', compact('orders', 'receipts'));
    }

    public function create(PurchaseRequest $purchaseRequest): View
    {
        $this->authorizeOperationalStaff();
        abort_unless(in_array($purchaseRequest->status, ['arrived'], true), 404);
        $purchaseRequest->load(['items.atkItem', 'vendor', 'needRequest']);
        $receivedQuantities = GoodsReceiptItem::query()
            ->whereHas('receipt', fn (Builder $query) => $query->where('purchase_request_id', $purchaseRequest->id)->whereNotNull('confirmed_at'))
            ->selectRaw('purchase_request_item_id, SUM(quantity_received) as total_received')
            ->groupBy('purchase_request_item_id')
            ->pluck('total_received', 'purchase_request_item_id');

        return view('support.receipts.create', compact('purchaseRequest', 'receivedQuantities'));
    }

    public function store(Request $request, PurchaseRequest $purchaseRequest): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        abort_unless(in_array($purchaseRequest->status, ['arrived'], true), 404);
        $data = $request->validate([
            'received_on' => ['required', 'date', 'before_or_equal:today'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.purchase_request_item_id' => ['required', 'integer', 'distinct', Rule::exists('purchase_request_items', 'id')->where('purchase_request_id', $purchaseRequest->id)],
            'items.*.quantity_received' => ['required', 'integer', 'min:0', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        if (! collect($data['items'])->contains(fn (array $item): bool => (int) $item['quantity_received'] > 0)) {
            throw ValidationException::withMessages([
                'items' => 'Jumlah diterima tidak boleh semuanya 0. Masukkan jumlah lebih dari 0 setidaknya untuk satu barang.',
            ]);
        }

        $receipt = DB::transaction(function () use ($purchaseRequest, $data): GoodsReceipt {
            $lockedOrder = PurchaseRequest::query()->lockForUpdate()->whereKey($purchaseRequest->id)->whereIn('status', ['arrived'])->firstOrFail();
            $receipt = GoodsReceipt::create([
                'receipt_number' => 'TMP-'.now()->format('YmdHis').random_int(10, 99),
                'purchase_request_id' => $lockedOrder->id,
                'received_by' => auth()->id(),
                'received_on' => $data['received_on'],
                'note' => $data['note'] ?? null,
            ]);
            $receipt->update(['receipt_number' => 'PEN-'.$receipt->created_at->format('Y').'-'.str_pad((string) $receipt->id, 5, '0', STR_PAD_LEFT)]);
            foreach ($data['items'] as $item) {
                if ((int) $item['quantity_received'] > 0) {
                    $receipt->items()->create($item);
                }
            }

            return $receipt;
        });

        return redirect()->route('operational.receipts.show', $receipt)->with('status', 'Penerimaan barang berhasil dicatat. Periksa rincian sebelum konfirmasi.');
    }

    public function show(GoodsReceipt $goodsReceipt): View
    {
        $this->authorizeOperationalStaff();
        $goodsReceipt->load(['purchaseRequest.vendor', 'purchaseRequest.items', 'items.purchaseItem', 'receiver']);
        $previousReceivedQuantities = GoodsReceiptItem::query()
            ->where('goods_receipt_id', '!=', $goodsReceipt->id)
            ->whereHas('receipt', fn (Builder $query) => $query->where('purchase_request_id', $goodsReceipt->purchase_request_id)->whereNotNull('confirmed_at'))
            ->selectRaw('purchase_request_item_id, SUM(quantity_received) as total_received')
            ->groupBy('purchase_request_item_id')
            ->pluck('total_received', 'purchase_request_item_id');

        return view('support.receipts.show', compact('goodsReceipt', 'previousReceivedQuantities'));
    }

    public function confirm(GoodsReceipt $goodsReceipt, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        DB::transaction(function () use ($goodsReceipt, $activityLogger): void {
            $receipt = GoodsReceipt::query()->lockForUpdate()->with(['items.purchaseItem.atkItem', 'purchaseRequest.items'])->findOrFail($goodsReceipt->id);
            if ($receipt->confirmed_at !== null) {
                throw ValidationException::withMessages(['receipt' => 'Penerimaan ini sudah dikonfirmasi sebelumnya.']);
            }
            $order = PurchaseRequest::query()->lockForUpdate()->findOrFail($receipt->purchase_request_id);
            if (! in_array($order->status, ['arrived'], true)) {
                throw ValidationException::withMessages(['receipt' => 'Pesanan tidak lagi menunggu penerimaan.']);
            }

            foreach ($receipt->items as $receiptItem) {
                $purchaseItem = PurchaseRequestItem::query()->lockForUpdate()->with('atkItem')->findOrFail($receiptItem->purchase_request_item_id);
                $alreadyReceived = GoodsReceiptItem::query()
                    ->where('purchase_request_item_id', $purchaseItem->id)
                    ->whereHas('receipt', fn (Builder $query) => $query->whereNotNull('confirmed_at'))
                    ->sum('quantity_received');
                if ($alreadyReceived + $receiptItem->quantity_received > $purchaseItem->quantity) {
                    throw ValidationException::withMessages(['receipt' => 'Jumlah diterima melebihi sisa pesanan untuk '.$purchaseItem->item_name.'.']);
                }
                $item = AtkItem::query()->lockForUpdate()->find($purchaseItem->atk_item_id);
                if (! $item) {
                    throw ValidationException::withMessages(['receipt' => 'Barang '.$purchaseItem->item_name.' belum terhubung ke master barang.']);
                }
                if ($item->item_type === 'asset') {
                    for ($number = 1; $number <= $receiptItem->quantity_received; $number++) {
                        Asset::create([
                            'asset_code' => 'AST-'.now()->format('Ymd').'-'.strtoupper((string) Str::uuid()),
                            'name' => $purchaseItem->item_name,
                            'category' => $item->category,
                            'location' => $item->location,
                            'condition' => 'good',
                            'acquired_on' => $receipt->received_on,
                            'acquisition_value' => $purchaseItem->unit_price,
                            'goods_receipt_item_id' => $receiptItem->id,
                            'created_by' => auth()->id(),
                        ]);
                    }
                } else {
                    $stockBefore = $item->stock;
                    $item->increment('stock', $receiptItem->quantity_received);
                    StockMutation::create([
                        'atk_item_id' => $item->id,
                        'user_id' => auth()->id(),
                        'goods_receipt_item_id' => $receiptItem->id,
                        'mutation_type' => 'receipt',
                        'quantity_change' => $receiptItem->quantity_received,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockBefore + $receiptItem->quantity_received,
                        'reference_number' => $receipt->receipt_number,
                        'note' => 'Penerimaan pesanan '.$order->procurement_number,
                    ]);
                }
            }

            $receipt->update(['confirmed_at' => now()]);
            $activityLogger->record(auth()->user(), 'goods_receipt_confirmed', $receipt);
            $isComplete = $order->items()->get()->every(function (PurchaseRequestItem $purchaseItem): bool {
                $received = GoodsReceiptItem::query()->where('purchase_request_item_id', $purchaseItem->id)->whereHas('receipt', fn (Builder $query) => $query->whereNotNull('confirmed_at'))->sum('quantity_received');

                return $received >= $purchaseItem->quantity;
            });
            if ($isComplete) {
                $order->update(['status' => 'completed']);
                if ($order->need_request_id !== null) {
                    $order->needRequest()->update(['procurement_status' => 'completed']);
                }
            }

        });

        return redirect()->route('operational.receipts.show', $goodsReceipt)->with('status', 'Penerimaan dikonfirmasi. Stok dan data aset telah diperbarui.');
    }

    private function authorizeOperationalStaff(): void
    {
        abort_unless(auth()->user()?->role === 'operational_staff', 403);
    }
}
