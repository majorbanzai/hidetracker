<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class Photo extends Model
{
    protected $fillable = ['item_id', 'path', 'kind'];

    protected static function booted(): void
    {
        static::deleted(fn (Photo $photo) => Storage::disk('photos')->delete($photo->path));
    }

    public function item(): BelongsTo
    {
        return $this->belongsTo(Item::class);
    }

    public function url(): string
    {
        return route('photos.show', $this);
    }
}
