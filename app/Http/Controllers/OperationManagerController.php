<?php

namespace App\Http\Controllers;

use App\Models\Asset;
use App\Models\DirectPurchase;
use App\Models\GoodsReceiptItem;
use App\Models\NeedRequest;
use App\Models\User;
use App\Services\ActivityLogger;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OperationManagerController extends Controller
{
    private const STATUSES = ['submitted', 'approved', 'rejected'];

    public function dashboard(Request $request): View
    {
        $this->authorizeManager();
        $range = $this->dateRange($request);
        $baseQuery = $this->branchRequests()->where('inspection_status', 'checked')->whereBetween('created_at', [$range['start'], $range['end']]);
        $receiptItems = $this->expenseReceiptItemsQuery($range);
        $routineExpense = (clone $receiptItems)
            ->join('purchase_request_items', 'goods_receipt_items.purchase_request_item_id', '=', 'purchase_request_items.id')
            ->sum(DB::raw('purchase_request_items.unit_price * goods_receipt_items.quantity_received'));
        $directPurchases = $this->directPurchasesQuery($range);
        $directExpense = (clone $directPurchases)->sum('total_amount');
        $assetConditions = Asset::query()
            ->whereHas('creator', fn (Builder $query) => $query->where('company_name', auth()->user()->company_name))
            ->selectRaw('condition, SUM(quantity) as quantity')
            ->groupBy('condition')
            ->pluck('quantity', 'condition');
        $assetTotal = (int) $assetConditions->sum();
        $assetsNeedingAttention = (int) ($assetConditions->get('needs_repair', 0) + $assetConditions->get('damaged', 0));

        return view('manager.dashboard', [
            'range' => $range,
            'routineExpense' => $routineExpense,
            'directExpense' => $directExpense,
            'totalExpense' => $routineExpense + $directExpense,
            'expenseTransactionCount' => (clone $receiptItems)->distinct('goods_receipt_id')->count('goods_receipt_id') + (clone $directPurchases)->count(),
            'assetTotal' => $assetTotal,
            'assetsNeedingAttention' => $assetsNeedingAttention,
            'assetConditions' => $assetConditions,
            'pendingVendors' => User::query()->where('role', 'vendor')->where('status', 'pending')->count(),
            'requestCount' => (clone $baseQuery)->count(),
            'pendingCount' => (clone $baseQuery)->where('status', 'submitted')->where('inspection_status', 'checked')->count(),
            'approvedCount' => (clone $baseQuery)->where('status', 'approved')->count(),
            'rejectedCount' => (clone $baseQuery)->where('status', 'rejected')->count(),
            'requests' => (clone $baseQuery)->with(['user', 'items'])->latest()->limit(6)->get(),
        ]);
    }

    public function approvals(Request $request): View
    {
        $this->authorizeManager();
        $filters = $this->approvalFilters($request);
        $range = $this->dateRange($request);
        $requests = $this->branchRequests()
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->where('inspection_status', 'checked')
            ->with(['user', 'items'])
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))
            ->when($filters['search'] !== '', function (Builder $query) use ($filters): void {
                $search = $filters['search'];
                $query->where(function (Builder $nestedQuery) use ($search): void {
                    if (ctype_digit($search)) {
                        $nestedQuery->where('id', (int) $search);
                    }

                    $nestedQuery->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest()
            ->paginate(10)
            ->withQueryString();

        $counts = [];
        foreach (self::STATUSES as $status) {
            $counts[$status] = $this->branchRequests()
                ->whereBetween('created_at', [$range['start'], $range['end']])
                ->where('inspection_status', 'checked')
                ->where('status', $status)
                ->count();
        }

        return view('manager.approvals.index', compact('requests', 'filters', 'counts', 'range'));
    }

    public function showApproval(NeedRequest $needRequest): View
    {
        $this->authorizeManager();
        abort_unless($this->branchRequests()->whereKey($needRequest->getKey())->where('inspection_status', 'checked')->exists(), 404);
        $needRequest->load(['user', 'items', 'reviewer']);

        return view('manager.approvals.show', ['needRequest' => $needRequest]);
    }

    public function approve(Request $request, NeedRequest $needRequest, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeManager();
        $data = $request->validate(['manager_note' => ['nullable', 'string', 'max:1000']]);

        return $this->recordDecision($needRequest, 'approved', $data['manager_note'] ?? null, $activityLogger);
    }

    public function reject(Request $request, NeedRequest $needRequest, ActivityLogger $activityLogger): RedirectResponse
    {
        $this->authorizeManager();
        $data = $request->validate(['manager_note' => ['required', 'string', 'min:5', 'max:1000']]);

        return $this->recordDecision($needRequest, 'rejected', $data['manager_note'], $activityLogger);
    }

    public function procurementReport(Request $request): View
    {
        $this->authorizeManager();
        $range = $this->dateRange($request);
        $filters = $this->reportFilters($request);
        $baseQuery = $this->branchRequests()
            ->where('inspection_status', 'checked')
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->when($filters['search'] !== '', fn (Builder $query) => $this->applySearch($query, $filters['search']));
        $statuses = [];
        foreach (self::STATUSES as $status) {
            $statuses[$status] = (clone $baseQuery)->where('status', $status)->count();
        }
        $requests = (clone $baseQuery)
            ->with(['user', 'items', 'reviewer'])
            ->when($filters['status'] !== 'all', fn (Builder $query) => $query->where('status', $filters['status']))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('manager.reports.procurement', [
            'range' => $range,
            'filters' => $filters,
            'requests' => $requests,
            'summary' => ['total' => (clone $baseQuery)->count(), ...$statuses],
        ]);
    }

    public function exportProcurementReport(Request $request): StreamedResponse
    {
        $this->authorizeManager();
        $range = $this->dateRange($request);
        $filters = $this->reportFilters($request);
        $query = $this->branchRequests()
            ->where('inspection_status', 'checked')
            ->whereBetween('created_at', [$range['start'], $range['end']])
            ->when($filters['status'] !== 'all', fn (Builder $builder) => $builder->where('status', $filters['status']))
            ->when($filters['search'] !== '', fn (Builder $builder) => $this->applySearch($builder, $filters['search']))
            ->with(['user', 'items', 'reviewer'])
            ->orderBy('id');

        return response()->streamDownload(function () use ($query): void {
            $output = fopen('php://output', 'wb');
            fputcsv($output, ['Nomor kebutuhan', 'Tanggal pengajuan', 'Nama pengaju', 'Unit asal', 'Tanggal kebutuhan', 'Status', 'Nama barang', 'Jumlah', 'Satuan', 'Catatan', 'Ditinjau oleh', 'Catatan manager']);

            $query->chunkById(200, function ($requests) use ($output): void {
                foreach ($requests as $needRequest) {
                    foreach ($needRequest->items as $item) {
                        fputcsv($output, [
                            $this->csvSafeValue($this->requestNumber($needRequest)),
                            $needRequest->created_at->format('Y-m-d'),
                            $this->csvSafeValue($needRequest->user->name),
                            $this->csvSafeValue($needRequest->department),
                            $needRequest->required_on->format('Y-m-d'),
                            $needRequest->status,
                            $this->csvSafeValue($item->item_name),
                            $item->quantity,
                            $this->csvSafeValue($item->unit),
                            $this->csvSafeValue($item->note),
                            $this->csvSafeValue($needRequest->reviewer?->name),
                            $this->csvSafeValue($needRequest->manager_note),
                        ]);
                    }
                }
            });

            fclose($output);
        }, 'laporan-pengadaan-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function expenseReport(Request $request): View
    {
        $this->authorizeManager();
        $range = $this->dateRange($request);
        $receipts = $this->expenseReceiptItemsQuery($range)->with(['receipt', 'purchaseItem'])->get();
        $procurementTotal = $receipts->sum(fn ($receiptItem): float => (float) $receiptItem->purchaseItem->unit_price * $receiptItem->quantity_received);
        $directPurchases = $this->directPurchasesQuery($range)->with('creator')->orderByDesc('purchased_on')->get();
        $directTotal = $directPurchases->sum(fn (DirectPurchase $purchase): float => (float) $purchase->total_amount);

        return view('manager.reports.expenses', ['range' => $range, 'procurementTotal' => $procurementTotal, 'directPurchases' => $directPurchases, 'directTotal' => $directTotal, 'total' => $procurementTotal + $directTotal, 'transactionCount' => $receipts->count() + $directPurchases->count()]);
    }

    public function exportExpenseReport(Request $request): StreamedResponse
    {
        $this->authorizeManager();
        $range = $this->dateRange($request);
        $receiptItems = $this->expenseReceiptItemsQuery($range)
            ->with(['receipt.receiver', 'receipt.purchaseRequest.vendor', 'purchaseItem']);
        $directPurchases = $this->directPurchasesQuery($range)->with('creator');

        return response()->streamDownload(function () use ($receiptItems, $directPurchases): void {
            $output = fopen('php://output', 'wb');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, ['Jenis Pengeluaran', 'Tanggal', 'Nomor Transaksi', 'Nomor Referensi', 'Barang', 'Jumlah', 'Satuan', 'Harga Satuan', 'Nilai Aktual', 'Vendor/Penjual', 'Dicatat Oleh', 'Catatan']);

            $receiptItems->chunkById(200, function ($items) use ($output): void {
                foreach ($items as $receiptItem) {
                    $receipt = $receiptItem->receipt;
                    $purchaseRequest = $receipt->purchaseRequest;
                    $purchaseItem = $receiptItem->purchaseItem;
                    $unitPrice = (float) $purchaseItem->unit_price;

                    fputcsv($output, [
                        'Pengadaan rutin',
                        $receipt->confirmed_at?->format('Y-m-d') ?? $receipt->received_on->format('Y-m-d'),
                        $this->csvSafeValue($receipt->receipt_number),
                        $this->csvSafeValue($purchaseRequest->procurement_number),
                        $this->csvSafeValue($purchaseItem->item_name),
                        $receiptItem->quantity_received,
                        $this->csvSafeValue($purchaseItem->unit),
                        number_format($unitPrice, 2, '.', ''),
                        number_format($unitPrice * $receiptItem->quantity_received, 2, '.', ''),
                        $this->csvSafeValue($purchaseRequest->vendor_display_name),
                        $this->csvSafeValue($receipt->receiver?->name),
                        $this->csvSafeValue($receipt->note),
                    ]);
                }
            });

            $directPurchases->chunkById(200, function ($purchases) use ($output): void {
                foreach ($purchases as $purchase) {
                    fputcsv($output, [
                        'Pembelian langsung',
                        $purchase->purchased_on->format('Y-m-d'),
                        $this->csvSafeValue($purchase->purchase_number),
                        '',
                        $this->csvSafeValue($purchase->item_name),
                        $purchase->quantity,
                        $this->csvSafeValue($purchase->unit),
                        number_format((float) $purchase->unit_price, 2, '.', ''),
                        number_format((float) $purchase->total_amount, 2, '.', ''),
                        $this->csvSafeValue($purchase->seller_name),
                        $this->csvSafeValue($purchase->creator?->name),
                        $this->csvSafeValue($purchase->note),
                    ]);
                }
            });

            fclose($output);
        }, 'laporan-pengeluaran-'.now()->format('Ymd-His').'.csv', [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    /** @param array{start: string, end: string, startDate: string, endDate: string} $range */
    private function expenseReceiptItemsQuery(array $range): Builder
    {
        return GoodsReceiptItem::query()
            ->whereHas('receipt', fn (Builder $query) => $query
                ->whereNotNull('confirmed_at')
                ->whereBetween('confirmed_at', [$range['start'], $range['end']])
                ->whereHas('purchaseRequest.submitter', fn (Builder $userQuery) => $userQuery->where('company_name', auth()->user()->company_name)));
    }

    /** @param array{start: string, end: string, startDate: string, endDate: string} $range */
    private function directPurchasesQuery(array $range): Builder
    {
        return DirectPurchase::query()
            ->whereDate('purchased_on', '>=', $range['startDate'])
            ->whereDate('purchased_on', '<=', $range['endDate'])
            ->whereHas('creator', fn (Builder $query) => $query->where('company_name', auth()->user()->company_name));
    }

    private function authorizeManager(): void
    {
        abort_unless(auth()->user()?->role === 'operation_manager', 403);
    }

    private function branchRequests(): Builder
    {
        return NeedRequest::query()->whereHas('user', fn (Builder $query) => $this->applyBranchScope($query));
    }

    private function applyBranchScope(Builder $query): Builder
    {
        return $query
            ->where('role', 'support_staff')
            ->where('company_name', auth()->user()->company_name);
    }

    /** @return array{start: string, end: string, startDate: string, endDate: string} */
    private function dateRange(Request $request): array
    {
        $data = $request->validate([
            'start_date' => ['nullable', 'date'],
            'end_date' => ['nullable', 'date'],
        ]);
        $startDate = $data['start_date'] ?? now()->startOfMonth()->toDateString();
        $endDate = $data['end_date'] ?? now()->toDateString();

        Validator::make(['start_date' => $startDate, 'end_date' => $endDate], [
            'start_date' => ['required', 'date'],
            'end_date' => ['required', 'date', 'after_or_equal:start_date'],
        ])->validate();

        return [
            'start' => CarbonImmutable::parse($startDate)->startOfDay()->toDateTimeString(),
            'end' => CarbonImmutable::parse($endDate)->endOfDay()->toDateTimeString(),
            'startDate' => $startDate,
            'endDate' => $endDate,
        ];
    }

    /** @return array{status: string, search: string} */
    private function approvalFilters(Request $request): array
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['all', ...self::STATUSES])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        return ['status' => $data['status'] ?? 'submitted', 'search' => trim($data['search'] ?? '')];
    }

    /** @return array{status: string, search: string} */
    private function reportFilters(Request $request): array
    {
        $data = $request->validate([
            'status' => ['nullable', Rule::in(['all', ...self::STATUSES])],
            'search' => ['nullable', 'string', 'max:100'],
        ]);

        return ['status' => $data['status'] ?? 'all', 'search' => trim($data['search'] ?? '')];
    }

    private function applySearch(Builder $query, string $search): Builder
    {
        return $query->where(function (Builder $nestedQuery) use ($search): void {
            if (ctype_digit($search)) {
                $nestedQuery->where('id', (int) $search);
            }

            $nestedQuery->orWhereHas('user', fn (Builder $userQuery) => $userQuery->where('name', 'like', "%{$search}%"));
        });
    }

    private function recordDecision(NeedRequest $needRequest, string $status, ?string $note, ActivityLogger $activityLogger): RedirectResponse
    {
        abort_unless($this->branchRequests()->whereKey($needRequest->getKey())->where('inspection_status', 'checked')->exists(), 404);

        $updated = NeedRequest::query()
            ->whereKey($needRequest->getKey())
            ->where('status', 'submitted')
            ->update([
                'status' => $status,
                'reviewed_by' => auth()->id(),
                'reviewed_at' => now(),
                'manager_note' => $note,
                'updated_at' => now(),
            ]);

        if ($updated === 0) {
            return redirect()->route('manager.approvals.show', $needRequest)
                ->withErrors(['status' => 'Pengajuan ini sudah diproses. Muat ulang halaman untuk melihat status terbaru.']);
        }

        $activityLogger->record(auth()->user(), 'need_request_'.$status, $needRequest->fresh(), ['manager_note' => $note]);

        $message = $status === 'approved' ? 'Pengajuan berhasil disetujui.' : 'Pengajuan berhasil ditolak.';

        return redirect()->route('manager.approvals.show', $needRequest)->with('status', $message);
    }

    private function requestNumber(NeedRequest $needRequest): string
    {
        return 'KBT-'.$needRequest->created_at->format('Y').'-'.str_pad((string) $needRequest->id, 5, '0', STR_PAD_LEFT);
    }

    private function csvSafeValue(?string $value): ?string
    {
        if ($value !== null && preg_match('/^[=+\-@\t\r]/u', $value) === 1) {
            return "'{$value}";
        }

        return $value;
    }
}
