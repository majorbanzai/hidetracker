<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\Status;
use Illuminate\Database\Eloquent\Builder;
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
            ->orderByRaw('due_on is null, due_on')
            ->orderBy('tag_number')
            ->get();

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
