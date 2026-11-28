<div>
    <h1 class="mb-4 text-2xl font-bold">{{ $batch ? 'Add items to '.$batch->label() : 'New intake' }}</h1>

    @if ($scannedTag)
        <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">
            Tag <span class="font-mono font-semibold">{{ $scannedTag }}</span> isn’t in the system yet. Check it in below.
        </div>
    @endif

    <form wire:submit="save" class="space-y-6">
        {{-- Hunter --}}
        <section class="card space-y-3">
            <h2 class="section-title">Hunter</h2>

            @if ($lockedBatch && $batch)
                <p class="font-semibold">{{ $batch->customer->name }}</p>
            @elseif ($selectedCustomer)
                <div class="flex items-center justify-between gap-3 rounded-xl bg-hide-50 p-3">
                    <div>
                        <p class="font-semibold">{{ $selectedCustomer->name }}</p>
                        <p class="text-sm text-stone-600">{{ $selectedCustomer->formattedPhone() }}</p>
                    </div>
                    <button type="button" wire:click="clearCustomer" class="text-sm font-medium text-hide-700">Change</button>
                </div>
            @elseif ($newCustomer)
                <div class="grid gap-3 sm:grid-cols-2">
                    <div class="sm:col-span-2">
                        <label class="label">Name</label>
                        <input wire:model="customer.name" class="input" autocomplete="off" required>
                        @error('customer.name') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Phone</label>
                        <input wire:model="customer.phone" type="tel" class="input" autocomplete="off">
                    </div>
                    <div>
                        <label class="label">Email</label>
                        <input wire:model="customer.email" type="email" class="input" autocomplete="off">
                        @error('customer.email') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Address</label>
                        <textarea wire:model="customer.address" rows="2" class="input"></textarea>
                    </div>
                </div>
                <button type="button" wire:click="$set('newCustomer', false)" class="text-sm font-medium text-hide-700">← Search existing hunters</button>
            @else
                <input wire:model.live.debounce.250ms="customerSearch" type="search" class="input" placeholder="Search by name or phone" autocomplete="off">
                @error('customerId') <p class="error">{{ $message }}</p> @enderror
                @if ($matches->isNotEmpty())
                    <div class="divide-y divide-stone-100 rounded-xl border border-stone-200">
                        @foreach ($matches as $match)
                            <button type="button" wire:click="selectCustomer({{ $match->id }})" class="block w-full px-3 py-3 text-left hover:bg-hide-50">
                                <span class="font-medium">{{ $match->name }}</span>
                                <span class="text-sm text-stone-500">{{ $match->formattedPhone() }}</span>
                            </button>
                        @endforeach
                    </div>
                @endif
                <button type="button" wire:click="startNewCustomer" class="btn-secondary w-full">+ New hunter{{ $customerSearch ? ': '.$customerSearch : '' }}</button>
            @endif
        </section>

        {{-- New batch, or add to one of this hunter's open batches --}}
        @if ($openBatches->isNotEmpty())
            <section class="card space-y-2">
                <h2 class="section-title">Add to</h2>
                <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-stone-300 px-3 py-3 has-checked:border-hide-600 has-checked:bg-hide-50">
                    <input type="radio" wire:model.live="addToBatchId" value="" class="size-5 accent-hide-700">
                    <span class="font-medium">New batch</span>
                </label>
                @foreach ($openBatches as $open)
                    <label class="flex cursor-pointer items-center gap-3 rounded-xl border border-stone-300 px-3 py-3 has-checked:border-hide-600 has-checked:bg-hide-50" wire:key="open-{{ $open->id }}">
                        <input type="radio" wire:model.live="addToBatchId" value="{{ $open->id }}" class="size-5 accent-hide-700">
                        <span>
                            <span class="font-medium">{{ $open->label() }}</span>
                            <span class="text-sm text-stone-500">· {{ $open->items_count }} {{ Str::plural('item', $open->items_count) }} · received {{ $open->received_on->format('M j') }}</span>
                        </span>
                    </label>
                @endforeach
                @error('addToBatchId') <p class="error">{{ $message }}</p> @enderror
            </section>
        @endif

        {{-- Items --}}
        @foreach ($items as $i => $row)
            <section class="card space-y-3" wire:key="item-{{ $i }}">
                <div class="flex items-center justify-between">
                    <h2 class="section-title mb-0">Item {{ $i + 1 }}</h2>
                    @if (count($items) > 1)
                        <button type="button" wire:click="removeItem({{ $i }})" class="text-sm font-medium text-red-600">Remove</button>
                    @endif
                </div>

                <div>
                    <label class="label">Tag #</label>
                    <div class="flex gap-2">
                        <input wire:model.blur="items.{{ $i }}.tag" inputmode="numeric" class="input flex-1 font-mono text-lg" autocomplete="off">
                        <x-scanner label="Scan" class="w-28" @tag-scanned="$wire.setTag({{ $i }}, $event.detail.tag)" />
                    </div>
                    @error("items.$i.tag") <p class="error">{{ $message }}</p> @enderror
                </div>

                <div class="grid grid-cols-2 gap-2">
                    @foreach (\App\Models\Item::TYPES as $value => $label)
                        <label class="flex cursor-pointer items-center justify-center rounded-xl border px-3 py-3 font-semibold has-checked:border-hide-600 has-checked:bg-hide-100 has-checked:text-hide-800 border-stone-300 text-stone-600">
                            <input type="radio" wire:model="items.{{ $i }}.item_type" value="{{ $value }}" class="sr-only">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>

                <div class="grid gap-3 sm:grid-cols-2">
                    <div>
                        <label class="label">Species</label>
                        <input wire:model="items.{{ $i }}.species" list="species-options" class="input" autocomplete="off">
                    </div>
                    <div>
                        <label class="label">Service</label>
                        <input wire:model="items.{{ $i }}.service" list="service-options" class="input" autocomplete="off">
                    </div>
                    <div>
                        <label class="label">Game tag / license #</label>
                        <input wire:model="items.{{ $i }}.game_tag" class="input" autocomplete="off">
                    </div>
                    <div>
                        <label class="label">Price</label>
                        <input wire:model="items.{{ $i }}.price" inputmode="decimal" class="input" placeholder="$0.00" autocomplete="off">
                        @error("items.$i.price") <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div class="sm:col-span-2">
                        <label class="label">Notes</label>
                        <textarea wire:model="items.{{ $i }}.notes" rows="2" class="input" placeholder="Condition, holes, special instructions…"></textarea>
                    </div>
                </div>

                <div>
                    <label class="label">Photos</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach ($photos[$i] ?? [] as $p => $photo)
                            <div class="relative" wire:key="photo-{{ $i }}-{{ $p }}">
                                <img src="{{ $photo->isPreviewable() ? $photo->temporaryUrl() : '' }}" class="size-20 rounded-lg object-cover bg-stone-100">
                                <button type="button" wire:click="removePhoto({{ $i }}, {{ $p }})" class="absolute -top-2 -right-2 flex size-6 items-center justify-center rounded-full bg-stone-800 text-xs text-white">✕</button>
                            </div>
                        @endforeach
                        <label class="flex size-20 cursor-pointer flex-col items-center justify-center rounded-lg border-2 border-dashed border-stone-300 text-xs text-stone-500">
                            <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 9a2 2 0 0 1 2-2h1.5l1.5-2h8l1.5 2H19a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V9Z"/><circle cx="12" cy="13" r="3.5"/></svg>
                            Add
                            <input type="file" accept="image/*" multiple wire:model="photos.{{ $i }}" class="sr-only">
                        </label>
                    </div>
                    <div wire:loading wire:target="photos.{{ $i }}" class="mt-1 text-sm text-stone-500">Uploading…</div>
                    @error("photos.$i.*") <p class="error">{{ $message }}</p> @enderror
                </div>
            </section>
        @endforeach

        <button type="button" wire:click="addItem" class="btn-secondary w-full">+ Add another item</button>

        @unless ($batch)
            <section class="card space-y-3">
                <h2 class="section-title">Batch</h2>
                <div class="grid grid-cols-2 gap-3">
                    <div class="col-span-2">
                        <label class="label">Batch name</label>
                        <div class="flex items-center gap-2">
                            <input wire:model.blur="batchName" class="input flex-1" maxlength="50" autocomplete="off">
                            <span class="shrink-0 font-mono text-stone-500">-#</span>
                        </div>
                        <p class="mt-1 text-xs text-stone-500">A unique number is added after saving, e.g. {{ $batchName ?: 'NOV26' }}-42.</p>
                        @error('batchName') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Received</label>
                        <input wire:model.live="receivedOn" type="date" class="input">
                    </div>
                    <div>
                        <label class="label">Est. done by</label>
                        <input wire:model="dueOn" type="date" class="input">
                    </div>
                    <div>
                        <label class="label">Deposit</label>
                        <input wire:model="deposit" inputmode="decimal" class="input" placeholder="$0.00" autocomplete="off">
                        @error('deposit') <p class="error">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label class="label">Paid by</label>
                        <select wire:model="depositMethod" class="input">
                            @foreach (\App\Models\Payment::METHODS as $value => $label)
                                <option value="{{ $value }}">{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-span-2">
                        <label class="label">Notes</label>
                        <textarea wire:model="notes" rows="2" class="input"></textarea>
                    </div>
                </div>
            </section>
        @endunless

        @if ($errors->any())
            <p class="rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">Please fix the highlighted fields above.</p>
        @endif

        <button class="btn-primary w-full text-lg" wire:loading.attr="disabled" wire:target="save">
            <span wire:loading.remove wire:target="save">Check in {{ count($items) }} {{ Str::plural('item', count($items)) }}</span>
            <span wire:loading wire:target="save">Saving…</span>
        </button>
    </form>

    <datalist id="species-options">@foreach ($speciesOptions as $o)<option value="{{ $o }}">@endforeach</datalist>
    <datalist id="service-options">@foreach ($serviceOptions as $o)<option value="{{ $o }}">@endforeach</datalist>
</div>
