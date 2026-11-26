<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemEvent extends Model
{
    protected $fillable = ['item_id', 'status_id', 'description'];

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }
}
