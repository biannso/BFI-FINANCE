<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StockMutation extends Model
{
    protected $fillable = ['atk_item_id', 'user_id', 'goods_receipt_item_id', 'direct_purchase_id', 'mutation_type', 'quantity_change', 'stock_before', 'stock_after', 'reference_number', 'note'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(AtkItem::class, 'atk_item_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
