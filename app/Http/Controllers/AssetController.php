<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class AssetController extends Controller
{
    public function index(Request $request): View
    {
        $this->authorizeOperationalStaff();
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'condition' => ['nullable', Rule::in(['all', 'good', 'needs_repair', 'damaged', 'disposed'])],
        ]);
        $search = trim($filters['search'] ?? '');
        $assets = Asset::query()->with('creator:id,name')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $nested) => $nested->where('asset_code', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%')->orWhere('serial_number', 'like', '%'.$search.'%')))
            ->when(($filters['condition'] ?? 'all') !== 'all', fn (Builder $query) => $query->where('condition', $filters['condition']))
            ->orderBy('asset_code')
            ->paginate(15)
            ->withQueryString();

        return view('support.assets.index', ['assets' => $assets, 'filters' => ['search' => $search, 'condition' => $filters['condition'] ?? 'all']]);
    }

    public function managerReport(Request $request): View
    {
        abort_unless(auth()->user()?->role === 'operation_manager', 403);
        $filters = $request->validate(['condition' => ['nullable', Rule::in(['all', 'good', 'needs_repair', 'damaged', 'disposed'])], 'search' => ['nullable', 'string', 'max:100']]);
        $search = trim($filters['search'] ?? '');
        $baseQuery = Asset::query()->when(($filters['condition'] ?? 'all') !== 'all', fn (Builder $query) => $query->where('condition', $filters['condition']))
            ->whereHas('creator', fn (Builder $query) => $query->where('company_name', auth()->user()->company_name))
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $nested) => $nested->where('asset_code', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%')->orWhere('location', 'like', '%'.$search.'%')));
        $assets = (clone $baseQuery)->latest()->paginate(15)->withQueryString();

        return view('manager.reports.assets', [
            'assets' => $assets,
            'filters' => ['condition' => $filters['condition'] ?? 'all', 'search' => $search],
            'summary' => [
                'total' => (clone $baseQuery)->count(),
                'good' => (clone $baseQuery)->where('condition', 'good')->count(),
                'needs_repair' => (clone $baseQuery)->where('condition', 'needs_repair')->count(),
                'damaged' => (clone $baseQuery)->where('condition', 'damaged')->count(),
            ],
        ]);
    }

    public function create(): View
    {
        $this->authorizeOperationalStaff();

        return view('support.assets.form', ['asset' => new Asset]);
    }

    public function store(Request $request, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        $data = $this->validatedData($request);
        $asset = DB::transaction(function () use ($data, $activityLogger): Asset {
            $asset = Asset::create([...$data, 'created_by' => auth()->id()]);
            $activityLogger->record(auth()->user(), 'asset_created', $asset);

            return $asset;
        });

        return redirect()->route('operational.assets.index')->with('status', "Aset {$asset->asset_code} berhasil dicatat.");
    }

    public function edit(Asset $asset): View
    {
        $this->authorizeOperationalStaff();

        return view('support.assets.form', compact('asset'));
    }

    public function update(Request $request, Asset $asset, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeOperationalStaff();
        $data = $this->validatedData($request, $asset);
        DB::transaction(function () use ($asset, $data, $activityLogger): void {
            $before = $asset->only(array_keys($data));
            $asset->update($data);
            $changes = [];
            foreach ($before as $key => $value) {
                if ((string) $value !== (string) $asset->getAttribute($key)) {
                    $changes[$key] = ['before' => $value, 'after' => $asset->getAttribute($key)];
                }
            }
            if ($changes !== []) {
                $activityLogger->record(auth()->user(), 'asset_updated', $asset, $changes);
            }
        });

        return redirect()->route('operational.assets.index')->with('status', 'Perubahan data aset berhasil disimpan.');
    }

    private function authorizeOperationalStaff(): void
    {
        abort_unless(auth()->user()?->role === 'operational_staff', 403);
    }

    /** @return array{asset_code: string, name: string, category: ?string, serial_number: ?string, location: ?string, condition: string, acquired_on: ?string, acquisition_value: ?string, responsible_person: ?string, status: string} */
    private function validatedData(Request $request, ?Asset $asset = null): array
    {
        return $request->validate([
            'asset_code' => ['required', 'string', 'max:50', Rule::unique('assets', 'asset_code')->ignore($asset)],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:255', Rule::unique('assets', 'serial_number')->ignore($asset)],
            'location' => ['nullable', 'string', 'max:255'],
            'condition' => ['required', Rule::in(['good', 'needs_repair', 'damaged', 'disposed'])],
            'acquired_on' => ['nullable', 'date', 'before_or_equal:today'],
            'acquisition_value' => ['nullable', 'numeric', 'min:0', 'max:999999999999.99'],
            'responsible_person' => ['nullable', 'string', 'max:255'],
            'status' => ['required', Rule::in(['active', 'inactive'])],
        ]);
    }
}
