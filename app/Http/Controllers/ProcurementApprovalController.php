<?php

namespace App\Http\Controllers;

use App\Models\ProcurementApprovalHistory;
use App\Models\PurchaseRequest;
use App\Services\ActivityLogger;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class ProcurementApprovalController extends Controller
{
    public function index(): View
    {
        abort_unless(auth()->user()?->role === 'operation_manager', 403);
        $requests = $this->branchRequests()->with(['submitter', 'vendor', 'items'])->latest()->paginate(15);

        return view('manager.procurements.index', compact('requests'));
    }

    public function show(PurchaseRequest $purchaseRequest): View
    {
        abort_unless(auth()->user()?->role === 'operation_manager', 403);
        abort_unless($this->branchRequests()->whereKey($purchaseRequest->id)->exists(), 404);
        $purchaseRequest->load(['submitter', 'vendor', 'items', 'needRequest.user', 'approvalHistory.manager']);

        return view('manager.procurements.show', compact('purchaseRequest'));
    }

    public function decide(Request $request, PurchaseRequest $purchaseRequest, ActivityLogger $activityLogger): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'operation_manager', 403);
        abort_unless($this->branchRequests()->whereKey($purchaseRequest->id)->exists(), 404);
        $allowedDecisions = $purchaseRequest->need_request_id === null ? 'approved,rejected' : 'approved,rejected,revision';
        $data = $request->validate(['decision' => ['required', 'in:'.$allowedDecisions], 'comment' => ['nullable', 'string', 'max:1000', 'required_if:decision,rejected,revision', 'min:5']]);
        DB::transaction(function () use ($purchaseRequest, $data, $activityLogger): void {
            $locked = PurchaseRequest::query()->lockForUpdate()->findOrFail($purchaseRequest->id);
            abort_unless($locked->status === 'submitted', 409, 'Pengajuan ini sudah diputuskan.');
            $status = match ($data['decision']) {
                'approved' => 'approved', 'rejected' => 'rejected', default => 'revision'
            };
            $locked->update(['status' => $status, 'approved_by' => auth()->id(), 'approved_at' => now(), 'decision_note' => $data['comment'] ?? null]);
            ProcurementApprovalHistory::create(['purchase_request_id' => $locked->id, 'manager_id' => auth()->id(), 'decision' => $status, 'comment' => $data['comment'] ?? null]);
            $activityLogger->record(auth()->user(), 'procurement_'.$status, $locked, ['comment' => $data['comment'] ?? null]);
        });

        return redirect()->route('manager.procurements.show', $purchaseRequest)->with('status', 'Keputusan pengadaan berhasil disimpan.');
    }

    public function forward(PurchaseRequest $purchaseRequest, ActivityLogger $activityLogger): RedirectResponse
    {
        abort_unless(auth()->user()?->role === 'operational_staff', 403);
        abort_unless($purchaseRequest->submitter()->where('company_name', auth()->user()->company_name)->exists(), 404);
        DB::transaction(function () use ($purchaseRequest, $activityLogger): void {
            $locked = PurchaseRequest::query()->lockForUpdate()->findOrFail($purchaseRequest->id);
            abort_unless($locked->status === 'approved', 409, 'Hanya pengadaan yang disetujui manager yang dapat diteruskan.');
            $locked->update(['status' => 'forwarded', 'forwarded_at' => now(), 'forwarded_by' => auth()->id()]);
            $activityLogger->record(auth()->user(), 'procurement_forwarded_to_vendor', $locked);
        });

        return back()->with('status', 'Pesanan diteruskan kepada vendor.');
    }

    private function branchRequests(): Builder
    {
        return PurchaseRequest::query()->whereHas('submitter', fn (Builder $query) => $query->where('company_name', auth()->user()->company_name));
    }
}
