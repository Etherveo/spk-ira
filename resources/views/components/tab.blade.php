@props([
    'href' => '#',
    'active' => false,
    'badge' => null,
])

@php
    $classes = $active
        ? 'inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-lg border-2 border-blue-900 bg-blue-900 text-white text-sm font-semibold shadow-xs focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 cursor-pointer'
        : 'inline-flex items-center gap-2 min-h-[44px] px-4 py-2 rounded-lg border border-slate-300 bg-white text-slate-800 text-sm font-semibold hover:bg-slate-100 hover:border-slate-400 active:bg-slate-200 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 cursor-pointer';
@endphp

<a
    href="{{ $href }}"
    @if ($active) aria-current="page" @endif
    {{ $attributes->merge(['class' => $classes]) }}
>
    <span>{{ $slot }}</span>
    @if ($badge !== null)
        <span class="rounded-full px-2 py-0.5 text-xs font-bold {{ $active ? 'bg-white text-blue-900' : 'bg-slate-200 text-slate-800' }}">
            {{ $badge }}
        </span>
    @endif
</a>
