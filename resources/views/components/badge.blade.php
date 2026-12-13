@props([
    'variant' => 'neutral',
])

@php
    $variantClasses = match ($variant) {
        'primary' => 'bg-blue-900 text-white border-blue-950',
        'success' => 'bg-green-100 text-green-900 border-green-300',
        'warning' => 'bg-yellow-100 text-yellow-900 border-yellow-400',
        'danger' => 'bg-red-100 text-red-900 border-red-300',
        'benefit' => 'bg-blue-100 text-blue-900 border-blue-300',
        'info' => 'bg-blue-100 text-blue-900 border-blue-300',
        'cost' => 'bg-pink-100 text-pink-900 border-pink-300',
        'simulasi' => 'bg-amber-100 text-amber-950 border-amber-400',
        default => 'bg-slate-100 text-slate-800 border-slate-300',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-md border px-2.5 py-0.5 text-xs font-bold whitespace-nowrap {$variantClasses}"]) }}>
    {{ $slot }}
</span>
