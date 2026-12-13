@props([
    'href' => '#',
    'active' => false,
    'disabled' => false,
    'mobile' => false,
])

@php
    $base = $mobile
        ? 'flex items-center justify-between w-full min-h-[44px] px-3.5 py-2.5 rounded-lg border text-sm font-semibold transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white'
        : 'inline-flex items-center gap-2 min-h-[44px] px-3.5 py-2 rounded-lg border text-sm font-semibold whitespace-nowrap transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white';

    if ($disabled) {
        $state = 'bg-blue-950/40 text-blue-200/75 border-blue-800/60 cursor-not-allowed opacity-70';
    } elseif ($active) {
        $state = 'bg-white text-blue-950 border-white shadow-xs underline decoration-blue-900/60 underline-offset-4 cursor-pointer';
    } else {
        $state = 'bg-blue-800/70 text-white border-blue-300/50 hover:bg-blue-700 hover:border-white active:bg-blue-950 cursor-pointer';
    }
@endphp

@if ($disabled)
    <span
        aria-disabled="true"
        {{ $attributes->merge(['class' => "{$base} {$state}"]) }}
    >
        {{ $slot }}
    </span>
@else
    <a
        href="{{ $href }}"
        @if ($active) aria-current="page" @endif
        {{ $attributes->merge(['class' => "{$base} {$state}"]) }}
    >
        {{ $slot }}
    </a>
@endif
