@props([
    'variant' => 'primary',
    'size' => 'md',
    'type' => 'button',
    'href' => null,
    'disabled' => false,
    'loading' => false,
    'loadingText' => 'Memproses...',
    'fullWidth' => false,
])

@php
    $isDisabled = $disabled || $loading;

    $baseClasses = 'inline-flex items-center justify-center gap-2 rounded-lg border font-semibold transition duration-150 select-none min-h-[44px] min-w-[44px] focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600';

    $sizeClasses = match ($size) {
        'sm' => 'px-3.5 py-2 text-sm',
        'icon' => 'p-2.5 text-sm w-[44px] h-[44px]',
        'chip' => 'px-3.5 py-2 text-xs rounded-full',
        default => 'px-4 py-2.5 text-sm',
    };

    $variantClasses = match ($variant) {
        'secondary' => 'bg-slate-100 text-slate-900 border-slate-400 hover:bg-slate-200 hover:border-slate-500 active:bg-slate-300 active:scale-[0.99]',
        'danger' => 'bg-red-700 text-white border-red-800 hover:bg-red-800 active:bg-red-900 active:scale-[0.99]',
        'subtle-danger' => 'bg-white text-red-800 border-red-300 hover:bg-red-50 hover:border-red-400 active:bg-red-100 active:scale-[0.99]',
        'ghost' => 'bg-white text-slate-900 border-slate-300 hover:bg-slate-100 hover:border-slate-400 active:bg-slate-200 active:scale-[0.99]',
        'menu-item' => 'bg-white text-slate-900 border-slate-200 hover:bg-slate-100 hover:border-slate-300 justify-start text-left',
        'menu-danger' => 'bg-white text-red-800 border-red-200 hover:bg-red-50 hover:border-red-300 justify-start text-left',
        'chip' => 'bg-blue-50 text-blue-950 border-blue-300 hover:bg-blue-100 hover:border-blue-400 active:bg-blue-200',
        'nav-ghost' => 'bg-blue-800 text-white border-blue-300/60 hover:bg-blue-700 hover:border-white active:bg-blue-950 active:scale-[0.99]',
        default => 'bg-blue-900 text-white border-blue-950 hover:bg-blue-700 active:bg-blue-800 active:scale-[0.99]',
    };

    $stateClasses = $isDisabled
        ? 'opacity-60 cursor-not-allowed pointer-events-none'
        : 'cursor-pointer';

    $widthClasses = $fullWidth ? 'w-full' : '';

    $classes = trim("{$baseClasses} {$sizeClasses} {$variantClasses} {$stateClasses} {$widthClasses}");
    $isMenuItem = in_array($variant, ['menu-item', 'menu-danger'], true);
@endphp

@if ($href !== null && ! $isDisabled)
    <a
        href="{{ $href }}"
        @if ($isMenuItem) role="menuitem" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        <span data-button-label class="inline-flex items-center justify-center gap-1.5">{{ $slot }}</span>
    </a>
@elseif ($href !== null && $isDisabled)
    <button
        type="button"
        disabled
        aria-disabled="true"
        @if ($isMenuItem) role="menuitem" @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        <span data-button-label class="inline-flex items-center justify-center gap-1.5">{{ $slot }}</span>
    </button>
@else
    <button
        type="{{ $type }}"
        @if ($isMenuItem) role="menuitem" @endif
        @if ($isDisabled) disabled aria-disabled="true" @endif
        @if ($loading) data-loading="true" aria-busy="true" @endif
        @if ($type === 'submit')
            data-submit-button
            data-loading-text="{{ $loadingText }}"
        @endif
        {{ $attributes->merge(['class' => $classes]) }}
    >
        <svg
            class="ds-btn-spinner h-4 w-4 shrink-0"
            viewBox="0 0 24 24"
            fill="none"
            aria-hidden="true"
        >
            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
            <path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
        </svg>
        <span data-button-label class="inline-flex items-center justify-center gap-1.5">{{ $loading ? $loadingText : $slot }}</span>
    </button>
@endif
