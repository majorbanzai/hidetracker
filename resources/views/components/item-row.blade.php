@props(['item', 'showCustomer' => true, 'showBatch' => false])
<a href="{{ route('items.show', $item) }}" wire:navigate {{ $attributes->except('class') }}
   class="flex items-center gap-3 rounded-xl px-3 py-3 hover:bg-hide-50 active:bg-hide-100">
    <div class="flex size-11 shrink-0 items-center justify-center rounded-lg {{ $item->item_type === 'skull' ? 'bg-stone-100 text-stone-700' : 'bg-hide-100 text-hide-800' }} text-xs font-bold uppercase">
        {{ $item->item_type === 'skull' ? 'Skull' : 'Hide' }}
    </div>
    <div class="min-w-0 flex-1">
        <div class="flex items-baseline gap-2">
            <span class="font-mono text-sm font-semibold">#{{ $item->tag_number }}</span>
            <span class="truncate text-sm text-stone-600">{{ $item->title() }}{{ $item->service ? ' · '.$item->service : '' }}</span>
        </div>
        @if ($showCustomer || $showBatch)
            <div class="mt-0.5 flex min-w-0 items-baseline gap-x-2 text-sm">
                @if ($showCustomer)
                    <span class="truncate text-stone-800">{{ $item->batch->customer->name }}</span>
                @endif
                @if ($showBatch)
                    <span class="shrink-0 font-semibold text-hide-700">{{ $item->batch->label() }}</span>
                    @if ($item->due_on)
                        <span class="shrink-0 text-xs text-stone-500">due {{ $item->due_on->format('M j') }}</span>
                    @endif
                @endif
            </div>
        @endif
        <div class="mt-1 flex flex-wrap items-center gap-1">
            <x-status-pill :item="$item" />
        </div>
    </div>
    <svg class="size-5 shrink-0 text-stone-400" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/></svg>
</a>
