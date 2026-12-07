<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\AtkItem;
use App\Models\DirectPurchase;
use App\Models\StockMutation;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DirectPurchaseController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeOperationalStaff();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'item_type' => ['nullable', Rule::in(['all', 'atk', 'asset'])],
            'period' => ['nullable', 'date_format:Y-m'],
        ]);
        $search = trim($filters['search'] ?? '');
        $purchases = $this->branchPurchases()
            ->with('creator:id,name')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $nested) => $nested->where('purchase_number', 'like', '%'.$search.'%')->orWhere('item_name', 'like', '%'.$search.'%')->orWhere('seller_name', 'like', '%'.$search.'%')))
            ->when(($filters['item_type'] ?? 'all') !== 'all', fn (Builder $query) => $query->where('item_type', $filters['item_type']))
            ->when(isset($filters['period']), fn (Builder $query) => $query->whereYear('purchased_on', substr($filters['period'], 0, 4))->whereMonth('purchased_on', substr($filters['period'], 5, 2)))
            ->latest('purchased_on')
            ->paginate(12)
            ->withQueryString();

        return view('support.direct-purchases.index', ['purchases' => $purchases, 'filters' => ['search' => $search, 'item_type' => $filters['item_type'] ?? 'all', 'period' => $filters['period'] ?? '']]);
    }

    public function create(): View
    {
        $this->authorizeOperationalStaffOnly();

        return view('support.direct-purchases.create', [
            'items' => AtkItem::query()->where('status', 'active')->where('item_type', 'atk')->orderBy('name')->get(['id', 'name', 'unit']),
        ]);
    }

    public function store(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaffOnly();
        $data = $request->validate([
            'item_type' => ['required', Rule::in(['atk', 'asset'])],
            'atk_item_id' => ['nullable', 'integer', Rule::requiredIf($request->input('item_type') === 'atk'), Rule::exists('atk_items', 'id')->where('item_type', 'atk')->where('status', 'active')],
            'item_name' => ['nullable', 'required_if:item_type,asset', 'string', 'max:255'],
            'quantity' => ['required', 'integer', 'min:1', 'max:10000'],
            'unit' => ['nullable', 'string', 'max:40'],
            'unit_price' => ['required', 'numeric', 'min:0', 'max:999999999999.99'],
            'seller_name' => ['required', 'string', 'max:255'],
            'purchased_on' => ['required', 'date', 'before_or_equal:today'],
            'asset_category' => ['nullable', 'required_if:item_type,asset', 'string', 'max:100'],
            'asset_location' => ['nullable', 'string', 'max:255'],
            'responsible_person' => ['nullable', 'string', 'max:255'],
            'evidence' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png,webp', 'extensions:pdf,jpg,jpeg,png,webp', 'max:5120'],
            'note' => ['nullable', 'string', 'max:1000'],
        ]);
        $evidencePath = $request->file('evidence')?->store('direct-purchases');
        $totalAmount = (float) $data['unit_price'] * (int) $data['quantity'];

        try {
            $purchase = DB::transaction(function () use ($data, $evidencePath, $totalAmount, $activityLogger): DirectPurchase {
                $item = $data['item_type'] === 'atk' ? AtkItem::query()->lockForUpdate()->findOrFail($data['atk_item_id']) : null;
                $purchase = DirectPurchase::create([
                    'purchase_number' => 'TMP-'.Str::upper(Str::random(12)),
                    'created_by' => auth()->id(),
                    'atk_item_id' => $item?->id,
                    'item_name' => $item?->name ?? trim($data['item_name']),
                    'item_type' => $data['item_type'],
                    'quantity' => $data['quantity'],
                    'unit' => $item?->unit ?? ($data['unit'] ?? null),
                    'unit_price' => $data['unit_price'],
                    'total_amount' => $totalAmount,
                    'seller_name' => trim($data['seller_name']),
                    'purchased_on' => $data['purchased_on'],
                    'evidence_path' => $evidencePath,
                    'asset_category' => $data['asset_category'] ?? null,
                    'asset_location' => $data['asset_location'] ?? null,
                    'responsible_person' => $data['responsible_person'] ?? null,
                    'note' => $data['note'] ?? null,
                ]);
                $purchase->update(['purchase_number' => 'PL-'.now()->format('Y').'-'.str_pad((string) $purchase->id, 5, '0', STR_PAD_LEFT)]);

                if ($item) {
                    $stockBefore = $item->stock;
                    $item->update(['stock' => $stockBefore + $purchase->quantity]);
                    StockMutation::create([
                        'atk_item_id' => $item->id,
                        'user_id' => auth()->id(),
                        'direct_purchase_id' => $purchase->id,
                        'mutation_type' => 'direct_purchase',
                        'quantity_change' => $purchase->quantity,
                        'stock_before' => $stockBefore,
                        'stock_after' => $item->stock,
                        'reference_number' => $purchase->purchase_number,
                        'note' => 'Pembelian langsung dari '.$purchase->seller_name,
                    ]);
                } else {
                    for ($number = 1; $number <= $purchase->quantity; $number++) {
                        Asset::create([
                            'asset_code' => 'AST-'.now()->format('Ymd').'-'.Str::upper(Str::random(10)),
                            'name' => $purchase->item_name,
                            'category' => $purchase->asset_category,
                            'location' => $purchase->asset_location,
                            'condition' => 'good',
                            'acquired_on' => $purchase->purchased_on,
                            'acquisition_value' => $purchase->unit_price,
                            'responsible_person' => $purchase->responsible_person,
                            'direct_purchase_id' => $purchase->id,
                            'created_by' => auth()->id(),
                        ]);
                    }
                }

                $activityLogger->record(auth()->user(), 'direct_purchase_recorded', $purchase, ['total_amount' => $purchase->total_amount, 'item_type' => $purchase->item_type]);

                return $purchase;
            });
        } catch (\Throwable $exception) {
            if ($evidencePath !== null) {
                Storage::delete($evidencePath);
            }

            throw $exception;
        }

        return redirect()->route('operational.direct-purchases.show', $purchase)->with('status', 'Pembelian langsung berhasil dicatat. Dampak stok atau aset telah dibuat.');
    }

    public function show(DirectPurchase $directPurchase): View
    {
        $this->authorizeOperationalStaff();
        abort_unless($this->branchPurchases()->whereKey($directPurchase->id)->exists(), 404);
        $directPurchase->load(['creator', 'item'])->loadCount('assets');

        return view('support.direct-purchases.show', compact('directPurchase'));
    }

    public function downloadEvidence(DirectPurchase $directPurchase): StreamedResponse
    {
        $this->authorizeOperationalStaff();
        abort_unless($this->branchPurchases()->whereKey($directPurchase->id)->exists(), 404);
        abort_unless($directPurchase->evidence_path && Storage::exists($directPurchase->evidence_path), 404);

        return Storage::download($directPurchase->evidence_path);
    }

    private function authorizeOperationalStaff(): void
    {
        abort_unless(in_array(auth()->user()?->role, ['operational_staff', 'operation_manager'], true), 403);
    }

    private function authorizeOperationalStaffOnly(): void
    {
        abort_unless(auth()->user()?->role === 'operational_staff', 403);
    }

    private function branchPurchases(): Builder
    {
        return DirectPurchase::query()->whereHas('creator', fn (Builder $query) => $query->where('company_name', auth()->user()->company_name));
    }
}
