@props(['customer', 'message' => null])
@if ($customer->phone)
    <div {{ $attributes->merge(['class' => 'flex gap-2']) }}>
        <a href="tel:{{ $customer->phone }}" class="btn-secondary flex-1 py-2">
            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 5a2 2 0 0 1 2-2h2.3a1 1 0 0 1 1 .7l1.1 3.4a1 1 0 0 1-.3 1.1L7.6 9.6a12 12 0 0 0 6.8 6.8l1.4-1.5a1 1 0 0 1 1.1-.3l3.4 1.1a1 1 0 0 1 .7 1V19a2 2 0 0 1-2 2A16 16 0 0 1 3 5Z"/></svg>
            Call
        </a>
        <a href="sms:{{ $customer->phone }}{{ $message ? '?&body='.rawurlencode($message) : '' }}" class="btn-secondary flex-1 py-2">
            <svg class="size-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M8 10h8M8 14h5M21 12a9 9 0 0 1-13.5 7.8L3 21l1.2-4.5A9 9 0 1 1 21 12Z"/></svg>
            Text
        </a>
    </div>
@endif
