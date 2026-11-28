<div class="space-y-4">
    <div class="flex items-center justify-between">
        <h1 class="text-2xl font-bold">Board</h1>
        <label class="flex items-center gap-2 text-sm text-stone-600">
            Sort
            <select wire:model.live="sort" class="rounded-lg border border-stone-300 bg-white px-2 py-1.5 text-sm font-medium text-stone-800">
                @foreach (\App\Livewire\Board::SORTS as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </select>
        </label>
    </div>
    <p class="-mt-2 text-sm text-stone-500">{{ $total }} {{ Str::plural('item', $total) }}</p>

    <input wire:model.live.debounce.300ms="search" type="search" class="input" placeholder="Search tag, hunter, species, game tag…">

    <div class="-mx-4 flex gap-2 overflow-x-auto px-4 pb-1 text-sm font-medium">
        @foreach (['' => 'All', 'hide' => 'Hides', 'skull' => 'Skulls'] as $v => $l)
            <button type="button" wire:click="$set('type', '{{ $v }}')" class="shrink-0 rounded-full px-4 py-2 {{ $type === $v ? 'bg-hide-700 text-white' : 'bg-white text-stone-700 ring-1 ring-stone-300' }}">{{ $l }}</button>
        @endforeach
        <span class="w-px shrink-0 bg-stone-300"></span>
        @foreach (['' => 'In shop', 'overdue' => 'Overdue', 'out' => 'Sent out'] as $v => $l)
            <button type="button" wire:click="$set('show', '{{ $v }}')" class="shrink-0 rounded-full px-4 py-2 {{ $show === $v ? 'bg-hide-700 text-white' : 'bg-white text-stone-700 ring-1 ring-stone-300' }}">{{ $l }}</button>
        @endforeach
    </div>

    @forelse ($groups as $group)
        <section x-data="{ open: true }" wire:key="status-{{ $group['status']->id }}">
            <button type="button" @click="open = !open" class="mb-2 flex w-full items-center justify-between">
                <h2 class="section-title mb-0">
                    @if (! $type){{ \App\Models\Item::TYPES[$group['status']->item_type] }}s · @endif{{ $group['status']->name }}
                    <span class="ml-1 rounded-full bg-stone-200 px-2 py-0.5 text-stone-700">{{ $group['items']->count() }}</span>
                </h2>
                <svg class="size-4 text-stone-400 transition" :class="open || '-rotate-90'" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m6 9 6 6 6-6"/></svg>
            </button>
            <div x-show="open" class="card divide-y divide-stone-100 p-1">
                @foreach ($group['items'] as $item)
                    <x-item-row :item="$item" :show-batch="true" wire:key="item-{{ $item->id }}" />
                @endforeach
            </div>
        </section>
    @empty
        <p class="card text-center text-stone-500">Nothing here.</p>
    @endforelse
</div>
