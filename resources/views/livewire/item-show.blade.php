@php $customer = $item->batch->customer; @endphp
<div class="space-y-5">
    <div>
        <div class="flex flex-wrap items-center gap-2 text-sm">
            <a href="{{ route('customers.show', $customer) }}" wire:navigate
               class="inline-flex max-w-full items-center gap-1.5 rounded-full bg-white px-3 py-1.5 font-medium text-stone-700 ring-1 ring-stone-300 hover:bg-stone-50">
                <svg class="size-4 shrink-0 text-stone-500" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M20 21v-1a5 5 0 0 0-5-5H9a5 5 0 0 0-5 5v1M12 11a4 4 0 1 0 0-8 4 4 0 0 0 0 8Z"/></svg>
                <span class="truncate">{{ $customer->name }}</span>
            </a>
            <a href="{{ route('batches.show', $item->batch) }}" wire:navigate
               class="inline-flex max-w-full items-center gap-1 rounded-full bg-hide-100 px-3 py-1.5 font-bold text-hide-800 ring-1 ring-hide-300 hover:bg-hide-200">
                <span class="font-medium text-hide-600">Batch</span>
                <span class="truncate">{{ $item->batch->label() }}</span>
                <svg class="size-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="m9 18 6-6-6-6"/></svg>
            </a>
        </div>
        <div class="mt-3 flex items-start justify-between gap-3">
            <div>
                <h1 class="font-mono text-3xl font-bold">#{{ $item->tag_number }}</h1>
                <p class="text-lg text-stone-700">{{ $item->title() }}{{ $item->service ? ' · '.$item->service : '' }}</p>
            </div>
            <x-status-pill :item="$item" />
        </div>
    </div>

    {{-- Status --}}
    <section>
        <h2 class="section-title">Status</h2>
        @php $currentIndex = $statuses->search(fn ($s) => $s->id === $item->status_id); @endphp
        <div class="grid grid-cols-2 gap-2">
            @foreach ($statuses as $index => $status)
                @php
                    $current = $status->id === $item->status_id;
                    $next = $index === $currentIndex + 1;
                @endphp
                <button type="button" wire:click="setStatus({{ $status->id }})" @if ($current) aria-current="step" @endif
                        class="btn justify-start text-left {{ $current ? 'bg-hide-700 text-white' : ($next ? 'border-2 border-hide-600 bg-hide-50 text-hide-900' : 'border border-stone-300 bg-white text-stone-600') }}">
                    <span class="flex size-6 shrink-0 items-center justify-center rounded-full text-xs {{ $current ? 'bg-white text-hide-800' : ($index < $currentIndex ? 'bg-hide-200 text-hide-800' : 'bg-stone-100') }}">
                        {{ $index < $currentIndex ? '✓' : $index + 1 }}
                    </span>
                    {{ $status->name }}
                </button>
            @endforeach
        </div>
    </section>

    {{-- Sent out --}}
    <section class="card">
        @if ($item->isSentOut())
            <div class="flex items-center justify-between gap-3">
                <div>
                    <p class="font-semibold text-sky-800">Sent out to {{ $item->sent_out_to }}</p>
                    <p class="text-sm text-stone-600">since {{ $item->sent_out_on?->format('M j, Y') }}</p>
                </div>
                <button type="button" wire:click="markReturned" class="btn-secondary">Returned</button>
            </div>
        @else
            <form wire:submit="sendOut" class="flex gap-2">
                <input wire:model="sendOutTo" list="partners" class="input flex-1" placeholder="Send out to (tannery, taxidermist…)">
                <datalist id="partners">@foreach ($partners as $p)<option value="{{ $p }}">@endforeach</datalist>
                <button class="btn-secondary">Send out</button>
            </form>
            @error('sendOutTo') <p class="error">{{ $message }}</p> @enderror
        @endif
    </section>

    {{-- Details --}}
    <section class="card">
        <div class="mb-3 flex items-center justify-between">
            <h2 class="section-title mb-0">Details</h2>
            @unless ($editing)
                <button type="button" wire:click="edit" class="text-sm font-medium text-hide-700">Edit</button>
            @endunless
        </div>

        @if ($editing)
            <form wire:submit="save" class="grid gap-3 sm:grid-cols-2">
                <div>
                    <label class="label">Tag #</label>
                    <input wire:model="form.tag_number" class="input font-mono">
                    @error('form.tag_number') <p class="error">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="label">Type</label>
                    <select wire:model="form.item_type" class="input">
                        @foreach (\App\Models\Item::TYPES as $v => $l)<option value="{{ $v }}">{{ $l }}</option>@endforeach
                    </select>
                </div>
                <div><label class="label">Species</label><input wire:model="form.species" class="input"></div>
                <div><label class="label">Service</label><input wire:model="form.service" class="input"></div>
                <div><label class="label">Game tag / license #</label><input wire:model="form.game_tag" class="input"></div>
                <div>
                    <label class="label">Price</label>
                    <input wire:model="form.price" inputmode="decimal" class="input">
                    @error('form.price') <p class="error">Enter a dollar amount.</p> @enderror
                </div>
                <div><label class="label">Est. done by</label><input wire:model="form.due_on" type="date" class="input"></div>
                <div class="sm:col-span-2"><label class="label">Notes</label><textarea wire:model="form.notes" rows="3" class="input"></textarea></div>
                <div class="flex gap-2 sm:col-span-2">
                    <button class="btn-primary flex-1">Save</button>
                    <button type="button" wire:click="$set('editing', false)" class="btn-secondary flex-1">Cancel</button>
                </div>
            </form>
        @else
            <dl class="grid grid-cols-2 gap-x-4 gap-y-3 text-sm">
                <div><dt class="text-stone-500">Hunter</dt><dd><a href="{{ route('customers.show', $customer) }}" wire:navigate class="font-medium text-hide-700">{{ $customer->name }}</a></dd></div>
                <div><dt class="text-stone-500">Phone</dt><dd>@if ($customer->phone)<a href="tel:{{ $customer->phone }}" class="font-medium text-hide-700">{{ $customer->formattedPhone() }}</a>@else — @endif</dd></div>
                <div><dt class="text-stone-500">Game tag / license</dt><dd class="font-medium">{{ $item->game_tag ?: '—' }}</dd></div>
                <div><dt class="text-stone-500">Price</dt><dd class="font-medium">{{ \App\Support\Money::format($item->price_cents) }}</dd></div>
                <div><dt class="text-stone-500">Received</dt><dd>{{ $item->batch->received_on->format('M j, Y') }}</dd></div>
                <div><dt class="text-stone-500">Est. done by</dt><dd class="{{ $item->isOverdue() ? 'font-semibold text-red-600' : '' }}">{{ $item->due_on?->format('M j, Y') ?? '—' }}</dd></div>
                @if ($item->picked_up_at)
                    <div><dt class="text-stone-500">Picked up</dt><dd>{{ $item->picked_up_at->format('M j, Y') }}</dd></div>
                @endif
                @if ($item->notes)
                    <div class="col-span-2"><dt class="text-stone-500">Notes</dt><dd class="whitespace-pre-line">{{ $item->notes }}</dd></div>
                @endif
            </dl>
        @endif
    </section>

    {{-- Photos --}}
    <section class="card">
        <div class="mb-3 flex items-center justify-between gap-3">
            <h2 class="section-title mb-0">Photos</h2>
            <select wire:model="photoKind" class="rounded-lg border border-stone-300 px-2 py-1 text-sm">
                <option value="intake">Drop-off</option>
                <option value="finished">Finished</option>
            </select>
        </div>
        <div class="grid grid-cols-3 gap-2" x-data="{ zoom: null }">
            @foreach ($item->photos as $photo)
                <div class="relative" wire:key="photo-{{ $photo->id }}">
                    <img src="{{ $photo->url() }}" loading="lazy" class="aspect-square w-full cursor-zoom-in rounded-lg bg-stone-100 object-cover" @click="zoom = '{{ $photo->url() }}'">
                    @if ($photo->kind === 'finished')
                        <span class="pill absolute bottom-1 left-1 bg-green-600 text-white">Finished</span>
                    @endif
                    <button type="button" wire:click="deletePhoto({{ $photo->id }})" wire:confirm="Delete this photo?" class="absolute top-1 right-1 flex size-6 items-center justify-center rounded-full bg-black/60 text-xs text-white">✕</button>
                </div>
            @endforeach
            <label class="flex aspect-square cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-stone-300 text-sm text-stone-500">
                <span wire:loading.remove wire:target="newPhotos">+ Photo</span>
                <span wire:loading wire:target="newPhotos">Uploading…</span>
                <input type="file" accept="image/*" multiple wire:model="newPhotos" class="sr-only">
            </label>
            <template x-teleport="body">
                <div x-show="zoom" x-cloak @click="zoom = null" class="fixed inset-0 z-50 flex items-center justify-center bg-black/90 p-2">
                    <img :src="zoom" class="max-h-full max-w-full rounded-lg">
                </div>
            </template>
        </div>
        @error('newPhotos.*') <p class="error">{{ $message }}</p> @enderror
    </section>

    {{-- History --}}
    <section>
        <h2 class="section-title">History</h2>
        <ol class="card space-y-3 text-sm">
            @foreach ($item->events as $event)
                <li class="flex justify-between gap-3">
                    <span>{{ $event->description }}</span>
                    <span class="shrink-0 text-stone-500" title="{{ $event->created_at }}">{{ $event->created_at->format('M j, g:ia') }}</span>
                </li>
            @endforeach
        </ol>
    </section>

    <button type="button" wire:click="delete" wire:confirm="Delete item #{{ $item->tag_number }} and its photos? This can’t be undone." class="btn-danger w-full">Delete item</button>
</div>
