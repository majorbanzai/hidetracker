<?php

namespace App\Livewire;

use App\Models\Batch;
use App\Models\Item;
use App\Models\Status;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Ready for pickup · Hide Tracker')]
class Ready extends Component
{
    public function pickUp(int $batchId): void
    {
        $done = Status::where('stage', Status::STAGE_DONE)->get()->keyBy('item_type');
        $items = Item::with('status')->where('batch_id', $batchId)->get();

        foreach ($items as $item) {
            if ($item->status->isReady() && isset($done[$item->item_type])) {
                $item->moveTo($done[$item->item_type]);
            }
        }
    }

    public function render()
    {
        $batches = Batch::query()
            ->whereHas('items.status', fn ($q) => $q->where('stage', Status::STAGE_READY))
            ->with(['customer', 'payments', 'items.status', 'items.batch.customer', 'items.events'])
            ->get()
            ->map(function (Batch $batch) {
                $ready = $batch->items->filter(fn (Item $i) => $i->status->isReady());
                // When did the most recent item become ready?
                $readySince = $ready->map(fn (Item $i) => $i->events->firstWhere('status_id', $i->status_id)?->created_at)->filter()->min();

                return compact('batch', 'ready', 'readySince') + [
                    'waiting' => $batch->items->count() - $ready->count() - $batch->items->filter(fn (Item $i) => $i->status->isDone())->count(),
                ];
            })
            ->sortBy('readySince');

        return view('livewire.ready', ['groups' => $batches]);
    }
}
