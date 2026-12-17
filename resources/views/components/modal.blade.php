@props([
    'id',
    'title',
    'subtitle' => null,
    'maxWidth' => 'max-w-lg',
])

<div
    id="{{ $id }}"
    role="dialog"
    aria-modal="true"
    aria-labelledby="{{ $id }}-title"
    data-modal-dialog
    class="hidden fixed inset-0 z-50 overflow-y-auto bg-slate-900/60 p-4 sm:p-6 flex items-center justify-center"
>
    <div
        data-modal-panel
        class="w-full {{ $maxWidth }} rounded-xl border border-slate-200 bg-white shadow-xl overflow-hidden"
    >
        <div class="px-5 py-4 border-b border-slate-200 flex items-start justify-between gap-3">
            <div class="min-w-0">
                <h2 id="{{ $id }}-title" class="text-base sm:text-lg font-bold text-slate-900">
                    {{ $title }}
                </h2>
                @if ($subtitle !== null)
                    <p class="text-xs sm:text-sm text-slate-600 mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            <button
                type="button"
                data-modal-close="{{ $id }}"
                aria-label="Tutup jendela {{ $title }}"
                class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded-lg border border-slate-300 bg-white text-slate-800 hover:bg-slate-100 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 shrink-0"
            >
                <span aria-hidden="true" class="text-base font-bold">&times;</span>
            </button>
        </div>

        <div class="p-5 space-y-4 max-h-[75vh] overflow-y-auto text-sm text-slate-700 leading-relaxed">
            {{ $slot }}
        </div>
    </div>
</div>
