<?php

namespace App\Http\Controllers;

use App\Models\AtkItem;
use App\Models\NeedRequest;
use App\Models\PurchaseRequest;
use App\Models\StockMutation;
use App\Models\Vendor;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class SupportStaffController extends Controller
{
    private const CATEGORIES = ['Kertas', 'Alat Tulis', 'Perlengkapan Arsip', 'Perlengkapan Administrasi', 'Perlengkapan Kantor'];

    public function items(Request $request): View
    {
        $this->authorizeOperationalStaff();
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'category' => ['nullable', 'string', 'max:100'], 'status' => ['nullable', Rule::in(['all', 'active', 'inactive'])]]);
        $filters = ['search' => trim($filters['search'] ?? ''), 'category' => $filters['category'] ?? 'all', 'status' => $filters['status'] ?? 'all'];
        $items = AtkItem::query()->withExists('requestItems')->when($filters['search'] !== '', fn (Builder $query) => $query->where(fn (Builder $nested) => $nested->where('code', 'like', '%'.$filters['search'].'%')->orWhere('name', 'like', '%'.$filters['search'].'%')))->when($filters['category'] !== 'all', fn (Builder $query) => $query->where('category', $filters['category']))->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))->orderBy('code')->paginate(10)->withQueryString();

        return view('support.items.index', ['items' => $items, 'filters' => $filters, 'categories' => AtkItem::query()->select('category')->distinct()->orderBy('category')->pluck('category')]);
    }

    public function createItem(): View
    {
        $this->authorizeOperationalStaff();

        return view('support.items.form', ['item' => new AtkItem, 'categories' => self::CATEGORIES]);
    }

    public function storeItem(Request $request): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        $data = $this->validateItem($request);
        $data['code'] = $this->nextItemCode();
        $data['created_by'] = auth()->id();
        AtkItem::create($data);

        return redirect()->route('support.items.index')->with('status', 'Barang ATK berhasil ditambahkan.');
    }

    public function showItem(AtkItem $item): View
    {
        $this->authorizeOperationalStaff();
        $item->load('creator');

        return view('support.items.show', compact('item'));
    }

    public function editItem(AtkItem $item): View
    {
        $this->authorizeOperationalStaff();

        return view('support.items.form', ['item' => $item, 'categories' => self::CATEGORIES]);
    }

    public function updateItem(Request $request, AtkItem $item): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        $item->update($this->validateItem($request));

        return redirect()->route('support.items.index')->with('status', 'Perubahan data barang berhasil disimpan.');
    }

    public function toggleItem(AtkItem $item): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        $item->update(['status' => $item->status === 'active' ? 'inactive' : 'active']);

        return redirect()->route('support.items.index')->with('status', $item->status === 'active' ? 'Barang berhasil diaktifkan.' : 'Barang berhasil dinonaktifkan. Riwayat kebutuhan tetap tersimpan.');
    }

    public function deleteItem(AtkItem $item): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        if ($item->requestItems()->exists()) {
            return redirect()->route('support.items.index')->withErrors(['item' => 'Barang sudah digunakan dalam kebutuhan. Nonaktifkan barang agar riwayat tetap tersimpan.']);
        }
        $item->delete();

        return redirect()->route('support.items.index')->with('status', 'Barang yang belum digunakan berhasil dihapus.');
    }

    public function inspections(Request $request): View
    {
        $this->authorizeOperationalStaff();
        $filters = $request->validate([
            'status' => ['nullable', Rule::in(['pending', 'needs_revision', 'checked'])],
            'search' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:120'],
            'period' => ['nullable', 'date_format:Y-m'],
        ]);
        $status = $filters['status'] ?? 'pending';
        $search = trim($filters['search'] ?? '');
        $requests = $this->branchNeeds()
            ->with(['user', 'items'])
            ->where('inspection_status', $status)
            ->when($search !== '', fn (Builder $query) => $query->where(function (Builder $nested) use ($search): void {
                $nested->where('id', 'like', '%'.$search.'%')->orWhereHas('user', fn (Builder $user) => $user->where('name', 'like', '%'.$search.'%'));
            }))
            ->when(($filters['department'] ?? '') !== '', fn (Builder $query) => $query->where('department', $filters['department']))
            ->when(isset($filters['period']), fn (Builder $query) => $query->whereYear('created_at', substr($filters['period'], 0, 4))->whereMonth('created_at', substr($filters['period'], 5, 2)))
            ->latest()
            ->paginate(10)
            ->withQueryString();
        $counts = $this->branchNeeds()->selectRaw('inspection_status, count(*) as aggregate')->where('status', 'submitted')->groupBy('inspection_status')->pluck('aggregate', 'inspection_status');

        return view('support.inspections.index', [
            'requests' => $requests,
            'activeStatus' => $status,
            'search' => $search,
            'department' => $filters['department'] ?? '',
            'period' => $filters['period'] ?? '',
            'departments' => $this->branchNeeds()->select('department')->distinct()->orderBy('department')->pluck('department'),
            'counts' => $counts,
        ]);
    }

    public function showInspection(NeedRequest $needRequest): View
    {
        $this->authorizeOperationalStaff();
        abort_unless($this->branchNeeds()->whereKey($needRequest->id)->exists(), 404);
        $needRequest->load(['user', 'items.atkItem', 'reviewer']);
        $stockIssues = $needRequest->items->filter(fn ($requestItem): bool => ! $requestItem->atkItem
            || $requestItem->atkItem->status !== 'active'
            || $requestItem->atkItem->stock < $requestItem->quantity
        );

        return view('support.inspections.show', compact('needRequest', 'stockIssues'));
    }

    public function inspect(Request $request, NeedRequest $needRequest, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        abort_unless($this->branchNeeds()->whereKey($needRequest->id)->exists(), 404);
        $data = $request->validate(['inspection_status' => ['required', Rule::in(['checked', 'needs_revision'])], 'inspection_note' => ['required', 'string', 'min:5', 'max:1000']]);
        $updated = DB::transaction(function () use ($needRequest, $data): int {
            $lockedRequest = NeedRequest::query()->lockForUpdate()->find($needRequest->id);

            if (! $lockedRequest || ! in_array($lockedRequest->inspection_status, ['pending', 'needs_revision'], true)) {
                return 0;
            }

            if ($data['inspection_status'] === 'checked') {
                $requestItems = $lockedRequest->items()->get();
                $atkItems = AtkItem::query()
                    ->whereIn('id', $requestItems->pluck('atk_item_id')->filter()->unique())
                    ->orderBy('id')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id');
                $requestedQuantities = $requestItems->groupBy('atk_item_id')->map(fn ($items) => $items->sum('quantity'));
                $stockIssues = $requestedQuantities->filter(function (int $quantity, string|int $itemId) use ($atkItems): bool {
                    $atkItem = $atkItems->get($itemId);

                    return ! $atkItem || $atkItem->status !== 'active' || $atkItem->stock < $quantity;
                });

                if ($stockIssues->isNotEmpty()) {
                    $itemNames = $stockIssues->keys()->map(fn ($itemId) => $requestItems->firstWhere('atk_item_id', $itemId)?->item_name ?? 'Barang tidak tersedia')->unique()->implode(', ');

                    throw ValidationException::withMessages([
                        'inspection_status' => "Stok tidak mencukupi untuk: {$itemNames}. Pengajuan hanya dapat ditolak sampai stok tersedia.",
                    ]);
                }
                foreach ($requestedQuantities as $itemId => $quantity) {
                    $atkItem = $atkItems->get($itemId);
                    $stockBefore = $atkItem->stock;
                    $atkItem->update(['stock' => $stockBefore - $quantity]);
                    StockMutation::create([
                        'atk_item_id' => $atkItem->id,
                        'user_id' => auth()->id(),
                        'mutation_type' => 'need_fulfillment',
                        'quantity_change' => -$quantity,
                        'stock_before' => $stockBefore,
                        'stock_after' => $stockBefore - $quantity,
                        'reference_number' => 'KB-'.str_pad((string) $lockedRequest->id, 5, '0', STR_PAD_LEFT),
                        'note' => 'Pemenuhan kebutuhan ATK '.$requestItems->firstWhere('atk_item_id', $itemId)->item_name,
                    ]);
                }
                $lockedRequest->update(['status' => 'approved', ...$data, 'inspected_by' => auth()->id(), 'inspected_at' => now()]);
            } else {
                $lockedRequest->update(['status' => 'rejected', 'inspection_status' => 'checked', 'inspection_note' => $data['inspection_note'], 'inspected_by' => auth()->id(), 'inspected_at' => now()]);
            }

            return 1;
        });
        if ($updated === 0) {
            return back()->withErrors(['inspection_status' => 'Kebutuhan ini sudah diperiksa. Muat ulang untuk melihat status terbaru.']);
        }
        $activityLogger->record(auth()->user(), $data['inspection_status'] === 'checked' ? 'need_request_approved_by_operational' : 'need_request_rejected_by_operational', $needRequest->fresh(), ['inspection_status' => $data['inspection_status'], 'inspection_note' => $data['inspection_note']]);

        return redirect()->route('support.inspections.show', $needRequest)->with('status', $data['inspection_status'] === 'checked' ? 'Kebutuhan disetujui dan stok langsung diperbarui.' : 'Pengajuan kebutuhan berhasil ditolak.');
    }

    public function purchaseRequests(): View
    {
        $this->authorizeOperationalStaff();
        $requests = PurchaseRequest::query()->whereHas('needRequest.user', fn (Builder $query) => $query->where('role', 'support_staff')->where('company_name', auth()->user()->company_name))->with(['needRequest.user', 'vendor', 'items'])->latest()->paginate(12);
        $eligibleNeeds = $this->branchNeeds()->with(['user', 'items'])->where('inspection_status', 'checked')->whereDoesntHave('purchaseRequests', fn (Builder $query) => $query->whereIn('status', ['draft', 'submitted', 'approved', 'revision', 'forwarded', 'shipped', 'completed']))->latest()->limit(8)->get();

        return view('support.procurement.index', compact('requests', 'eligibleNeeds'));
    }

    public function createPurchaseRequest(NeedRequest $needRequest): View
    {
        $this->authorizeOperationalStaff();
        abort_unless($this->branchNeeds()->whereKey($needRequest->id)->where('inspection_status', 'checked')->exists(), 404);
        abort_if($needRequest->procurement_status === 'submitted', 409, 'Pengadaan untuk kebutuhan ini sudah diajukan.');
        $needRequest->load(['user', 'items.atkItem']);
        $vendors = Vendor::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('support.procurement.create', compact('needRequest', 'vendors'));
    }

    public function editProcurement(PurchaseRequest $purchaseRequest): View
    {
        $this->authorizeOperationalStaff();
        abort_unless($purchaseRequest->status === 'revision' && $purchaseRequest->needRequest()->whereHas('user', fn (Builder $query) => $query->where('company_name', auth()->user()->company_name))->exists(), 404);
        $purchaseRequest->load(['needRequest.user', 'needRequest.items.atkItem', 'items']);
        $needRequest = $purchaseRequest->needRequest;
        $vendors = Vendor::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('support.procurement.revise', compact('needRequest', 'vendors', 'purchaseRequest'));
    }

    public function editDraft(PurchaseRequest $purchaseRequest): View
    {
        $this->authorizeOperationalStaff();
        abort_unless($purchaseRequest->status === 'draft' && $purchaseRequest->needRequest()->whereHas('user', fn (Builder $query) => $query->where('company_name', auth()->user()->company_name))->exists(), 404);
        $purchaseRequest->load(['needRequest.user', 'needRequest.items.atkItem', 'items']);
        $needRequest = $purchaseRequest->needRequest;
        $vendors = Vendor::query()->where('status', 'active')->orderBy('name')->get(['id', 'name']);

        return view('support.procurement.draft', compact('needRequest', 'vendors', 'purchaseRequest'));
    }

    public function updateDraft(Request $request, PurchaseRequest $purchaseRequest, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        abort_unless($purchaseRequest->status === 'draft' && $purchaseRequest->needRequest()->whereHas('user', fn (Builder $query) => $query->where('company_name', auth()->user()->company_name))->exists(), 404);
        $data = $request->validate(['submit_action' => ['required', Rule::in(['draft', 'submit'])], 'vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')->where('status', 'active')], 'prices' => ['required', 'array', 'min:1'], 'prices.*' => ['required', 'numeric', 'min:0', 'max:999999999999.99'], 'note' => ['nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($purchaseRequest, $data, $activityLogger): void {
            $locked = PurchaseRequest::query()->lockForUpdate()->with(['needRequest.items'])->findOrFail($purchaseRequest->id);
            abort_unless($locked->status === 'draft' && $locked->needRequest->user()->where('company_name', auth()->user()->company_name)->exists(), 404);
            $vendor = Vendor::query()->whereKey($data['vendor_id'])->where('status', 'active')->firstOrFail();
            abort_unless(count($data['prices']) === $locked->needRequest->items->count(), 422, 'Isi harga untuk seluruh barang.');
            $totalAmount = 0;
            foreach ($locked->needRequest->items as $needItem) {
                $unitPrice = (float) ($data['prices'][$needItem->id] ?? -1);
                abort_if($unitPrice < 0, 422, 'Isi harga untuk seluruh barang.');
                $subtotal = $unitPrice * $needItem->quantity;
                $totalAmount += $subtotal;
                $locked->items()->updateOrCreate(['need_request_item_id' => $needItem->id], ['atk_item_id' => $needItem->atk_item_id, 'item_name' => $needItem->item_name, 'unit' => $needItem->unit, 'quantity' => $needItem->quantity, 'unit_price' => $unitPrice, 'subtotal' => $subtotal]);
            }
            $isSubmitting = $data['submit_action'] === 'submit';
            $locked->update(['vendor_id' => $vendor->id, 'vendor_name' => $vendor->name, 'vendor_code' => $vendor->vendor_code, 'note' => $data['note'] ?? null, 'total_amount' => $totalAmount, 'status' => $isSubmitting ? 'submitted' : 'draft', 'submitted_at' => $isSubmitting ? now() : null]);
            if ($isSubmitting) {
                $locked->needRequest->update(['procurement_status' => 'submitted', 'procurement_submitted_by' => auth()->id(), 'procurement_submitted_at' => now()]);
            }
            $activityLogger->record(auth()->user(), $isSubmitting ? 'procurement_submitted_for_approval' : 'procurement_draft_updated', $locked, ['total_amount' => $totalAmount]);
        });

        return redirect()->route('support.procurement.index')->with('status', $data['submit_action'] === 'submit' ? 'Pengajuan dikirim untuk persetujuan Manager.' : 'Draft pengadaan berhasil disimpan.');
    }

    public function resubmitProcurement(Request $request, PurchaseRequest $purchaseRequest, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        abort_unless($purchaseRequest->status === 'revision' && $purchaseRequest->needRequest()->whereHas('user', fn (Builder $query) => $query->where('company_name', auth()->user()->company_name))->exists(), 404);
        $data = $request->validate(['vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')->where('status', 'active')], 'prices' => ['required', 'array', 'min:1'], 'prices.*' => ['required', 'numeric', 'min:0', 'max:999999999999.99'], 'note' => ['nullable', 'string', 'max:1000']]);
        DB::transaction(function () use ($purchaseRequest, $data, $activityLogger): void {
            $locked = PurchaseRequest::query()->lockForUpdate()->with(['needRequest.items'])->findOrFail($purchaseRequest->id);
            abort_unless($locked->status === 'revision' && $locked->needRequest->user_id !== null, 409);
            abort_unless($locked->needRequest->user()->where('company_name', auth()->user()->company_name)->exists(), 404);
            $vendor = Vendor::query()->whereKey($data['vendor_id'])->where('status', 'active')->firstOrFail();
            abort_unless(count($data['prices']) === $locked->needRequest->items->count(), 422, 'Isi harga untuk seluruh barang sebelum mengirim ulang.');
            $totalAmount = 0;
            foreach ($locked->needRequest->items as $needItem) {
                $unitPrice = (float) ($data['prices'][$needItem->id] ?? -1);
                abort_if($unitPrice < 0, 422, 'Isi harga untuk seluruh barang sebelum mengirim ulang.');
                $subtotal = $unitPrice * $needItem->quantity;
                $totalAmount += $subtotal;
                $locked->items()->updateOrCreate(['need_request_item_id' => $needItem->id], ['atk_item_id' => $needItem->atk_item_id, 'item_name' => $needItem->item_name, 'unit' => $needItem->unit, 'quantity' => $needItem->quantity, 'unit_price' => $unitPrice, 'subtotal' => $subtotal]);
            }
            $locked->update(['vendor_id' => $vendor->id, 'vendor_name' => $vendor->name, 'vendor_code' => $vendor->vendor_code, 'note' => $data['note'] ?? null, 'total_amount' => $totalAmount, 'status' => 'submitted', 'submitted_at' => now(), 'approved_by' => null, 'approved_at' => null, 'decision_note' => null]);
            $activityLogger->record(auth()->user(), 'procurement_resubmitted', $locked, ['vendor_id' => $vendor->id, 'total_amount' => $totalAmount]);
        });

        return redirect()->route('support.procurement.index')->with('status', 'Pengajuan revisi berhasil dikirim kembali untuk persetujuan.');
    }

    public function storePurchaseRequest(Request $request, NeedRequest $needRequest, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        $data = $request->validate([
            'submit_action' => ['required', Rule::in(['draft', 'submit'])],
            'vendor_id' => ['required', 'integer', Rule::exists('vendors', 'id')->where('status', 'active')],
            'prices' => ['required', 'array', 'min:1'],
            'prices.*' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $purchase = DB::transaction(function () use ($needRequest, $data, $activityLogger): PurchaseRequest {
            $lockedNeed = NeedRequest::query()->lockForUpdate()->with('items')->findOrFail($needRequest->id);
            abort_unless($lockedNeed->inspection_status === 'checked' && $lockedNeed->user()->where('role', 'support_staff')->where('company_name', auth()->user()->company_name)->exists(), 422);
            abort_if($lockedNeed->procurement_status === 'submitted', 409);
            abort_if($lockedNeed->purchaseRequests()->whereIn('status', ['draft', 'submitted', 'approved', 'revision', 'forwarded', 'shipped', 'completed'])->exists(), 409, 'Kebutuhan ini sudah memiliki pengajuan pengadaan.');
            abort_unless(count($data['prices']) === $lockedNeed->items->count(), 422, 'Harga wajib diisi untuk setiap barang yang diajukan.');
            $vendor = Vendor::query()->whereKey($data['vendor_id'])->where('status', 'active')->firstOrFail();
            $purchase = PurchaseRequest::create([
                'need_request_id' => $lockedNeed->id,
                'submitted_by' => auth()->id(),
                'vendor_id' => $vendor->id,
                'vendor_name' => $vendor->name,
                'vendor_code' => $vendor->vendor_code,
                'status' => $data['submit_action'] === 'submit' ? 'submitted' : 'draft',
                'note' => $data['note'] ?? null,
                'submitted_at' => $data['submit_action'] === 'submit' ? now() : null,
            ]);
            $totalAmount = 0;
            foreach ($lockedNeed->items as $item) {
                abort_unless(array_key_exists((string) $item->id, $data['prices']) || array_key_exists($item->id, $data['prices']), 422, 'Harga wajib diisi untuk setiap barang yang diajukan.');
                $unitPrice = (float) ($data['prices'][$item->id] ?? $data['prices'][(string) $item->id]);
                $subtotal = $unitPrice * $item->quantity;
                $totalAmount += $subtotal;
                $purchase->items()->create([
                    'need_request_item_id' => $item->id,
                    'atk_item_id' => $item->atk_item_id,
                    'item_name' => $item->item_name,
                    'unit' => $item->unit,
                    'quantity' => $item->quantity,
                    'unit_price' => $unitPrice,
                    'subtotal' => $subtotal,
                ]);
            }
            $purchase->update([
                'procurement_number' => 'PNG-'.$purchase->created_at->format('Y').'-'.str_pad((string) $purchase->id, 5, '0', STR_PAD_LEFT),
                'total_amount' => $totalAmount,
            ]);
            if ($data['submit_action'] === 'submit') {
                $lockedNeed->update(['procurement_status' => 'submitted', 'procurement_submitted_by' => auth()->id(), 'procurement_submitted_at' => now()]);
            }
            $activityLogger->record(auth()->user(), $data['submit_action'] === 'submit' ? 'procurement_submitted_for_approval' : 'procurement_draft_created', $purchase, ['vendor_id' => $vendor->id, 'total_amount' => $totalAmount]);

            return $purchase;
        });

        return redirect()->route('support.procurement.index')->with('status', $data['submit_action'] === 'submit' ? 'Pengajuan pengadaan berhasil dikirim untuk persetujuan.' : 'Draft pengadaan berhasil disimpan.');
    }

    private function authorizeOperationalStaff(): void
    {
        abort_unless(auth()->user()?->role === 'operational_staff', 403);
    }

    private function branchNeeds(): Builder
    {
        return NeedRequest::query()->whereHas('user', fn (Builder $query) => $query->where('role', 'support_staff')->where('company_name', auth()->user()->company_name));
    }

    private function validateItem(Request $request): array
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:160'], 'category' => ['required', Rule::in(self::CATEGORIES)], 'unit' => ['required', 'string', 'max:40'], 'stock' => ['required', 'integer', 'min:0', 'max:1000000'], 'minimum_stock' => ['required', 'integer', 'min:0', 'max:1000000'], 'status' => ['required', Rule::in(['active', 'inactive'])], 'description' => ['nullable', 'string', 'max:2000']]);

        return [...$data, 'name' => trim($data['name'])];
    }

    private function nextItemCode(): string
    {
        $number = ((int) AtkItem::query()->max('id')) + 1;

        return 'ATK-'.str_pad((string) $number, 3, '0', STR_PAD_LEFT);
    }
}
