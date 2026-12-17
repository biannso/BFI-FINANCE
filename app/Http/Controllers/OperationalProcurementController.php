<?php

namespace App\Http\Controllers;

use App\Models\AtkItem;
use App\Models\PurchaseRequest;
use App\Models\Vendor;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class OperationalProcurementController extends Controller
{
    public function index(): View
    {
        $this->authorizeOperationalStaff();
        $requests = PurchaseRequest::query()->where('submitted_by', auth()->id())->with(['vendor', 'items'])->latest()->paginate(12);

        return view('support.procurement-standalone.index', compact('requests'));
    }

    public function create(): View
    {
        $this->authorizeOperationalStaff();
        $items = AtkItem::query()->where('item_type', 'atk')->where('status', 'active')->orderBy('name')->get();
        $vendors = Vendor::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('support.procurement-standalone.create', compact('items', 'vendors'));
    }

    public function store(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        $data = $request->validate([
            'atk_item_id' => ['required', 'integer', Rule::exists('atk_items', 'id')->where('item_type', 'atk')->where('status', 'active')],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')->where('status', 'active')],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'request_reason' => ['required', 'string', 'min:5', 'max:1000'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        DB::transaction(function () use ($data, $activityLogger): void {
            $item = AtkItem::query()->where('item_type', 'atk')->where('status', 'active')->findOrFail($data['atk_item_id']);
            $vendor = Vendor::query()->whereKey($data['vendor_id'])->where('status', 'active')->firstOrFail();
            $purchaseRequest = PurchaseRequest::create([
                'submitted_by' => auth()->id(),
                'vendor_id' => $vendor->id,
                'vendor_name' => $vendor->name,
                'vendor_code' => $vendor->vendor_code,
                'status' => 'submitted',
                'request_reason' => trim($data['request_reason']),
                'note' => $data['note'] ?? null,
                'submitted_at' => now(),
                'total_amount' => (float) $data['unit_price'] * (int) $data['quantity'],
            ]);
            $purchaseRequest->update(['procurement_number' => 'PNG-'.now()->format('Y').'-'.str_pad((string) $purchaseRequest->id, 5, '0', STR_PAD_LEFT)]);
            $purchaseRequest->items()->create([
                'atk_item_id' => $item->id,
                'item_name' => $item->name,
                'unit' => $item->unit,
                'quantity' => $data['quantity'],
                'unit_price' => $data['unit_price'],
                'subtotal' => (float) $data['unit_price'] * (int) $data['quantity'],
            ]);
            $activityLogger->record(auth()->user(), 'standalone_procurement_submitted', $purchaseRequest, ['item' => $item->name, 'quantity' => $data['quantity']]);
        });

        return redirect()->route('operational.procurement.index')->with('status', 'Pengajuan pengadaan mandiri dikirim ke Manager untuk persetujuan.');
    }

    private function authorizeOperationalStaff(): void
    {
        abort_unless(auth()->user()?->role === 'operational_staff', 403);
    }
}
