@props([
    'title',
    'description' => null,
])

<div {{ $attributes->merge(['class' => 'rounded-xl border border-dashed border-slate-300 bg-slate-50 px-6 py-10 text-center']) }}>
    <h3 class="text-base font-bold text-slate-900">{{ $title }}</h3>
    @if ($description !== null)
        <p class="mt-1.5 text-sm text-slate-600 max-w-md mx-auto">{{ $description }}</p>
    @endif
    @isset($action)
        <div class="mt-4 flex justify-center">
            {{ $action }}
        </div>
    @endisset
    @if (trim((string) $slot) !== '')
        <div class="mt-4 flex flex-wrap justify-center gap-2">
            {{ $slot }}
        </div>
    @endif
</div>
