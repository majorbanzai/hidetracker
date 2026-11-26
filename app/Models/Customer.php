<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Customer extends Model
{
    protected $fillable = ['name', 'phone', 'email', 'address', 'notes'];

    public function batches(): HasMany
    {
        return $this->hasMany(Batch::class)->latest('received_on');
    }

    public function items(): HasManyThrough
    {
        return $this->hasManyThrough(Item::class, Batch::class);
    }

    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        $term = trim((string) $term);
        if ($term === '') {
            return $query;
        }

        $digits = preg_replace('/\D/', '', $term);

        return $query->where(function (Builder $q) use ($term, $digits) {
            $q->where('name', 'like', "%{$term}%")->orWhere('email', 'like', "%{$term}%");
            if (strlen($digits) >= 3) {
                $q->orWhere('phone', 'like', "%{$digits}%");
            }
        });
    }

    /** Store phone numbers as digits only so search and tel:/sms: links work. */
    public function setPhoneAttribute(?string $value): void
    {
        $this->attributes['phone'] = $value ? preg_replace('/\D/', '', $value) : null;
    }

    public function formattedPhone(): ?string
    {
        $p = $this->phone;
        if (! $p) {
            return null;
        }
        if (strlen($p) === 11 && $p[0] === '1') {
            $p = substr($p, 1);
        }

        return strlen($p) === 10
            ? sprintf('(%s) %s-%s', substr($p, 0, 3), substr($p, 3, 3), substr($p, 6))
            : $this->phone;
    }
}
