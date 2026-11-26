<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Status extends Model
{
    public const STAGE_WORKING = 'working';

    public const STAGE_READY = 'ready';

    public const STAGE_DONE = 'done';

    public const STAGES = [
        self::STAGE_WORKING => 'In the shop',
        self::STAGE_READY => 'Ready for pickup',
        self::STAGE_DONE => 'Picked up',
    ];

    protected $fillable = ['item_type', 'name', 'sort_order', 'stage'];

    public function items(): HasMany
    {
        return $this->hasMany(Item::class);
    }

    public function scopeForType(Builder $query, string $type): Builder
    {
        return $query->where('item_type', $type)->orderBy('sort_order');
    }

    public function isReady(): bool
    {
        return $this->stage === self::STAGE_READY;
    }

    public function isDone(): bool
    {
        return $this->stage === self::STAGE_DONE;
    }
}
