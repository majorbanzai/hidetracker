<?php

namespace App\Livewire;

use App\Models\Batch;
use App\Models\Payment;
use App\Models\Status;
use App\Support\Money;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Component;

class BatchShow extends Component
{
    public Batch $batch;

    public string $amount = '';

    public string $method = 'cash';

    public string $paymentNote = '';

    public bool $showPayment = false;

    public bool $editing = false;

    public string $name = '';

    public string $receivedOn = '';

    public string $dueOn = '';

    public string $notes = '';

    public function addPayment(): void
    {
        $this->validate([
            'amount' => ['required', 'regex:/^\$?[\d,]*(\.\d{0,2})?$/'],
            'method' => ['required', Rule::in(array_keys(Payment::METHODS))],
            'paymentNote' => ['nullable', 'string', 'max:255'],
        ], ['amount.regex' => 'Enter a dollar amount.']);

        $cents = Money::parse($this->amount);
        if (! $cents) {
            $this->addError('amount', 'Enter an amount above zero.');

            return;
        }

        $this->batch->payments()->create([
            'amount_cents' => $cents,
            'method' => $this->method,
            'paid_on' => today(),
            'note' => $this->paymentNote ?: null,
        ]);
        $this->reset('amount', 'paymentNote', 'showPayment');
    }

    public function deletePayment(int $id): void
    {
        $this->batch->payments()->findOrFail($id)->delete();
    }

    public function edit(): void
    {
        $this->name = $this->batch->name ?? '';
        $this->receivedOn = $this->batch->received_on->toDateString();
        $this->dueOn = $this->batch->due_on?->toDateString() ?? '';
        $this->notes = $this->batch->notes ?? '';
        $this->editing = true;
    }

    public function save(): void
    {
        $this->validate(['name' => 'required|string|max:50', 'receivedOn' => 'required|date', 'dueOn' => 'nullable|date', 'notes' => 'nullable|string|max:2000']);

        DB::transaction(function () {
            $oldDue = $this->batch->due_on?->toDateString();
            $this->batch->update(['name' => trim($this->name), 'received_on' => $this->receivedOn, 'due_on' => $this->dueOn ?: null, 'notes' => $this->notes ?: null]);

            // Items that still followed the batch due date move with it.
            if ($oldDue !== ($this->dueOn ?: null)) {
                $this->batch->items()->where(fn ($q) => $oldDue ? $q->whereDate('due_on', $oldDue) : $q->whereNull('due_on'))
                    ->update(['due_on' => $this->dueOn ?: null]);
            }
        });
        $this->editing = false;
    }

    /** Mark every item that's ready for pickup as picked up. */
    public function pickUpReady(): void
    {
        $done = Status::where('stage', Status::STAGE_DONE)->get()->keyBy('item_type');

        foreach ($this->batch->items()->with('status')->get() as $item) {
            if ($item->status->isReady() && isset($done[$item->item_type])) {
                $item->moveTo($done[$item->item_type]);
            }
        }
    }

    public function render()
    {
        $this->batch->load('customer', 'items.status', 'items.batch.customer', 'payments');

        return view('livewire.batch-show', [
            'readyCount' => $this->batch->items->filter(fn ($i) => $i->status->isReady())->count(),
        ])->title($this->batch->customer->name.' · '.$this->batch->label());
    }
}
