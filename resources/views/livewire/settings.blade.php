<div class="space-y-6">
    <h1 class="text-2xl font-bold">Settings</h1>

    <section class="card space-y-4">
        <div>
            <h2 class="section-title">Statuses</h2>
            <p class="text-sm text-stone-600">The steps each item moves through. “Ready” statuses show on the pickup list; “Picked up” statuses finish an item.</p>
        </div>

        <div class="grid grid-cols-2 gap-2">
            @foreach (\App\Models\Item::TYPES as $v => $l)
                <button type="button" wire:click="$set('type', '{{ $v }}')" class="rounded-xl py-2 font-semibold {{ $type === $v ? 'bg-hide-700 text-white' : 'bg-stone-100 text-stone-700' }}">{{ $l }}s</button>
            @endforeach
        </div>

        <ol class="space-y-2">
            @foreach ($statuses as $status)
                <li class="rounded-xl border border-stone-200 p-2" wire:key="s-{{ $status->id }}">
                    <div class="flex items-center gap-2">
                        <div class="flex flex-col">
                            <button type="button" wire:click="move({{ $status->id }}, -1)" @disabled($loop->first) class="px-2 text-stone-500 disabled:opacity-30" aria-label="Move up">▲</button>
                            <button type="button" wire:click="move({{ $status->id }}, 1)" @disabled($loop->last) class="px-2 text-stone-500 disabled:opacity-30" aria-label="Move down">▼</button>
                        </div>
                        <input wire:model="names.{{ $status->id }}" wire:change="rename({{ $status->id }})" class="input min-w-0 flex-1 py-2">
                        <button type="button" wire:click="remove({{ $status->id }})" wire:confirm="Delete status “{{ $status->name }}”?" class="px-2 text-red-600" aria-label="Delete">✕</button>
                    </div>
                    <div class="mt-2 flex items-center justify-between gap-2 pl-9 text-sm">
                        <select wire:change="setStage({{ $status->id }}, $event.target.value)" class="rounded-lg border border-stone-300 px-2 py-1">
                            @foreach (\App\Models\Status::STAGES as $v => $l)
                                <option value="{{ $v }}" @selected($status->stage === $v)>{{ $l }}</option>
                            @endforeach
                        </select>
                        <span class="text-stone-500">{{ $status->items_count }} {{ Str::plural('item', $status->items_count) }}</span>
                    </div>
                    @error("names.{$status->id}") <p class="error pl-9">{{ $message }}</p> @enderror
                </li>
            @endforeach
        </ol>

        <form wire:submit="add" class="flex gap-2">
            <input wire:model="newName" class="input flex-1" placeholder="New status name">
            <button class="btn-secondary">Add</button>
        </form>
        @error('newName') <p class="error">{{ $message }}</p> @enderror
    </section>

    <section class="card space-y-3">
        <h2 class="section-title mb-0">Change password</h2>
        <form wire:submit="changePassword" class="space-y-3">
            <div>
                <input wire:model="currentPassword" type="password" class="input" placeholder="Current password" autocomplete="current-password">
                @error('currentPassword') <p class="error">{{ $message }}</p> @enderror
            </div>
            <div>
                <input wire:model="newPassword" type="password" class="input" placeholder="New password (10+ characters)" autocomplete="new-password">
                @error('newPassword') <p class="error">{{ $message }}</p> @enderror
            </div>
            <button class="btn-secondary w-full">Update password</button>
            @if (session('password-saved')) <p class="text-sm text-green-700">Password updated.</p> @endif
        </form>
    </section>

    <form method="POST" action="{{ route('logout') }}">
        @csrf
        <button class="btn-danger w-full">Sign out</button>
    </form>

    <p class="pb-2 text-center text-xs text-stone-500">
        @if ($version)
            Version <span class="font-mono">{{ $version['commit'] }}</span>@if ($version['deployed_at']) · deployed {{ $version['deployed_at']->format('M j, Y g:ia') }}@endif
        @else
            Development build
        @endif
    </p>
</div>
