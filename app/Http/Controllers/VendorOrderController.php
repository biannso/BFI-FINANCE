<?php

namespace App\Http\Controllers;

use App\Models\PurchaseRequest;
use App\Models\Vendor;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class VendorOrderController extends Controller
{
    public function dashboard(): View
    {
        $this->authorizeVendor();
        $orders = $this->assignedOrders()->with(['items', 'needRequest'])->latest()->paginate(8);

        return view('vendor.dashboard', [
            'orders' => $orders,
            'orderCount' => (clone $this->assignedOrders())->count(),
            'totalValue' => (clone $this->assignedOrders())->sum('total_amount'),
        ]);
    }

    public function index(): View
    {
        $this->authorizeVendor();
        $orders = $this->assignedOrders()->with(['items', 'needRequest.user'])->latest()->paginate(12);

        return view('vendor.orders.index', compact('orders'));
    }

    public function show(PurchaseRequest $purchaseRequest): View
    {
        $this->authorizeVendor();
        abort_unless($this->assignedOrders()->whereKey($purchaseRequest->id)->exists(), 404);
        $purchaseRequest->load(['items', 'needRequest.user', 'vendor']);

        return view('vendor.orders.show', compact('purchaseRequest'));
    }

    public function ship(PurchaseRequest $purchaseRequest, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeVendor();
        abort_unless($this->assignedOrders()->whereKey($purchaseRequest->id)->exists(), 404);

        DB::transaction(function () use ($purchaseRequest, $activityLogger): void {
            $vendorId = Vendor::query()->where('user_id', auth()->id())->value('id');
            $lockedOrder = PurchaseRequest::query()->lockForUpdate()->findOrFail($purchaseRequest->id);

            abort_unless($vendorId !== null && $lockedOrder->vendor_id === $vendorId, 404);
            abort_unless($lockedOrder->status === 'forwarded', 409, 'Pesanan ini tidak lagi menunggu pengiriman.');

            $lockedOrder->update(['status' => 'shipped']);
            $activityLogger->record(auth()->user(), 'procurement_shipped_by_vendor', $lockedOrder);
        });

        return redirect()->route('vendor.orders.show', $purchaseRequest)->with('status', 'Status pesanan berubah menjadi sedang dikirim.');
    }

    public function arrive(PurchaseRequest $purchaseRequest, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeVendor();
        abort_unless($this->assignedOrders()->whereKey($purchaseRequest->id)->exists(), 404);

        DB::transaction(function () use ($purchaseRequest, $activityLogger): void {
            $vendorId = Vendor::query()->where('user_id', auth()->id())->value('id');
            $lockedOrder = PurchaseRequest::query()->lockForUpdate()->findOrFail($purchaseRequest->id);
            abort_unless($vendorId !== null && $lockedOrder->vendor_id === $vendorId, 404);
            abort_unless($lockedOrder->status === 'shipped', 409, 'Pesanan belum dikirim.');
            $lockedOrder->update(['status' => 'arrived']);
            $activityLogger->record(auth()->user(), 'procurement_arrived_by_vendor', $lockedOrder);
        });

        return redirect()->route('vendor.orders.show', $purchaseRequest)->with('status', 'Pesanan ditandai sudah sampai. Operasional dapat mencatat penerimaan.');
    }

    private function authorizeVendor(): void
    {
        abort_unless(auth()->user()?->role === 'vendor' && auth()->user()->status === 'active', 403);
    }

    private function assignedOrders(): Builder
    {
        $vendorId = Vendor::query()->where('user_id', auth()->id())->value('id');

        return PurchaseRequest::query()
            ->when($vendorId === null, fn (Builder $query) => $query->whereRaw('1 = 0'))
            ->when($vendorId !== null, fn (Builder $query) => $query->where('vendor_id', $vendorId))
            ->whereIn('status', ['forwarded', 'shipped', 'arrived', 'completed']);
    }
}
