@props([
    'id',
    'title',
    'buttonLabel' => 'Informasi halaman',
])

<span class="inline-flex items-center shrink-0">
    <button
        type="button"
        data-modal-open="{{ $id }}"
        aria-label="{{ $buttonLabel }}"
        title="{{ $buttonLabel }}"
        class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded-lg border border-slate-300 bg-white text-blue-900 hover:bg-blue-50 hover:border-blue-400 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
    >
        <svg class="w-5 h-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
            <circle cx="12" cy="12" r="9.5"></circle>
            <path stroke-linecap="round" d="M12 11v5"></path>
            <circle cx="12" cy="7.5" r="1" fill="currentColor" stroke="none"></circle>
        </svg>
    </button>

    <x-modal :id="$id" :title="$title">
        {{ $slot }}

        <div class="pt-2 flex justify-end border-t border-slate-200">
            <x-button type="button" variant="secondary" size="sm" data-modal-close="{{ $id }}">
                Tutup
            </x-button>
        </div>
    </x-modal>
</span>
