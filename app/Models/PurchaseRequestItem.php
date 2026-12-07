<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PurchaseRequestItem extends Model
{
    protected $fillable = ['purchase_request_id', 'atk_item_id', 'need_request_item_id', 'item_name', 'unit', 'quantity', 'unit_price', 'subtotal'];

    protected function casts(): array
    {
        return ['unit_price' => 'decimal:2', 'subtotal' => 'decimal:2'];
    }

    public function purchaseRequest(): BelongsTo
    {
        return $this->belongsTo(PurchaseRequest::class);
    }

    public function atkItem(): BelongsTo
    {
        return $this->belongsTo(AtkItem::class);
    }

    public function needRequestItem(): BelongsTo
    {
        return $this->belongsTo(NeedRequestItem::class);
    }
}
