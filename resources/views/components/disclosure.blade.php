@props([
    'id',
    'title',
    'subtitle' => null,
    'open' => false,
    'buttonLabel' => 'Rincian',
    'openButtonLabel' => null,
    'flat' => false,
])

@php
    $resolvedOpenLabel = $openButtonLabel ?? ($buttonLabel === 'Ubah' ? 'Batal' : 'Tutup');
    $initialToggleLabel = $open ? $resolvedOpenLabel : $buttonLabel;
@endphp

<div class="{{ $flat ? 'bg-white' : 'rounded-lg border border-slate-200 bg-white' }}" data-disclosure>
    <div class="px-4 py-3 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div class="min-w-0 w-full sm:flex-1 space-y-1">
            <div class="flex flex-wrap items-start gap-2">
                <span class="text-sm sm:text-base font-bold text-slate-900 break-words">{{ $title }}</span>
                @isset($badges)
                    <span class="inline-flex flex-wrap items-center gap-1.5">{{ $badges }}</span>
                @endisset
            </div>
            @if ($subtitle !== null)
                <div class="text-xs sm:text-sm text-slate-600 break-words">{{ $subtitle }}</div>
            @endif
        </div>

        <div class="flex flex-wrap items-center gap-2 w-full sm:w-auto sm:shrink-0">
            @isset($actions)
                {{ $actions }}
            @endisset
            <button
                type="button"
                data-disclosure-toggle
                data-label-closed="{{ $buttonLabel }}"
                data-label-open="{{ $resolvedOpenLabel }}"
                data-title-label="{{ $title }}"
                aria-expanded="{{ $open ? 'true' : 'false' }}"
                aria-controls="{{ $id }}"
                aria-label="{{ $initialToggleLabel }} untuk {{ $title }}"
                class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-3 rounded-lg border border-slate-300 bg-slate-50 text-xs font-semibold text-slate-800 hover:bg-slate-100 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            >
                {{ $initialToggleLabel }}
            </button>
        </div>
    </div>

    <div
        id="{{ $id }}"
        data-disclosure-panel
        class="{{ $open ? '' : 'hidden' }} border-t border-slate-200 bg-slate-50/70 px-4 py-3.5"
    >
        {{ $slot }}
    </div>
</div>
