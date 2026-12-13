@props([
    'caption' => null,
])

<div {{ $attributes->merge(['class' => 'overflow-x-auto rounded-lg border border-slate-200 bg-white']) }}>
    <table class="w-full border-collapse text-left text-sm tabular-nums">
        @if ($caption !== null)
            <caption class="sr-only">{{ $caption }}</caption>
        @endif
        {{ $slot }}
    </table>
</div>
