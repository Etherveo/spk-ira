@props([
    'id',
    'label' => 'Menu aksi lainnya',
])

<div class="relative inline-block text-left" data-action-menu>
    <button
        type="button"
        id="{{ $id }}-trigger"
        data-action-menu-toggle
        aria-haspopup="menu"
        aria-expanded="false"
        aria-controls="{{ $id }}-menu"
        aria-label="{{ $label }}"
        title="{{ $label }}"
        class="inline-flex items-center justify-center min-w-[44px] min-h-[44px] rounded-lg border border-slate-300 bg-white text-slate-800 hover:bg-slate-100 hover:border-slate-400 font-bold text-base cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
    >
        <span aria-hidden="true">&#8943;</span>
    </button>

    <div
        id="{{ $id }}-menu"
        role="menu"
        aria-labelledby="{{ $id }}-trigger"
        data-action-menu-panel
        class="hidden fixed z-50 w-52 max-w-[calc(100vw-1rem)] rounded-xl border border-slate-200 bg-white shadow-xl p-1.5 space-y-1"
    >
        {{ $slot }}
    </div>
</div>
