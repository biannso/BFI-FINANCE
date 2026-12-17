<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Asset extends Model
{
    protected $fillable = ['asset_code', 'quantity', 'name', 'category', 'serial_number', 'location', 'condition', 'acquired_on', 'acquisition_value', 'responsible_person', 'goods_receipt_item_id', 'direct_purchase_id', 'created_by', 'status'];

    protected function casts(): array
    {
        return ['acquired_on' => 'date', 'acquisition_value' => 'decimal:2', 'quantity' => 'integer'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}
