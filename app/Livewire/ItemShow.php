<?php

namespace App\Livewire;

use App\Models\Item;
use App\Models\Photo;
use App\Models\Status;
use App\Support\Money;
use App\Support\PhotoStore;
use Illuminate\Validation\Rule;
use Livewire\Component;
use Livewire\WithFileUploads;

class ItemShow extends Component
{
    use WithFileUploads;

    public Item $item;

    public bool $editing = false;

    public array $form = [];

    public string $sendOutTo = '';

    public array $newPhotos = [];

    public string $photoKind = 'intake';

    public function mount(Item $item): void
    {
        $this->item = $item;
        $this->photoKind = $item->status->stage === Status::STAGE_WORKING ? 'intake' : 'finished';
    }

    public function setStatus(int $statusId): void
    {
        $status = Status::where('item_type', $this->item->item_type)->findOrFail($statusId);
        $this->item->moveTo($status);
        $this->item->refresh();
    }

    public function sendOut(): void
    {
        $this->validate(['sendOutTo' => 'required|string|max:255'], ['sendOutTo.required' => 'Who is it going to?']);
        $this->item->sendOut(trim($this->sendOutTo));
        $this->sendOutTo = '';
    }

    public function markReturned(): void
    {
        $this->item->markReturned();
    }

    public function edit(): void
    {
        $this->form = [
            'tag_number' => $this->item->tag_number,
            'item_type' => $this->item->item_type,
            'species' => $this->item->species,
            'service' => $this->item->service,
            'game_tag' => $this->item->game_tag,
            'price' => $this->item->price_cents !== null ? number_format($this->item->price_cents / 100, 2, '.', '') : '',
            'due_on' => $this->item->due_on?->toDateString(),
            'notes' => $this->item->notes,
        ];
        $this->editing = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.tag_number' => ['required', 'string', 'max:32', Rule::unique('items', 'tag_number')->ignore($this->item->id)],
            'form.item_type' => ['required', Rule::in(array_keys(Item::TYPES))],
            'form.species' => ['nullable', 'string', 'max:100'],
            'form.service' => ['nullable', 'string', 'max:255'],
            'form.game_tag' => ['nullable', 'string', 'max:100'],
            'form.price' => ['nullable', 'regex:/^\$?[\d,]*(\.\d{0,2})?$/'],
            'form.due_on' => ['nullable', 'date'],
            'form.notes' => ['nullable', 'string', 'max:2000'],
        ], ['form.tag_number.unique' => 'Another item already has this tag.'])['form'];

        $typeChanged = $data['item_type'] !== $this->item->item_type;

        $this->item->fill([
            'tag_number' => Item::normalizeTag($data['tag_number']),
            'item_type' => $data['item_type'],
            'species' => $data['species'] ?: null,
            'service' => $data['service'] ?: null,
            'game_tag' => $data['game_tag'] ?: null,
            'price_cents' => Money::parse($data['price']),
            'due_on' => $data['due_on'] ?: null,
            'notes' => $data['notes'] ?: null,
        ]);

        // Switching hide <-> skull: move to the equivalent-position status of the new type.
        if ($typeChanged) {
            $this->item->status_id = Status::forType($data['item_type'])->where('stage', $this->item->status->stage)->value('id')
                ?? Status::forType($data['item_type'])->value('id');
        }

        $this->item->save();
        $this->item->log('Details edited');
        $this->item->refresh();
        $this->editing = false;
    }

    public function updatedNewPhotos(): void
    {
        $this->validate(['newPhotos.*' => 'image|max:20480']);
        foreach ($this->newPhotos as $upload) {
            PhotoStore::store($upload, $this->item, $this->photoKind);
        }
        $this->newPhotos = [];
    }

    public function deletePhoto(int $photoId): void
    {
        Photo::where('item_id', $this->item->id)->findOrFail($photoId)->delete();
    }

    public function delete()
    {
        $batch = $this->item->batch;
        $this->item->photos->each->delete();
        $this->item->delete();
        session()->flash('notice', "Item #{$this->item->tag_number} deleted.");

        return $this->redirectRoute('batches.show', $batch, navigate: true);
    }

    public function render()
    {
        $this->item->load('batch.customer', 'status', 'photos', 'events');

        return view('livewire.item-show', [
            'statuses' => Status::forType($this->item->item_type)->get(),
            'partners' => Item::query()->whereNotNull('sent_out_to')->distinct()->pluck('sent_out_to'),
        ])->title('#'.$this->item->tag_number.' · Hide Tracker');
    }
}
