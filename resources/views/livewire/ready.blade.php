<div class="space-y-4">
    <h1 class="text-2xl font-bold">Ready for pickup</h1>

    @forelse ($groups as $group)
        @php
            $batch = $group['batch'];
            $customer = $batch->customer;
            $balance = $batch->balanceCents();
            $names = $group['ready']->map(fn ($i) => Str::lower($i->title()))->join(', ', ' and ');
            $message = "Hi {$customer->name}, your {$names} ".($group['ready']->count() > 1 ? 'are' : 'is').' ready for pickup!'
                .($balance > 0 ? ' Balance due: '.\App\Support\Money::format($balance).'.' : '');
        @endphp
        <section class="card space-y-3" wire:key="batch-{{ $batch->id }}">
            <div class="flex items-start justify-between gap-3">
                <div>
                    <a href="{{ route('batches.show', $batch) }}" wire:navigate class="text-lg font-semibold">{{ $customer->name }}</a>
                    <p class="text-sm text-stone-600">
                        {{ $group['ready']->count() }} ready
                        @if ($group['waiting']) · {{ $group['waiting'] }} still in progress @endif
                        @if ($group['readySince']) · waiting {{ $group['readySince']->diffForHumans(syntax: \Carbon\CarbonInterface::DIFF_ABSOLUTE) }} @endif
                    </p>
                </div>
                <div class="text-right">
                    <div class="text-sm text-stone-500">{{ $balance > 0 ? 'Due' : 'Paid' }}</div>
                    <div class="font-bold {{ $balance > 0 ? 'text-red-700' : 'text-green-700' }}">{{ \App\Support\Money::format(max($balance, 0)) }}</div>
                </div>
            </div>

            <div class="divide-y divide-stone-100 rounded-xl border border-stone-100">
                @foreach ($group['ready'] as $item)
                    <x-item-row :item="$item" :show-customer="false" wire:key="item-{{ $item->id }}" />
                @endforeach
            </div>

            <x-contact-buttons :customer="$customer" :message="$message" />
            @unless ($customer->phone)
                <p class="text-sm text-stone-500">No phone number on file.</p>
            @endunless

            <button type="button" wire:click="pickUp({{ $batch->id }})"
                    wire:confirm="Mark {{ $customer->name }}’s ready items as picked up?{{ $balance > 0 ? ' Balance due is '.\App\Support\Money::format($balance).' — record the payment on the batch page.' : '' }}"
                    class="btn w-full bg-green-700 text-white hover:bg-green-800">Picked up</button>
        </section>
    @empty
        <p class="card text-center text-stone-500">Nothing is ready for pickup.</p>
    @endforelse
</div>
