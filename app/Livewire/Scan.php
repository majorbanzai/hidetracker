<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\ItemEvent;
use App\Models\Status;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Title('Scan · Hide Tracker')]
class Scan extends Component
{
    public string $tag = '';

    public function lookup(?string $tag = null)
    {
        $tag = Item::normalizeTag($tag ?? $this->tag);
        if ($tag === '') {
            return null;
        }

        return $this->redirectRoute('tags.lookup', ['tag' => $tag], navigate: true);
    }

    public function render()
    {
        $counts = Item::query()
            ->join('statuses', 'statuses.id', '=', 'items.status_id')
            ->where('statuses.stage', '!=', Status::STAGE_DONE)
            ->selectRaw('statuses.stage, count(*) as n')
            ->groupBy('statuses.stage')
            ->pluck('n', 'stage');

        return view('livewire.scan', [
            'working' => $counts[Status::STAGE_WORKING] ?? 0,
            'ready' => $counts[Status::STAGE_READY] ?? 0,
            'overdue' => Item::overdue()->count(),
            'sentOut' => Item::active()->whereNotNull('sent_out_to')->count(),
            'recent' => ItemEvent::with('item.batch.customer')->latest()->latest('id')->limit(8)->get(),
        ]);
    }
}
