<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Item extends Model
{
    public const TYPES = [
        'hide' => 'Hide',
        'skull' => 'Skull',
    ];

    protected $fillable = [
        'batch_id', 'tag_number', 'item_type', 'species', 'service', 'game_tag',
        'price_cents', 'status_id', 'due_on', 'sent_out_to', 'sent_out_on', 'picked_up_at', 'notes',
    ];

    protected function casts(): array
    {
        return [
            'due_on' => 'date',
            'sent_out_on' => 'date',
            'picked_up_at' => 'datetime',
            'price_cents' => 'integer',
        ];
    }

    public function batch(): BelongsTo
    {
        return $this->belongsTo(Batch::class);
    }

    public function status(): BelongsTo
    {
        return $this->belongsTo(Status::class);
    }

    public function photos(): HasMany
    {
        return $this->hasMany(Photo::class)->latest();
    }

    public function events(): HasMany
    {
        return $this->hasMany(ItemEvent::class)->latest()->latest('id');
    }

    /** Tag numbers are compared as typed/scanned text, trimmed. */
    public static function normalizeTag(?string $tag): string
    {
        return trim((string) $tag);
    }

    public static function findByTag(?string $tag): ?self
    {
        return static::where('tag_number', static::normalizeTag($tag))->first();
    }

    /** Suggest the next sequential tag number, preserving zero padding (00017522 -> 00017523). */
    public static function suggestNextTag(?string $after = null): ?string
    {
        $after ??= static::orderByDesc('id')->value('tag_number');
        if (! $after || ! ctype_digit($after)) {
            return null;
        }

        $next = str_pad((string) ((int) $after + 1), strlen($after), '0', STR_PAD_LEFT);

        return static::where('tag_number', $next)->exists() ? null : $next;
    }

    public function scopeActive(Builder $query): Builder
    {
        return $query->whereHas('status', fn (Builder $q) => $q->where('stage', '!=', Status::STAGE_DONE));
    }

    public function scopeOverdue(Builder $query): Builder
    {
        return $query->active()
            ->whereHas('status', fn (Builder $q) => $q->where('stage', Status::STAGE_WORKING))
            ->whereNotNull('due_on')->whereDate('due_on', '<', today());
    }

    public function typeLabel(): string
    {
        return self::TYPES[$this->item_type] ?? ucfirst($this->item_type);
    }

    public function title(): string
    {
        return trim(($this->species ?? '').' '.$this->typeLabel());
    }

    public function isSentOut(): bool
    {
        return $this->sent_out_to !== null;
    }

    public function isOverdue(): bool
    {
        return $this->due_on !== null
            && $this->due_on->isPast()
            && ! $this->due_on->isToday()
            && $this->status?->stage === Status::STAGE_WORKING;
    }

    public function log(string $description, ?int $statusId = null): ItemEvent
    {
        return $this->events()->create(['description' => $description, 'status_id' => $statusId]);
    }

    public function moveTo(Status $status): void
    {
        if ($status->id === $this->status_id) {
            return;
        }

        DB::transaction(function () use ($status) {
            $this->status()->associate($status);
            $this->picked_up_at = $status->isDone() ? now() : null;
            $this->save();
            $this->log('Status → '.$status->name, $status->id);
        });
    }

    public function sendOut(string $to): void
    {
        $this->update(['sent_out_to' => $to, 'sent_out_on' => today()]);
        $this->log('Sent out to '.$to);
    }

    public function markReturned(): void
    {
        $from = $this->sent_out_to;
        $this->update(['sent_out_to' => null, 'sent_out_on' => null]);
        $this->log('Returned from '.$from);
    }
}
