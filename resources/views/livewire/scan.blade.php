<div class="space-y-5">
    <x-scanner label="Scan a tag" class="text-lg" @tag-scanned="$wire.lookup($event.detail.tag)" />

    <form wire:submit="lookup" class="flex gap-2">
        <input wire:model="tag" type="text" inputmode="numeric" autocomplete="off" placeholder="…or type tag #"
               class="input flex-1 font-mono" aria-label="Tag number">
        <button class="btn-secondary">Go</button>
    </form>

    <div class="grid grid-cols-2 gap-3">
        <a href="{{ route('board') }}" wire:navigate class="card">
            <div class="text-3xl font-bold">{{ $working }}</div>
            <div class="text-sm text-stone-600">In the shop</div>
        </a>
        <a href="{{ route('ready') }}" wire:navigate class="card">
            <div class="text-3xl font-bold text-green-700">{{ $ready }}</div>
            <div class="text-sm text-stone-600">Ready for pickup</div>
        </a>
        <a href="{{ route('board', ['show' => 'overdue']) }}" wire:navigate class="card">
            <div class="text-3xl font-bold {{ $overdue ? 'text-red-600' : '' }}">{{ $overdue }}</div>
            <div class="text-sm text-stone-600">Overdue</div>
        </a>
        <a href="{{ route('board', ['show' => 'out']) }}" wire:navigate class="card">
            <div class="text-3xl font-bold text-sky-700">{{ $sentOut }}</div>
            <div class="text-sm text-stone-600">Sent out</div>
        </a>
    </div>

    @if ($recent->isNotEmpty())
        <section>
            <h2 class="section-title">Recent activity</h2>
            <div class="card divide-y divide-stone-100 p-0">
                @foreach ($recent as $event)
                    <a href="{{ route('items.show', $event->item) }}" wire:navigate class="flex items-center gap-3 px-4 py-3 text-sm">
                        <span class="font-mono font-semibold">#{{ $event->item->tag_number }}</span>
                        <span class="min-w-0 flex-1 truncate text-stone-700">{{ $event->description }} <span class="text-stone-500">· {{ $event->item->batch->customer->name }}</span></span>
                        <span class="shrink-0 text-xs text-stone-500">{{ $event->created_at->diffForHumans(short: true) }}</span>
                    </a>
                @endforeach
            </div>
        </section>
    @endif
</div>
