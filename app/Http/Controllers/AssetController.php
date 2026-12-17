<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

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
        $assetQuery = Asset::query()->with('creator:id,name')
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $nested) => $nested->where('asset_code', 'like', '%'.$search.'%')->orWhere('name', 'like', '%'.$search.'%')->orWhere('serial_number', 'like', '%'.$search.'%')))
            ->when(($filters['condition'] ?? 'all') !== 'all', fn (Builder $query) => $query->where('condition', $filters['condition']));
        $assets = (clone $assetQuery)->orderBy('asset_code')->paginate(15)->withQueryString();

        return view('support.assets.index', ['assets' => $assets, 'filters' => ['search' => $search, 'condition' => $filters['condition'] ?? 'all'], 'assetQuantity' => (clone $assetQuery)->sum('quantity')]);
    }

    public function managerReport(Request $request): View
    {
        abort_unless(auth()->user()?->role === 'operation_manager', 403);
        $filters = $this->assetReportFilters($request);
        $baseQuery = $this->managerAssetQuery($filters);
        $assets = (clone $baseQuery)->latest()->paginate(15)->withQueryString();

        return view('manager.reports.assets', [
            'assets' => $assets,
            'filters' => $filters,
            'summary' => [
                'total' => (clone $baseQuery)->sum('quantity'),
                'good' => (clone $baseQuery)->where('condition', 'good')->sum('quantity'),
                'needs_repair' => (clone $baseQuery)->where('condition', 'needs_repair')->sum('quantity'),
                'damaged' => (clone $baseQuery)->where('condition', 'damaged')->sum('quantity'),
            ],
        ]);
    }

    public function exportManagerReport(Request $request): StreamedResponse
    {
        abort_unless(auth()->user()?->role === 'operation_manager', 403);
        $filters = $this->assetReportFilters($request);
        $assets = $this->managerAssetQuery($filters)->orderBy('id');

        return response()->streamDownload(function () use ($assets): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Kode Aset', 'Nama Aset', 'Jumlah', 'Kategori', 'Nomor Seri', 'Lokasi', 'Kondisi', 'Tanggal Perolehan', 'Nilai Per Unit', 'Nilai Total', 'Penanggung Jawab', 'Status']);

            $assets->chunkById(200, function ($assetChunk) use ($output): void {
                foreach ($assetChunk as $asset) {
                    $unitValue = (float) $asset->acquisition_value;

                    fputcsv($output, [
                        $this->csvSafeValue($asset->asset_code),
                        $this->csvSafeValue($asset->name),
                        $asset->quantity,
                        $this->csvSafeValue($asset->category),
                        $this->csvSafeValue($asset->serial_number),
                        $this->csvSafeValue($asset->location),
                        $this->csvSafeValue($asset->condition),
                        $asset->acquired_on?->format('Y-m-d'),
                        number_format($unitValue, 2, '.', ''),
                        number_format($unitValue * $asset->quantity, 2, '.', ''),
                        $this->csvSafeValue($asset->responsible_person),
                        $this->csvSafeValue($asset->status),
                    ]);
                }
            });

            fclose($output);
        }, 'laporan-aset-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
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

    /** @return array{condition: string, search: string} */
    private function assetReportFilters(Request $request): array
    {
        $filters = $request->validate([
            'condition' => ['nullable', Rule::in(['all', 'good', 'needs_repair', 'damaged', 'disposed'])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        return [
            'condition' => $filters['condition'] ?? 'all',
            'search' => trim($filters['search'] ?? ''),
        ];
    }

    /** @param array{condition: string, search: string} $filters */
    private function managerAssetQuery(array $filters): Builder
    {
        return Asset::query()
            ->when($filters['condition'] !== 'all', fn (Builder $query) => $query->where('condition', $filters['condition']))
            ->whereHas('creator', fn (Builder $query) => $query->where('company_name', auth()->user()->company_name))
            ->when($filters['search'] !== '', fn (Builder $query) => $query->where(fn (Builder $nested) => $nested
                ->where('asset_code', 'like', '%'.$filters['search'].'%')
                ->orWhere('name', 'like', '%'.$filters['search'].'%')
                ->orWhere('location', 'like', '%'.$filters['search'].'%')));
    }

    private function csvSafeValue(?string $value): ?string
    {
        if ($value !== null && preg_match('/^[=+\-@\t\r]/u', $value) === 1) {
            return "'{$value}";
        }

        return $value;
    }

    /** @return array{asset_code: string, quantity: int, name: string, category: ?string, serial_number: ?string, location: ?string, condition: string, acquired_on: ?string, acquisition_value: ?string, responsible_person: ?string, status: string} */
    private function validatedData(Request $request, ?Asset $asset = null): array
    {
        $data = $request->validate([
            'asset_code' => ['required', 'string', 'max:50', Rule::unique('assets', 'asset_code')->ignore($asset)],
            'quantity' => ['required', 'integer', 'min:1', 'max:100000'],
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

        if ($data['quantity'] > 1 && filled($data['serial_number'] ?? null)) {
            throw ValidationException::withMessages([
                'serial_number' => 'Nomor seri hanya dapat dicatat untuk satu aset. Kosongkan nomor seri jika jumlah lebih dari 1.',
            ]);
        }

        return $data;
    }
}
