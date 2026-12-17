@props([
    'variant' => 'neutral',
])

@php
    $variantClasses = match ($variant) {
        'primary' => 'bg-blue-900 text-white border-blue-950',
        'success' => 'bg-emerald-50 text-emerald-950 border-emerald-300',
        'warning' => 'bg-amber-100 text-amber-950 border-amber-400',
        'danger' => 'bg-red-50 text-red-900 border-red-300',
        'benefit' => 'bg-blue-50 text-blue-950 border-blue-300',
        'info' => 'bg-blue-50 text-blue-950 border-blue-300',
        'cost' => 'bg-rose-50 text-rose-950 border-rose-300',
        'simulasi' => 'bg-slate-100 text-slate-800 border-slate-300',
        default => 'bg-slate-100 text-slate-800 border-slate-300',
    };
@endphp

<span {{ $attributes->merge(['class' => "inline-flex items-center gap-1 rounded-md border px-2 py-0.5 text-xs font-semibold whitespace-nowrap {$variantClasses}"]) }}>
    {{ $slot }}
</span>
