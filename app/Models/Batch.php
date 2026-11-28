<?php

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;

class Batch extends Model
{
    protected $fillable = ['customer_id', 'name', 'received_on', 'due_on', 'agreement_path', 'notes'];

    protected function casts(): array
    {
        return [
            'received_on' => 'date',
            'due_on' => 'date',
        ];
    }

    public function customer(): BelongsTo
    {
        return $this->belongsTo(Customer::class);
    }

    public function items(): HasMany
    {
        return $this->hasMany(Item::class)->orderBy('tag_number');
    }

    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->orderBy('paid_on');
    }

    public function totalCents(): int
    {
        return (int) $this->items->sum('price_cents');
    }

    public function paidCents(): int
    {
        return (int) $this->payments->sum('amount_cents');
    }

    public function balanceCents(): int
    {
        return $this->totalCents() - $this->paidCents();
    }

    /** Default batch name: month + 2-digit year, e.g. NOV26. */
    public static function defaultName(DateTimeInterface|string|null $date = null): string
    {
        return strtoupper(Carbon::parse($date ?? today())->format('My'));
    }

    /** Display name: the user-entered name plus the unique batch id, e.g. NOV26-37. */
    public function label(): string
    {
        return $this->name ? $this->name.'-'.$this->id : 'Batch #'.$this->id;
    }

    /** Batches for a customer that still have items in the shop or waiting for pickup. */
    public function scopeOpen(Builder $query): Builder
    {
        return $query->whereHas('items.status', fn (Builder $q) => $q->where('stage', '!=', Status::STAGE_DONE));
    }
}
