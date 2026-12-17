@props([
    'href',
    'external' => false,
    'inline' => false,
])

@php
    $classes = $inline
        ? 'inline text-blue-900 font-medium underline underline-offset-4 decoration-2 decoration-blue-900/75 hover:text-blue-700 hover:decoration-blue-700 active:text-blue-950 rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 cursor-pointer'
        : 'inline-flex items-center justify-center min-w-[44px] min-h-[44px] px-1.5 text-blue-900 font-medium underline underline-offset-4 decoration-2 decoration-blue-900/75 hover:text-blue-700 hover:decoration-blue-700 active:text-blue-950 rounded focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 cursor-pointer';
@endphp

<a
    href="{{ $href }}"
    @if ($external) target="_blank" rel="noopener noreferrer" @endif
    {{ $attributes->merge(['class' => $classes]) }}
>
    {{ $slot }}
</a>
