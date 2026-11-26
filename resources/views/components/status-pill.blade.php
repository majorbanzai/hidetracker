@props(['item'])
@php
    $classes = match ($item->status->stage) {
        'ready' => 'bg-green-100 text-green-800',
        'done' => 'bg-stone-200 text-stone-600',
        default => 'bg-hide-100 text-hide-800',
    };
@endphp
<span class="inline-flex flex-wrap gap-1">
    <span class="pill {{ $classes }}">{{ $item->status->name }}</span>
    @if ($item->isSentOut())
        <span class="pill bg-sky-100 text-sky-800">Out: {{ $item->sent_out_to }}</span>
    @endif
    @if ($item->isOverdue())
        <span class="pill bg-red-100 text-red-700">Overdue</span>
    @endif
</span>
