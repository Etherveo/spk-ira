@props([
    'title' => 'Apa yang dilakukan di sini?',
    'what' => '',
    'why' => null,
])

<aside class="rounded-xl border border-blue-200 bg-blue-50 px-4 py-3 text-sm text-slate-800 space-y-1">
    <p class="text-xs font-bold uppercase tracking-wide text-blue-900">{{ $title }}</p>
    <p class="text-slate-800 leading-relaxed">{{ $what }}</p>
    @if ($why)
        <p class="text-xs text-slate-700 leading-relaxed"><strong>Mengapa penting:</strong> {{ $why }}</p>
    @endif
    @if (trim((string) $slot) !== '')
        <div class="pt-1 text-xs text-slate-700">{{ $slot }}</div>
    @endif
</aside>
