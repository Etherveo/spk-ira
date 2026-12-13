@props([
    'title',
    'open' => false,
])

<details
    @if ($open) open @endif
    {{ $attributes->merge(['class' => 'group rounded-xl border border-slate-300 bg-white shadow-xs']) }}
>
    <summary class="flex items-center justify-between gap-3 min-h-[44px] px-4 py-3 text-sm font-bold text-slate-900 bg-slate-50 hover:bg-slate-100 rounded-xl group-open:rounded-b-none group-open:border-b group-open:border-slate-200 cursor-pointer select-none focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 list-none">
        <span>{{ $title }}</span>
        <span class="inline-flex items-center gap-1.5 text-xs font-semibold text-blue-900 underline underline-offset-4">
            <span class="group-open:hidden">Tampilkan</span>
            <span class="hidden group-open:inline">Tutup</span>
            <svg class="h-4 w-4 transition-transform group-open:rotate-180" viewBox="0 0 20 20" fill="currentColor" aria-hidden="true">
                <path fill-rule="evenodd" d="M5.23 7.21a.75.75 0 011.06.02L10 11.168l3.71-3.938a.75.75 0 111.08 1.04l-4.25 4.5a.75.75 0 01-1.08 0l-4.25-4.5a.75.75 0 01.02-1.06z" clip-rule="evenodd" />
            </svg>
        </span>
    </summary>
    <div class="p-4 sm:p-5 text-sm text-slate-800">
        {{ $slot }}
    </div>
</details>
