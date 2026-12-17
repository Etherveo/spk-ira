@props([
    'id',
    'title',
    'subtitle' => null,
    'open' => false,
    'buttonLabel' => 'Ubah',
])

<div class="rounded-lg border border-slate-200 bg-white" data-disclosure>
    <div class="px-3.5 py-2.5 flex items-center justify-between gap-3">
        <div class="min-w-0">
            <div class="text-sm font-semibold text-slate-900 truncate">{{ $title }}</div>
            @if ($subtitle !== null)
                <div class="text-xs text-slate-600 mt-0.5">{{ $subtitle }}</div>
            @endif
        </div>
        <div class="flex items-center gap-2 shrink-0">
            @isset($actions)
                {{ $actions }}
            @endisset
            <button
                type="button"
                data-disclosure-toggle
                aria-expanded="{{ $open ? 'true' : 'false' }}"
                aria-controls="{{ $id }}"
                class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-3 rounded-lg border border-slate-300 bg-slate-50 text-xs font-semibold text-slate-800 hover:bg-slate-100 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            >
                {{ $buttonLabel }}
            </button>
        </div>
    </div>

    <div
        id="{{ $id }}"
        data-disclosure-panel
        class="{{ $open ? '' : 'hidden' }} border-t border-slate-200 bg-slate-50/60 px-3.5 py-3"
    >
        {{ $slot }}
    </div>
</div>
