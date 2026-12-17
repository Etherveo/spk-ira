@props([
    'id',
    'title',
    'buttonLabel' => 'Informasi',
])

<span class="inline-flex items-center">
    <button
        type="button"
        data-modal-open="{{ $id }}"
        aria-label="{{ $buttonLabel }}"
        title="{{ $buttonLabel }}"
        class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded-lg border border-slate-300 bg-white text-blue-900 hover:bg-blue-50 hover:border-blue-400 text-xs font-bold cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
    >
        <span aria-hidden="true">(i)</span>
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
