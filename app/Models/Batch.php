<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Batch extends Model
{
    protected $fillable = ['customer_id', 'received_on', 'due_on', 'agreement_path', 'notes'];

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

    public function label(): string
    {
        return 'Batch #'.$this->id;
    }
}
