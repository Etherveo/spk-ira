@props([
    'title' => null,
    'subtitle' => null,
    'padding' => 'p-4 sm:p-5',
])

<section {{ $attributes->merge(['class' => "bg-white border border-slate-200 rounded-xl {$padding}"]) }}>
    @if ($title !== null || $subtitle !== null || isset($actions))
        <header class="mb-4 pb-3 border-b border-slate-200 flex flex-wrap items-start justify-between gap-3">
            <div class="min-w-0">
                @if ($title !== null)
                    <h2 class="text-base sm:text-lg font-bold text-slate-900">{{ $title }}</h2>
                @endif
                @if ($subtitle !== null)
                    <p class="text-sm text-slate-600 mt-0.5">{{ $subtitle }}</p>
                @endif
            </div>
            @isset($actions)
                <div class="flex flex-wrap items-center gap-2 shrink-0">
                    {{ $actions }}
                </div>
            @endisset
        </header>
    @endif

    {{ $slot }}
</section>
