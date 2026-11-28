@php $customer = $batch->customer; $balance = $batch->balanceCents(); @endphp
<div class="space-y-5">
    <div>
        <a href="{{ route('customers.show', $customer) }}" wire:navigate class="text-sm font-medium text-hide-700">← {{ $customer->name }}</a>
        <h1 class="text-2xl font-bold">{{ $batch->label() }}</h1>
        <p class="text-stone-600">Received {{ $batch->received_on->format('M j, Y') }}@if ($batch->due_on) · est. done {{ $batch->due_on->format('M j, Y') }}@endif</p>
    </div>

    <x-contact-buttons :customer="$customer" />

    @if ($readyCount)
        <button type="button" wire:click="pickUpReady"
                wire:confirm="Mark {{ $readyCount }} ready {{ Str::plural('item', $readyCount) }} as picked up?{{ $balance > 0 ? ' Balance due is '.\App\Support\Money::format($balance).'.' : '' }}"
                class="btn w-full bg-green-700 text-white hover:bg-green-800">
            Picked up: {{ $readyCount }} ready {{ Str::plural('item', $readyCount) }}
        </button>
    @endif

    <section>
        <div class="mb-2 flex items-center justify-between">
            <h2 class="section-title mb-0">Items ({{ $batch->items->count() }})</h2>
            <a href="{{ route('intake', ['batch' => $batch->id]) }}" wire:navigate class="text-sm font-medium text-hide-700">+ Add item</a>
        </div>
        <div class="card divide-y divide-stone-100 p-1">
            @foreach ($batch->items as $item)
                <x-item-row :item="$item" :show-customer="false" wire:key="item-{{ $item->id }}" />
            @endforeach
        </div>
    </section>

    <section class="card space-y-3">
        <h2 class="section-title mb-0">Money</h2>
        <dl class="space-y-1 text-sm">
            <div class="flex justify-between"><dt>Total</dt><dd class="font-medium">{{ \App\Support\Money::format($batch->totalCents()) }}</dd></div>
            @foreach ($batch->payments as $payment)
                <div class="flex items-center justify-between text-stone-600" wire:key="pay-{{ $payment->id }}">
                    <dt>
                        {{ $payment->note ?: 'Payment' }} · {{ \App\Models\Payment::METHODS[$payment->method] ?? $payment->method }} · {{ $payment->paid_on->format('M j') }}
                        <button type="button" wire:click="deletePayment({{ $payment->id }})" wire:confirm="Remove this payment?" class="ml-1 text-xs text-red-600">remove</button>
                    </dt>
                    <dd>−{{ \App\Support\Money::format($payment->amount_cents) }}</dd>
                </div>
            @endforeach
            <div class="flex justify-between border-t border-stone-200 pt-2 text-base font-bold {{ $balance > 0 ? 'text-red-700' : 'text-green-700' }}">
                <dt>{{ $balance >= 0 ? 'Balance due' : 'Credit' }}</dt><dd>{{ \App\Support\Money::format(abs($balance)) }}</dd>
            </div>
        </dl>

        @if ($showPayment)
            <form wire:submit="addPayment" class="grid grid-cols-2 gap-2">
                <div>
                    <input wire:model="amount" inputmode="decimal" class="input" placeholder="Amount" autofocus>
                    @error('amount') <p class="error">{{ $message }}</p> @enderror
                </div>
                <select wire:model="method" class="input">
                    @foreach (\App\Models\Payment::METHODS as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                </select>
                <input wire:model="paymentNote" class="input col-span-2" placeholder="Note (optional)">
                <button class="btn-primary">Save</button>
                <button type="button" wire:click="$set('showPayment', false)" class="btn-secondary">Cancel</button>
            </form>
        @else
            <button type="button" wire:click="$set('showPayment', true)" class="btn-secondary w-full">+ Record payment</button>
        @endif
    </section>

    <section class="card">
        <div class="mb-2 flex items-center justify-between">
            <h2 class="section-title mb-0">Batch details</h2>
            @unless ($editing)<button type="button" wire:click="edit" class="text-sm font-medium text-hide-700">Edit</button>@endunless
        </div>
        @if ($editing)
            <form wire:submit="save" class="grid grid-cols-2 gap-3">
                <div class="col-span-2">
                    <label class="label">Batch name</label>
                    <div class="flex items-center gap-2">
                        <input wire:model="name" class="input flex-1" maxlength="50" autocomplete="off">
                        <span class="shrink-0 font-mono text-stone-500">-{{ $batch->id }}</span>
                    </div>
                    @error('name') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div><label class="label">Received</label><input wire:model="receivedOn" type="date" class="input"></div>
                <div><label class="label">Est. done by</label><input wire:model="dueOn" type="date" class="input"></div>
                <div class="col-span-2"><label class="label">Notes</label><textarea wire:model="notes" rows="3" class="input"></textarea></div>
                <button class="btn-primary">Save</button>
                <button type="button" wire:click="$set('editing', false)" class="btn-secondary">Cancel</button>
            </form>
        @else
            <p class="text-sm whitespace-pre-line text-stone-700">{{ $batch->notes ?: 'No notes.' }}</p>
        @endif
    </section>
</div>
