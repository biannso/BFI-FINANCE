<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class NeedRequestItem extends Model
{
    protected $fillable = ['need_request_id', 'atk_item_id', 'item_name', 'unit', 'quantity', 'note'];

    public function needRequest(): BelongsTo
    {
        return $this->belongsTo(NeedRequest::class);
    }

    public function atkItem(): BelongsTo
    {
        return $this->belongsTo(AtkItem::class, 'atk_item_id');
    }
}
