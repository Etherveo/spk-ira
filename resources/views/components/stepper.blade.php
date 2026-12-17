@props([
    'steps' => [],
    'currentStep' => null,
])

@php
    $gridLgClass = match (count($steps)) {
        5 => 'lg:grid-cols-5',
        4 => 'lg:grid-cols-4',
        default => 'lg:grid-cols-6',
    };
@endphp

<nav aria-label="Alur Langkah SPK" class="bg-white border border-slate-200 rounded-xl p-3 sm:p-4 shadow-xs">
    <ol class="flex items-stretch gap-2 overflow-x-auto pb-1 lg:grid {{ $gridLgClass }} lg:overflow-visible lg:pb-0">
        @foreach ($steps as $step)
            @php
                $nomor = $step['nomor'] ?? $loop->iteration;
                $label = $step['label'] ?? '';
                $status = $step['status'] ?? 'belum_lengkap';
                $href = $step['href'] ?? null;
                $isActive = $currentStep !== null && (int) $currentStep === (int) $nomor;

                [$badgeVariant, $badgeText] = match ($status) {
                    'selesai' => ['success', 'Selesai'],
                    'perhatian' => ['warning', 'Perhatian'],
                    default => ['neutral', 'Belum Lengkap'],
                };

                $boxClass = $isActive
                    ? 'border-blue-900 bg-blue-50 text-blue-950'
                    : ($href !== null
                        ? 'border-slate-300 bg-white text-slate-900 hover:bg-slate-50 hover:border-slate-400'
                        : 'border-slate-200 bg-slate-50 text-slate-700');
            @endphp

            <li class="min-w-[160px] lg:min-w-0 flex-1">
                @if ($href !== null)
                    <a
                        href="{{ $href }}"
                        @if ($isActive) aria-current="step" @endif
                        class="flex flex-col justify-between h-full min-h-[56px] rounded-lg border p-2.5 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 cursor-pointer {{ $boxClass }}"
                    >
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-wide text-slate-600 whitespace-nowrap">Langkah {{ $nomor }}</span>
                            <x-badge :variant="$badgeVariant">{{ $badgeText }}</x-badge>
                        </div>
                        <span class="mt-1.5 text-sm font-bold underline decoration-blue-900/50 underline-offset-4">{{ $label }}</span>
                    </a>
                @else
                    <div
                        aria-disabled="true"
                        class="flex flex-col justify-between h-full min-h-[56px] rounded-lg border p-2.5 {{ $boxClass }}"
                    >
                        <div class="flex items-center justify-between gap-1.5">
                            <span class="text-[11px] font-bold uppercase tracking-wide text-slate-600 whitespace-nowrap">Langkah {{ $nomor }}</span>
                            <x-badge :variant="$badgeVariant">{{ $badgeText }}</x-badge>
                        </div>
                        <div class="mt-1.5">
                            <div class="text-sm font-semibold leading-snug">{{ $label }}</div>
                            @if (! empty($step['keterangan_status']))
                                <div class="text-[11px] font-medium text-slate-600 mt-0.5">{{ $step['keterangan_status'] }}</div>
                            @endif
                        </div>
                    </div>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
