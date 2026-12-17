@props([
    'name',
    'label' => null,
    'options' => [],
    'selected' => null,
    'legend' => null,
    'inputAttributes' => '',
])

@php
    $currentVal = old($name, $selected);
@endphp

<fieldset class="space-y-2">
    @if ($legend !== null || $label !== null)
        <legend class="text-sm font-semibold text-slate-900">
            {{ $legend ?? $label }}
        </legend>
    @endif

    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2.5">
        @foreach ($options as $val => $opt)
            @php
                $optId = $name . '-' . preg_replace('/[^a-zA-Z0-9_-]/', '-', (string) $val);
                $optTitle = is_array($opt) ? ($opt['title'] ?? $val) : $opt;
                $optDesc = is_array($opt) ? ($opt['desc'] ?? null) : null;
                $checked = (string) $currentVal === (string) $val;
            @endphp
            <label
                for="{{ $optId }}"
                class="flex items-start gap-2.5 rounded-lg border px-3 py-2.5 min-h-[44px] cursor-pointer transition bg-white border-slate-300 hover:border-blue-400 has-[:checked]:border-blue-900 has-[:checked]:bg-blue-50"
            >
                <input
                    id="{{ $optId }}"
                    type="radio"
                    name="{{ $name }}"
                    value="{{ $val }}"
                    @checked($checked)
                    {{ $attributes }}
                    class="mt-0.5 h-4 w-4 text-blue-900 border-slate-400 focus:ring-blue-600 shrink-0"
                >
                <span class="min-w-0 leading-snug">
                    <span class="block text-sm font-semibold text-slate-900">{{ $optTitle }}</span>
                    @if ($optDesc)
                        <span class="block text-xs text-slate-600 mt-0.5">{{ $optDesc }}</span>
                    @endif
                </span>
            </label>
        @endforeach
    </div>

    @error($name)
        <p class="text-xs font-medium text-red-700" role="alert">{{ $message }}</p>
    @enderror
</fieldset>
