<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Payment extends Model
{
    public const METHODS = ['cash' => 'Cash', 'check' => 'Check', 'card' => 'Card', 'venmo' => 'Venmo', 'other' => 'Other'];

    protected $fillable = ['batch_id', 'amount_cents', 'method', 'paid_on', 'note'];

    protected function casts(): array
    {
        return [
            'paid_on' => 'date',
            'amount_cents' => 'integer',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }
}
