<?php

namespace App\Livewire;

use App\Models\Customer;
use Livewire\Component;

class CustomerShow extends Component
{
    public Customer $customer;

    public bool $editing = false;

    public array $form = [];

    public function edit(): void
    {
        $this->form = $this->customer->only(['name', 'phone', 'email', 'address', 'notes']);
        $this->editing = true;
    }

    public function save(): void
    {
        $data = $this->validate([
            'form.name' => 'required|string|max:255',
            'form.phone' => 'nullable|string|max:32',
            'form.email' => 'nullable|email|max:255',
            'form.address' => 'nullable|string|max:1000',
            'form.notes' => 'nullable|string|max:2000',
        ])['form'];

        $this->customer->update(array_map(fn ($v) => $v === '' ? null : $v, $data));
        $this->editing = false;
    }

    public function delete()
    {
        abort_if($this->customer->batches()->exists(), 422, 'Hunter has batches.');
        $this->customer->delete();

        return $this->redirectRoute('customers.index', navigate: true);
    }

    public function render()
    {
        $this->customer->load('batches.items.status', 'batches.items.batch.customer', 'batches.payments');

        return view('livewire.customer-show')->title($this->customer->name.' · Hide Tracker');
    }
}
