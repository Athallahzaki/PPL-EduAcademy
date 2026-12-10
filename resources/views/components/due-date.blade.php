@props(['dueAt'])

@php
    $carbon = $dueAt instanceof \Carbon\Carbon ? $dueAt : \Carbon\Carbon::parse($dueAt);
    $isPast = $carbon->isPast();
@endphp

<div class="inline-flex items-center gap-1.5 text-xs text-gray-600">
    <svg class="w-3.5 h-3.5 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
    </svg>
    <span>{{ $carbon->format('d M Y, H:i') }} WIB</span>
    <span class="text-[11px] {{ $isPast ? 'text-red-600 font-semibold' : 'text-gray-400' }}">
        ({{ $carbon->diffForHumans() }})
    </span>
</div>
