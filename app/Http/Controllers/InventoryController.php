<?php

namespace App\Http\Controllers;

use App\Models\AtkItem;
use App\Models\StockMutation;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class InventoryController extends Controller
{
    public function report(Request $request): View
    {
        $this->authorizeOperationalStaff();
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100']]);
        $search = trim($filters['search'] ?? '');
        $items = AtkItem::query()->where('item_type', 'atk')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $nested) => $nested->where('code', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%')))
            ->orderBy('name')->paginate(20)->withQueryString();

        return view('support.reports.index', ['items' => $items, 'search' => $search]);
    }

    public function index(Request $request): View
    {
        $this->authorizeOperationalStaff();
        $filters = $request->validate(['search' => ['nullable', 'string', 'max:100'], 'stock' => ['nullable', Rule::in(['all', 'low', 'available', 'empty'])]]);
        $search = trim($filters['search'] ?? '');
        $items = AtkItem::query()->where('item_type', 'atk')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $nested) => $nested->where('code', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%')))
            ->when(($filters['stock'] ?? 'all') === 'low', fn (Builder $query) => $query->whereColumn('stock', '<=', 'minimum_stock')->where('stock', '>', 0))
            ->when(($filters['stock'] ?? 'all') === 'empty', fn (Builder $query) => $query->where('stock', 0))
            ->when(($filters['stock'] ?? 'all') === 'available', fn (Builder $query) => $query->where('stock', '>', 0))
            ->orderBy('name')
            ->paginate(15)
            ->withQueryString();
        $stockItems = AtkItem::query()->where('item_type', 'atk')->where('status', 'active')->orderBy('name')->get();
        $mutations = StockMutation::query()->with(['item', 'user'])->latest()->paginate(12, ['*'], 'mutations_page');

        return view('support.stock.index', [
            'items' => $items,
            'stockItems' => $stockItems,
            'mutations' => $mutations,
            'filters' => ['search' => $search, 'stock' => $filters['stock'] ?? 'all'],
        ]);
    }

    public function store(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        $data = $request->validate([
            'atk_item_id' => ['required', 'integer', Rule::exists('atk_items', 'id')->where('item_type', 'atk')->where('status', 'active')],
            'direction' => ['required', Rule::in(['in', 'out'])],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['required', 'string', 'min:3', 'max:1000'],
        ]);
        DB::transaction(function () use ($data, $activityLogger): void {
            $item = AtkItem::query()->lockForUpdate()->where('item_type', 'atk')->where('status', 'active')->findOrFail($data['atk_item_id']);
            $change = $data['direction'] === 'in' ? $data['quantity'] : -$data['quantity'];
            if ($item->stock + $change < 0) {
                throw ValidationException::withMessages(['quantity' => 'Jumlah pengeluaran melebihi stok yang tersedia.']);
            }
            $stockBefore = $item->stock;
            $item->update(['stock' => $stockBefore + $change]);
            $mutation = StockMutation::create([
                'atk_item_id' => $item->id,
                'user_id' => auth()->id(),
                'mutation_type' => $data['direction'] === 'in' ? 'manual_in' : 'manual_out',
                'quantity_change' => $change,
                'stock_before' => $stockBefore,
                'stock_after' => $stockBefore + $change,
                'note' => trim($data['note']),
            ]);
            $activityLogger->record(auth()->user(), 'stock_mutation_recorded', $mutation, ['item' => $item->name, 'quantity_change' => $change]);
        });

        return redirect()->route('operational.stock.index')->with('status', 'Mutasi stok berhasil dicatat.');
    }

    private function authorizeOperationalStaff(): void
    {
        abort_unless(auth()->user()?->role === 'operational_staff', 403);
    }
}
