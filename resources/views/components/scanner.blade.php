{{-- Camera scanner. Dispatches a `tag-scanned` browser event with detail { tag, format }. --}}
@props(['label' => 'Scan tag'])
<div x-data="scanner" {{ $attributes }}>
    <button type="button" @click="start()" class="btn-primary w-full">
        <svg class="size-6" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 7V5a2 2 0 0 1 2-2h2M17 3h2a2 2 0 0 1 2 2v2M21 17v2a2 2 0 0 1-2 2h-2M7 21H5a2 2 0 0 1-2-2v-2M7 8v8M10 8v8M13 8v8M17 8v8"/></svg>
        {{ $label }}
    </button>

    <template x-teleport="body">
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex flex-col bg-black" @keydown.escape.window="stop()">
            <div class="safe-top relative flex-1 overflow-hidden">
                <video x-ref="video" autoplay playsinline muted class="absolute inset-0 size-full object-cover"></video>
                <canvas x-ref="preview" class="absolute inset-0 size-full object-cover"></canvas>
                {{-- Aiming guide: tall box since the seal barcodes run vertically --}}
                <div class="pointer-events-none absolute inset-0 flex items-center justify-center">
                    <div class="h-2/3 max-h-96 w-2/3 max-w-72 rounded-2xl border-4 border-white/80 shadow-lg"></div>
                </div>
                <p class="absolute inset-x-0 top-6 text-center text-sm font-medium text-white drop-shadow">Fill the box with the barcode</p>
                <template x-if="error">
                    <div class="absolute inset-x-4 top-20 rounded-xl bg-white p-4 text-sm text-red-700" x-text="error"></div>
                </template>
            </div>
            <div class="safe-bottom flex gap-3 bg-black p-4">
                <button type="button" x-show="torchAvailable" @click="toggleTorch()" class="btn flex-1 bg-white/15 text-white" x-text="torch ? 'Light off' : 'Light on'"></button>
                <button type="button" @click="stop()" class="btn flex-1 bg-white text-stone-900">Cancel</button>
            </div>
        </div>
    </template>
</div>
