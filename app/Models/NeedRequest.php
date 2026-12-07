<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class NeedRequest extends Model
{
    protected $fillable = ['user_id', 'department', 'required_on', 'reason', 'status', 'reviewed_by', 'reviewed_at', 'manager_note', 'inspected_by', 'inspected_at', 'inspection_note', 'inspection_status', 'procurement_status', 'procurement_submitted_by', 'procurement_submitted_at'];

    protected function casts(): array
    {
        return ['required_on' => 'date', 'reviewed_at' => 'datetime', 'inspected_at' => 'datetime', 'procurement_submitted_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(NeedRequestItem::class);
    }

    public function purchaseRequests(): HasMany
    {
        return $this->hasMany(PurchaseRequest::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
