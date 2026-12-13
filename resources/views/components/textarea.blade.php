@props([
    'name',
    'label',
    'id' => null,
    'value' => null,
    'rows' => 3,
    'placeholder' => '',
    'hint' => null,
    'error' => null,
    'required' => false,
    'disabled' => false,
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

    $stateClasses = $disabled ? 'bg-slate-100 text-slate-700 cursor-not-allowed' : '';
@endphp

<div class="space-y-1.5">
    <label for="{{ $inputId }}" class="block text-sm font-semibold text-slate-900">
        {{ $label }}
        @if ($required)
            <span class="text-red-700" aria-hidden="true">*</span>
        @endif
    </label>

    <textarea
        id="{{ $inputId }}"
        name="{{ $name }}"
        rows="{{ $rows }}"
        placeholder="{{ $placeholder }}"
        @if ($required) required @endif
        @if ($disabled) disabled aria-disabled="true" @endif
        @if ($resolvedError) aria-invalid="true" @endif
        @if ($describedBy !== '') aria-describedby="{{ $describedBy }}" @endif
        {{ $attributes->merge([
            'class' => "block w-full min-h-[44px] rounded-lg border px-3.5 py-2.5 text-sm text-slate-900 placeholder:text-slate-600 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 {$borderClasses} {$stateClasses}"
        ]) }}
    >{{ $resolvedValue }}</textarea>

    @if ($hint)
        <p id="{{ $inputId }}-hint" class="text-xs text-slate-600">{{ $hint }}</p>
    @endif

    @if ($resolvedError)
        <p id="{{ $inputId }}-error" class="text-xs font-semibold text-red-800" role="alert">{{ $resolvedError }}</p>
    @endif
</div>
