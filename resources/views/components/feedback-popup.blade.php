@props([
    'status' => null,
    'warning' => null,
    'errorMessages' => [],
])

@php
    $errorsList = array_values(array_unique(array_filter(is_array($errorMessages) ? $errorMessages : [])));
    $initialVariant = null;
    $initialTitle = '';
    $initialMessage = '';

    if (! empty($errorsList)) {
        $initialVariant = 'error';
        $initialTitle = 'Perlu Perbaikan';
        $initialMessage = $errorsList[0];
    } elseif ($warning !== null && trim((string) $warning) !== '') {
        $initialVariant = 'warning';
        $initialTitle = 'Perhatian';
        $initialMessage = trim((string) $warning);
    } elseif ($status !== null && trim((string) $status) !== '') {
        $initialVariant = 'success';
        $initialTitle = 'Berhasil';
        $initialMessage = trim((string) $status);
    }

    $boxClasses = match ($initialVariant) {
        'error' => 'border-red-300 bg-white',
        'warning' => 'border-amber-400 bg-white',
        'success' => 'border-emerald-300 bg-white',
        default => 'border-blue-300 bg-white',
    };

    $badgeClasses = match ($initialVariant) {
        'error' => 'bg-red-100 text-red-900 border-red-300',
        'warning' => 'bg-amber-100 text-amber-950 border-amber-400',
        'success' => 'bg-emerald-100 text-emerald-950 border-emerald-300',
        default => 'bg-blue-100 text-blue-950 border-blue-300',
    };
@endphp

{{-- Overlay loading redup seluruh layar untuk perpindahan halaman --}}
<div
    id="spk-page-loader"
    aria-hidden="true"
    class="hidden fixed inset-0 z-50 bg-slate-900/35 backdrop-blur-[1px] flex items-center justify-center p-4"
>
    <div class="rounded-xl border border-slate-200 bg-white px-5 py-4 shadow-lg flex items-center gap-3">
        <svg class="h-5 w-5 text-blue-900 animate-spin shrink-0" viewBox="0 0 24 24" fill="none" aria-hidden="true">
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>
        <span class="text-sm font-semibold text-slate-900">Membuka halaman...</span>
    </div>
</div>

{{-- Popup status aksi konsisten: processing -> success (auto-tutup 1,1 detik) / warning / error --}}
@php
    $isSuccessInitial = $initialVariant === 'success';
    $popupRole = $initialVariant === 'error' ? 'alertdialog' : ($isSuccessInitial ? 'status' : 'dialog');
@endphp
<div
    id="spk-action-popup"
    role="{{ $popupRole }}"
    aria-modal="{{ $isSuccessInitial ? 'false' : 'true' }}"
    @if ($isSuccessInitial) aria-live="polite" @endif
    aria-labelledby="spk-action-popup-title"
    data-initial-variant="{{ $initialVariant ?? '' }}"
    data-current-variant="{{ $initialVariant ?? '' }}"
    class="{{ $initialVariant ? '' : 'hidden' }} fixed inset-0 z-50 bg-slate-900/45 flex items-center justify-center p-4"
>
    <div
        data-action-popup-panel
        class="w-full max-w-md rounded-xl border {{ $boxClasses }} shadow-xl p-5 space-y-3"
    >
        <div class="flex items-start justify-between gap-3">
            <div class="flex items-center gap-2.5 min-w-0">
                <svg
                    data-popup-spinner
                    class="{{ $initialVariant ? 'hidden' : 'hidden' }} h-5 w-5 text-blue-900 animate-spin shrink-0"
                    viewBox="0 0 24 24"
                    fill="none"
                    aria-hidden="true"
                >
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>

                <span
                    data-popup-badge
                    class="inline-flex items-center rounded-md border px-2.5 py-0.5 text-xs font-bold {{ $badgeClasses }}"
                >
                    {{ $initialTitle ?: 'Memproses' }}
                </span>

                <h2 id="spk-action-popup-title" class="text-base font-bold text-slate-900 break-words">
                    {{ $initialTitle ?: 'Memproses' }}
                </h2>
            </div>

            <button
                type="button"
                data-action-popup-close
                data-popup-close-top
                aria-label="Tutup pemberitahuan"
                class="{{ $isSuccessInitial ? 'hidden' : 'inline-flex' }} items-center justify-center min-w-[44px] min-h-[44px] rounded-lg border border-slate-300 bg-white text-slate-800 hover:bg-slate-100 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 shrink-0"
            >
                <span aria-hidden="true" class="text-base font-bold">&times;</span>
            </button>
        </div>

        <div data-popup-body class="text-sm text-slate-700 leading-relaxed space-y-1.5">
            <p data-popup-message>{{ $initialMessage }}</p>
            @if (count($errorsList) > 1)
                <ul data-popup-list class="list-disc pl-5 text-xs sm:text-sm text-red-900 space-y-0.5">
                    @foreach (array_slice($errorsList, 1, 4) as $extraErr)
                        <li>{{ $extraErr }}</li>
                    @endforeach
                </ul>
            @else
                <ul data-popup-list class="hidden list-disc pl-5 text-xs sm:text-sm text-red-900 space-y-0.5"></ul>
            @endif
        </div>

        <div
            data-popup-footer
            class="{{ $isSuccessInitial ? 'hidden' : 'flex' }} pt-2 border-t border-slate-200 justify-end"
        >
            <button
                type="button"
                data-action-popup-close
                class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-4 py-2 rounded-lg border border-slate-300 bg-slate-100 text-slate-900 hover:bg-slate-200 text-sm font-semibold cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            >
                Tutup
            </button>
        </div>
    </div>
</div>
