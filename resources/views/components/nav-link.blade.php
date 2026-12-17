@props([
    'href' => '#',
    'active' => false,
    'disabled' => false,
    'mobile' => false,
])

@php
    $base = $mobile
        ? 'flex items-center justify-between w-full min-h-[44px] px-3 py-2 rounded-md text-sm font-semibold underline decoration-white/60 underline-offset-4 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white'
        : 'inline-flex items-center gap-1.5 min-h-[44px] px-2.5 py-2 text-sm font-semibold whitespace-nowrap underline underline-offset-4 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-white';

    if ($disabled) {
        $state = 'text-blue-200 border border-blue-700/70 rounded-md cursor-not-allowed no-underline';
    } elseif ($active) {
        $state = $mobile
            ? 'text-white bg-blue-800/70 border border-blue-300/70 decoration-white cursor-pointer'
            : 'text-white border-b-2 border-white decoration-white font-bold cursor-pointer';
    } else {
        $state = $mobile
            ? 'text-blue-100 hover:text-white hover:bg-blue-800/40 decoration-blue-200/70 cursor-pointer'
            : 'text-blue-100 hover:text-white decoration-blue-200/60 hover:decoration-white cursor-pointer';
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
