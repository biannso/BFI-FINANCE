<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class AtkItem extends Model
{
    protected $fillable = ['code', 'name', 'category', 'unit', 'item_type', 'stock', 'minimum_stock', 'location', 'status', 'description', 'created_by'];

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function requestItems(): HasMany
    {
        return $this->hasMany(NeedRequestItem::class, 'atk_item_id');
    }
}
