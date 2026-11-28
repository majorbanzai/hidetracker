<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\Status;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Session;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Title('Board · Hide Tracker')]
class Board extends Component
{
    #[Url]
    public string $type = '';

    /** '' = everything in the shop, 'overdue', 'out' (sent out) */
    #[Url]
    public string $show = '';

    #[Url(as: 'q')]
    public string $search = '';

    /** Sort within each status group. Remembered for the session. */
    #[Session]
    public string $sort = 'due';

    public const SORTS = [
        'due' => 'Due date',
        'oldest' => 'Oldest first',
        'newest' => 'Newest first',
        'tag' => 'Tag #',
        'hunter' => 'Hunter',
        'batch' => 'Batch',
    ];

    public function updatedSort(): void
    {
        if (! array_key_exists($this->sort, self::SORTS)) {
            $this->sort = 'due';
        }
    }

    /** Ordered [key extractor, direction] pairs; later pairs break ties. @return array<int, array{0: callable, 1: string}> */
    private function sortRules(): array
    {
        $tag = [fn (Item $i) => $i->tag_number, 'asc'];
        $received = fn (Item $i) => $i->batch->received_on->toDateString().'|'.str_pad((string) $i->batch_id, 10, '0', STR_PAD_LEFT);

        return match ($this->sort) {
            'oldest' => [[$received, 'asc'], $tag],
            'newest' => [[$received, 'desc'], $tag],
            'tag' => [$tag],
            'hunter' => [[fn (Item $i) => mb_strtolower($i->batch->customer->name), 'asc'], [$received, 'asc'], $tag],
            'batch' => [[fn (Item $i) => mb_strtolower($i->batch->name ?? ''), 'asc'], [fn (Item $i) => $i->batch_id, 'asc'], $tag],
            // Due date: soonest first, items without a date last.
            default => [[fn (Item $i) => $i->due_on?->toDateString() ?? '9999-12-31', 'asc'], $tag],
        };
    }

    public function render()
    {
        $items = Item::query()
            ->with('status', 'batch.customer')
            ->active()
            ->when($this->type, fn (Builder $q) => $q->where('item_type', $this->type))
            ->when($this->show === 'overdue', fn (Builder $q) => $q->overdue())
            ->when($this->show === 'out', fn (Builder $q) => $q->whereNotNull('sent_out_to'))
            ->when(trim($this->search) !== '', function (Builder $q) {
                $term = trim($this->search);
                $q->where(fn (Builder $q) => $q
                    ->where('tag_number', 'like', "%{$term}%")
                    ->orWhere('species', 'like', "%{$term}%")
                    ->orWhere('game_tag', 'like', "%{$term}%")
                    ->orWhereHas('batch', fn (Builder $b) => $b->where('name', 'like', "%{$term}%"))
                    // Full batch label like NOV26-37 -> batch id 37
                    ->when(preg_match('/-(\d+)$/', $term, $m), fn (Builder $q) => $q->orWhere('batch_id', (int) $m[1]))
                    ->orWhereHas('batch.customer', fn (Builder $c) => $c->search($term)));
            })
            ->get()
            ->sort(function (Item $a, Item $b) use (&$rules) {
                $rules ??= $this->sortRules();
                foreach ($rules as [$key, $direction]) {
                    if ($cmp = $key($a) <=> $key($b)) {
                        return $direction === 'desc' ? -$cmp : $cmp;
                    }
                }

                return 0;
            })
            ->values();

        $statuses = Status::query()
            ->where('stage', '!=', Status::STAGE_DONE)
            ->when($this->type, fn (Builder $q) => $q->where('item_type', $this->type))
            ->orderBy('item_type')->orderBy('sort_order')
            ->get();

        return view('livewire.board', [
            'groups' => $statuses
                ->map(fn (Status $s) => ['status' => $s, 'items' => $items->where('status_id', $s->id)])
                ->filter(fn ($g) => $g['items']->isNotEmpty()),
            'total' => $items->count(),
        ]);
    }
}
