<div class="space-y-5">
    <div>
        <a href="{{ route('customers.index') }}" wire:navigate class="text-sm font-medium text-hide-700">← Hunters</a>
        <h1 class="text-2xl font-bold">{{ $customer->name }}</h1>
    </div>

    <x-contact-buttons :customer="$customer" />

    <section class="card">
        <div class="mb-2 flex items-center justify-between">
            <h2 class="section-title mb-0">Contact</h2>
            @unless ($editing)<button type="button" wire:click="edit" class="text-sm font-medium text-hide-700">Edit</button>@endunless
        </div>
        @if ($editing)
            <form wire:submit="save" class="grid gap-3 sm:grid-cols-2">
                <div class="sm:col-span-2"><label class="label">Name</label><input wire:model="form.name" class="input">@error('form.name')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">Phone</label><input wire:model="form.phone" type="tel" class="input"></div>
                <div><label class="label">Email</label><input wire:model="form.email" type="email" class="input">@error('form.email')<p class="error">{{ $message }}</p>@enderror</div>
                <div class="sm:col-span-2"><label class="label">Address</label><textarea wire:model="form.address" rows="2" class="input"></textarea></div>
                <div class="sm:col-span-2"><label class="label">Notes</label><textarea wire:model="form.notes" rows="2" class="input"></textarea></div>
                <button class="btn-primary">Save</button>
                <button type="button" wire:click="$set('editing', false)" class="btn-secondary">Cancel</button>
            </form>
        @else
            <dl class="space-y-2 text-sm">
                <div><dt class="text-stone-500">Phone</dt><dd>{{ $customer->formattedPhone() ?? '—' }}</dd></div>
                <div><dt class="text-stone-500">Email</dt><dd>{{ $customer->email ?? '—' }}</dd></div>
                <div><dt class="text-stone-500">Address</dt><dd class="whitespace-pre-line">{{ $customer->address ?? '—' }}</dd></div>
                @if ($customer->notes)<div><dt class="text-stone-500">Notes</dt><dd class="whitespace-pre-line">{{ $customer->notes }}</dd></div>@endif
            </dl>
        @endif
    </section>

    <div class="flex items-center justify-between">
        <h2 class="section-title mb-0">Batches</h2>
        <a href="{{ route('intake', ['customer' => $customer->id]) }}" wire:navigate class="text-sm font-medium text-hide-700">+ New intake</a>
    </div>
    @forelse ($customer->batches as $batch)
        <section class="card p-1" wire:key="b-{{ $batch->id }}">
            <a href="{{ route('batches.show', $batch) }}" wire:navigate
               class="mb-1 flex items-center justify-between gap-3 rounded-xl bg-hide-100 px-3 py-2.5 hover:bg-hide-200 active:bg-hide-200">
                <div class="min-w-0">
                    <div class="truncate text-lg font-bold text-hide-800">{{ $batch->label() }}</div>
                    <div class="text-xs text-stone-600">
                        Received {{ $batch->received_on->format('M j, Y') }} · {{ $batch->items->count() }} {{ Str::plural('item', $batch->items->count()) }}
                    </div>
                </div>
                <div class="flex shrink-0 items-center gap-2">
                    @if ($batch->balanceCents() > 0)
                        <span class="pill bg-red-100 text-red-700">{{ \App\Support\Money::format($batch->balanceCents()) }} due</span>
                    @endif
                    <span class="flex items-center text-sm font-semibold text-hide-700">
                        View
                        <svg class="size-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/></svg>
                    </span>
                </div>
            </a>
            <div class="divide-y divide-stone-100">
                @foreach ($batch->items as $item)
                    <x-item-row :item="$item" :show-customer="false" wire:key="i-{{ $item->id }}" />
                @endforeach
            </div>
        </section>
    @empty
        <p class="card text-center text-stone-500">No batches yet.</p>
        <button type="button" wire:click="delete" wire:confirm="Delete {{ $customer->name }}?" class="btn-danger w-full">Delete hunter</button>
    @endforelse
</div>
