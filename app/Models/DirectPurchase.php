<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DirectPurchase extends Model
{
    protected $fillable = ['purchase_number', 'created_by', 'atk_item_id', 'item_name', 'item_type', 'quantity', 'unit', 'unit_price', 'total_amount', 'seller_name', 'purchased_on', 'evidence_path', 'asset_category', 'asset_location', 'responsible_person', 'note'];

    protected function casts(): array
    {
        return ['purchased_on' => 'date', 'unit_price' => 'decimal:2', 'total_amount' => 'decimal:2'];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(AtkItem::class, 'atk_item_id');
    }

    public function assets(): HasMany
    {
        return $this->hasMany(Asset::class);
    }

    public function stockMutations(): HasMany
    {
        return $this->hasMany(StockMutation::class);
    }
}
