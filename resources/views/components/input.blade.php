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
        ? 'bg-slate-100 text-slate-500 cursor-not-allowed opacity-75'
        : ($readonly ? 'bg-slate-50 text-slate-700' : '');
@endphp

<div class="relative space-y-1.5">
    <label for="{{ $inputId }}" class="{{ $labelSrOnly ? 'sr-only' : 'block text-sm font-semibold text-slate-900' }}">
        {{ $label }}
        @if ($required)
            <span class="text-red-700" aria-hidden="true">*</span>
        @endif
    </label>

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
            'class' => "block w-full min-h-[44px] rounded-lg border px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-500 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 {$borderClasses} {$stateClasses}"
        ]) }}
    >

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
