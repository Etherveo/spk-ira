@props([
    'variant' => 'success',
    'title' => null,
])

@php
    $classes = match ($variant) {
        'warning' => 'bg-amber-50 border-amber-400 text-amber-950',
        'danger' => 'bg-red-50 border-red-300 text-red-900',
        default => 'bg-emerald-50 border-emerald-300 text-emerald-950',
    };
@endphp

<div
    role="status"
    data-toast-item
    {{ $attributes->merge(['class' => "rounded-xl border px-4 py-2.5 text-sm flex items-center justify-between gap-3 {$classes}"]) }}
>
    <div class="min-w-0 flex items-center gap-2">
        @if ($title !== null)
            <span class="font-bold shrink-0">{{ $title }}:</span>
        @endif
        <span class="font-medium">{{ $slot }}</span>
    </div>

    <button
        type="button"
        data-toast-close
        aria-label="Tutup pemberitahuan"
        class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded-lg border border-current/25 bg-white/70 hover:bg-white text-xs font-bold shrink-0 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
    >
        Tutup
    </button>
</div>
