@props([
    'name',
    'label',
    'id' => null,
    'type' => 'text',
    'value' => null,
    'placeholder' => '',
    'hint' => null,
    'error' => null,
    'required' => false,
    'readonly' => false,
    'disabled' => false,
    'autofocus' => false,
    'labelSrOnly' => false,
    'passwordToggle' => false,
])

@php
    $inputId = $id ?? trim((string) preg_replace('/[^a-zA-Z0-9_-]+/', '-', $name), '-');
    $errorKey = trim((string) preg_replace('/\[([^\]]*)\]/', '.$1', $name), '.');
    $resolvedError = $error ?? $errors->first($errorKey);
    $resolvedValue = old($errorKey, $value);
    $describedBy = collect([
        $hint ? "{$inputId}-hint" : null,
        $resolvedError ? "{$inputId}-error" : null,
    ])->filter()->implode(' ');

    $borderClasses = $resolvedError
        ? 'border-red-600 bg-red-50/40 focus:border-red-700'
        : 'border-slate-400 bg-white focus:border-blue-800';

    $stateClasses = $disabled
        ? 'bg-slate-100 text-slate-700 cursor-not-allowed'
        : ($readonly ? 'bg-slate-50 text-slate-700' : '');
@endphp

<div class="relative space-y-1.5">
    <label for="{{ $inputId }}" class="{{ $labelSrOnly ? 'sr-only' : 'block text-sm font-semibold text-slate-900' }}">
        {{ $label }}
        @if ($required)
            <span class="text-red-700" aria-hidden="true">*</span>
        @endif
    </label>

    @if ($type === 'password' && $passwordToggle)
        <div class="flex items-stretch gap-2" data-password-wrapper>
            <input
                type="{{ $type }}"
                id="{{ $inputId }}"
                name="{{ $name }}"
                value=""
                placeholder="{{ $placeholder }}"
                @if ($required) required @endif
                @if ($readonly) readonly @endif
                @if ($disabled) disabled aria-disabled="true" @endif
                @if ($autofocus) autofocus @endif
                @if ($resolvedError) aria-invalid="true" @endif
                @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
                {{ $attributes->merge([
                    'class' => "block w-full min-w-0 flex-1 min-h-[44px] rounded-lg border px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-600 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 {$borderClasses} {$stateClasses}"
                ]) }}
            >
            <button
                type="button"
                data-password-toggle
                aria-controls="{{ $inputId }}"
                aria-pressed="false"
                aria-label="Tampilkan kata sandi"
                title="Tampilkan kata sandi"
                class="inline-flex items-center justify-center min-h-[44px] min-w-[44px] px-3 rounded-lg border border-slate-400 bg-slate-100 text-slate-900 hover:bg-slate-200 hover:border-slate-500 active:bg-slate-300 transition cursor-pointer shrink-0 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            >
                <span class="sr-only" data-password-toggle-label>Tampilkan kata sandi</span>
                <svg data-eye-open class="h-5 w-5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 12s3.75-7.5 9.75-7.5 9.75 7.5 9.75 7.5-3.75 7.5-9.75 7.5S2.25 12 2.25 12z" />
                    <circle cx="12" cy="12" r="3" />
                </svg>
                <svg data-eye-closed class="h-5 w-5 hidden" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.58 10.58A3 3 0 0014.42 14.42M9.88 5.09A9.77 9.77 0 0112 4.5c6 0 9.75 7.5 9.75 7.5a17.24 17.24 0 01-3.16 4.19M6.61 6.61A17.34 17.34 0 002.25 12s3.75 7.5 9.75 7.5a9.74 9.74 0 004.39-1.04" />
                </svg>
            </button>
        </div>
    @else
        <input
            type="{{ $type }}"
            id="{{ $inputId }}"
            name="{{ $name }}"
            value="{{ $type === 'password' ? '' : $resolvedValue }}"
            placeholder="{{ $placeholder }}"
            @if ($required) required @endif
            @if ($readonly) readonly @endif
            @if ($disabled) disabled aria-disabled="true" @endif
            @if ($autofocus) autofocus @endif
            @if ($resolvedError) aria-invalid="true" @endif
            @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
            {{ $attributes->merge([
                'class' => "block w-full min-h-[44px] rounded-lg border px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-600 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 {$borderClasses} {$stateClasses}"
            ]) }}
        >
    @endif

    @if ($hint)
        <p id="{{ $inputId }}-hint" class="text-xs text-slate-600">
            {{ $hint }}
        </p>
    @endif

    @if ($resolvedError)
        <p id="{{ $inputId }}-error" class="text-xs font-semibold text-red-800" role="alert">
            {{ $resolvedError }}
        </p>
    @endif
</div>
