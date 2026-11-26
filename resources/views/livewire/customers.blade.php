<div class="space-y-4">
    <h1 class="text-2xl font-bold">Hunters</h1>
    <input wire:model.live.debounce.300ms="search" type="search" class="input" placeholder="Search name, phone, email">

    <div class="card divide-y divide-stone-100 p-1">
        @forelse ($customers as $customer)
            <a href="{{ route('customers.show', $customer) }}" wire:navigate wire:key="c-{{ $customer->id }}" class="flex items-center justify-between gap-3 rounded-xl px-3 py-3 hover:bg-hide-50">
                <div class="min-w-0">
                    <div class="truncate font-medium">{{ $customer->name }}</div>
                    <div class="text-sm text-stone-500">{{ $customer->formattedPhone() ?? $customer->email ?? '—' }}</div>
                </div>
                @if ($customer->active_items_count)
                    <span class="pill bg-hide-100 text-hide-800">{{ $customer->active_items_count }} in shop</span>
                @endif
            </a>
        @empty
            <p class="p-4 text-center text-stone-500">No hunters found. New hunters are added during intake.</p>
        @endforelse
    </div>
    {{ $customers->links() }}
</div>
