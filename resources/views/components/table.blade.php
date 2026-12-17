@props([
    'caption' => null,
    'scrollHint' => false,
    'stickyFirstCol' => false,
])

<div class="w-full max-w-full min-w-0 space-y-1.5">
    @if ($scrollHint)
        <p class="sm:hidden text-xs text-slate-600 font-medium">
            Geser tabel ke kiri/kanan untuk melihat seluruh kolom.
        </p>
    @endif
    <div
        tabindex="0"
        role="region"
        aria-label="{{ $caption ?? 'Tabel data' }}"
        {{ $attributes->merge(['class' => 'overflow-x-auto rounded-lg border border-slate-200 bg-white focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 ' . ($stickyFirstCol ? 'ds-sticky-first-col' : '')]) }}
    >
        <table class="w-full border-collapse text-left text-sm tabular-nums">
            @if ($caption !== null)
                <caption class="sr-only">{{ $caption }}</caption>
            @endif
            {{ $slot }}
        </table>
    </div>
</div>
