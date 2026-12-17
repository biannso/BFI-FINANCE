<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PurchaseRequest extends Model
{
    protected $fillable = ['need_request_id', 'submitted_by', 'vendor_id', 'vendor_name', 'vendor_code', 'procurement_number', 'status', 'note', 'request_reason', 'total_amount', 'approved_by', 'approved_at', 'forwarded_at', 'forwarded_by', 'decision_note', 'submitted_at'];

    protected function casts(): array
    {
        return ['total_amount' => 'decimal:2', 'approved_at' => 'datetime', 'forwarded_at' => 'datetime', 'submitted_at' => 'datetime'];
    }

    public function needRequest(): BelongsTo
    {
        return $this->belongsTo(NeedRequest::class);
    }

    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    public function items(): HasMany
    {
        return $this->hasMany(PurchaseRequestItem::class);
    }

    public function vendor(): BelongsTo
    {
        return $this->belongsTo(Vendor::class);
    }

    public function getVendorDisplayNameAttribute(): string
    {
        return $this->vendor?->name ?? $this->vendor_name ?? 'Vendor dihapus';
    }

    public function getVendorDisplayCodeAttribute(): ?string
    {
        return $this->vendor?->vendor_code ?? $this->vendor_code;
    }

    public function approver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'approved_by');
    }

    public function forwarder(): BelongsTo
    {
        return $this->belongsTo(User::class, 'forwarded_by');
    }

    public function approvalHistory(): HasMany
    {
        return $this->hasMany(ProcurementApprovalHistory::class);
    }

    public function goodsReceipts(): HasMany
    {
        return $this->hasMany(GoodsReceipt::class);
    }
}
