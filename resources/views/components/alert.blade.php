@props([
    'variant' => 'info',
    'title' => null,
])

@php
    $variantClasses = match ($variant) {
        'success' => 'bg-green-50 border-green-300 text-green-950',
        'warning' => 'bg-yellow-50 border-yellow-400 text-yellow-950',
        'danger' => 'bg-red-50 border-red-300 text-red-950',
        default => 'bg-blue-50 border-blue-300 text-blue-950',
    };
    $roleAttr = $variant === 'danger' ? 'alert' : 'status';
@endphp

<div role="{{ $roleAttr }}" {{ $attributes->merge(['class' => "rounded-xl border px-4 py-3.5 text-sm {$variantClasses}"]) }}>
    @if ($title !== null)
        <p class="font-bold mb-1">{{ $title }}</p>
    @endif
    <div>{{ $slot }}</div>
</div>
