<!DOCTYPE html>
<html lang="en">
<head>
    <x-head />
    <title>{{ $title ?? 'Hide Tracker' }}</title>
</head>
<body class="min-h-dvh bg-hide-50 font-sans text-stone-900 antialiased">
    <header class="safe-top sticky top-0 z-30 bg-hide-800 text-white shadow">
        <div class="mx-auto flex h-14 max-w-3xl items-center gap-3 px-4">
            <a href="{{ route('scan') }}" wire:navigate class="text-lg font-bold tracking-tight">Hide Tracker</a>
            <form action="{{ route('tags.lookup', 'x') }}" class="ml-auto hidden sm:block"
                  x-data @submit.prevent="const t = $refs.q.value.trim(); if (t) Livewire.navigate('{{ url('/tags') }}/' + encodeURIComponent(t))">
                <input x-ref="q" type="search" inputmode="numeric" placeholder="Tag #"
                       class="w-32 rounded-lg bg-hide-700 px-3 py-1.5 text-sm placeholder-hide-300 focus:outline-none">
            </form>
            <a href="{{ route('settings') }}" wire:navigate class="ml-auto rounded-lg p-2 hover:bg-hide-700 sm:ml-0" aria-label="Settings">
                <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M10.3 4.3c.4-1.7 2.9-1.7 3.4 0a1.7 1.7 0 0 0 2.6 1.1c1.5-.9 3.3.8 2.4 2.4a1.7 1.7 0 0 0 1 2.5c1.8.5 1.8 3 0 3.4a1.7 1.7 0 0 0-1 2.6c.9 1.5-.9 3.3-2.4 2.4a1.7 1.7 0 0 0-2.6 1c-.5 1.8-3 1.8-3.4 0a1.7 1.7 0 0 0-2.5-1c-1.6.9-3.3-.9-2.4-2.4a1.7 1.7 0 0 0-1.1-2.6c-1.7-.4-1.7-2.9 0-3.4a1.7 1.7 0 0 0 1.1-2.5c-.9-1.6.8-3.3 2.4-2.4 1 .6 2.3.1 2.5-1.1Z"/><circle cx="12" cy="12" r="3"/></svg>
            </a>
        </div>
    </header>

    <main class="mx-auto max-w-3xl px-4 pt-4 pb-28">
        @if (session('notice'))
            <div class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-900">{{ session('notice') }}</div>
        @endif
        {{ $slot }}
    </main>

    @php
        $tabs = [
            ['scan', 'Scan', 'M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 8v8M10 8v8M13 8v8M17 8v8'],
            ['board', 'Board', 'M4 5h4v14H4zM10 5h4v9h-4zM16 5h4v6h-4z'],
            ['intake', 'Intake', 'M12 5v14M5 12h14'],
            ['ready', 'Ready', 'M5 13l4 4L19 7'],
            ['customers.index', 'Hunters', 'M16 19v-1a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v1M9 10a3 3 0 1 0 0-6 3 3 0 0 0 0 6ZM22 19v-1a4 4 0 0 0-3-3.9M16 4.1a3 3 0 0 1 0 5.8'],
        ];
    @endphp
    <nav class="safe-bottom fixed inset-x-0 bottom-0 z-30 border-t border-stone-200 bg-white/95 backdrop-blur">
        <div class="mx-auto grid max-w-3xl grid-cols-5">
            @foreach ($tabs as [$route, $label, $path])
                @php $active = request()->routeIs($route) || request()->routeIs(str_replace('.index', '', $route).'.*'); @endphp
                <a href="{{ route($route) }}" wire:navigate
                   class="flex flex-col items-center gap-0.5 py-2 text-xs font-medium {{ $active ? 'text-hide-700' : 'text-stone-500' }}">
                    @if ($route === 'intake')
                        <span class="-mt-5 flex size-12 items-center justify-center rounded-full bg-hide-700 text-white shadow-lg ring-4 ring-white">
                            <svg class="size-7" fill="none" stroke="currentColor" stroke-width="2.2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                        </span>
                    @else
                        <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $path }}"/></svg>
                    @endif
                    {{ $label }}
                </a>
            @endforeach
        </div>
    </nav>
</body>
</html>
