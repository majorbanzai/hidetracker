<?php

namespace App\Livewire;

use App\Models\Customer;
use App\Models\Status;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Title('Hunters · Hide Tracker')]
class Customers extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    public function updatedSearch(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        return view('livewire.customers', [
            'customers' => Customer::search($this->search)
                ->withCount(['items as active_items_count' => fn ($q) => $q->whereHas('status', fn ($s) => $s->where('stage', '!=', Status::STAGE_DONE))])
                ->orderBy('name')
                ->paginate(30),
        ]);
    }
}
