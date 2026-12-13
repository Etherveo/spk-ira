@props([
    'name',
    'label',
    'id' => null,
    'checked' => false,
    'value' => '1',
    'hint' => null,
    'disabled' => false,
])

@php
    $inputId = $id ?? $name;
    $isChecked = (bool) old($name, $checked);
@endphp

<div class="space-y-1">
    <label
        for="{{ $inputId }}"
        class="inline-flex items-center gap-3 min-h-[44px] px-3 py-2 rounded-lg border border-slate-300 bg-white hover:bg-slate-50 cursor-pointer select-none"
    >
        <input
            type="checkbox"
            id="{{ $inputId }}"
            name="{{ $name }}"
            value="{{ $value }}"
            @checked($isChecked)
            @if ($disabled) disabled aria-disabled="true" @endif
            class="h-5 w-5 rounded border-slate-400 text-blue-900 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
        >
        <span class="text-sm font-medium text-slate-900">{{ $label }}</span>
    </label>

    @if ($hint)
        <p class="text-xs text-slate-600">{{ $hint }}</p>
    @endif
</div>
