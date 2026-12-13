@props([
    'caption' => null,
])

<div
    tabindex="0"
    role="region"
    aria-label="{{ $caption ?? 'Tabel data' }}"
    {{ $attributes->merge(['class' => 'overflow-x-auto rounded-lg border border-slate-200 bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600']) }}
>
    <table class="w-full border-collapse text-left text-sm tabular-nums">
        @if ($caption !== null)
            <caption class="sr-only">{{ $caption }}</caption>
        @endif
        {{ $slot }}
    </table>
</div>
