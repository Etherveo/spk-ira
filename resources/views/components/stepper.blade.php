@props([
    'steps' => [],
    'currentStep' => null,
])

@php
    $totalSteps = max(1, count($steps));
    $activeNum = (int) ($currentStep ?? 1);
    $activeLabel = '';
    foreach ($steps as $st) {
        if ((int) ($st['nomor'] ?? 0) === $activeNum) {
            $activeLabel = (string) ($st['label'] ?? '');
            break;
        }
    }
    $progressPct = min(100, max(0, (int) round(($activeNum / $totalSteps) * 100)));
@endphp

<nav aria-label="Alur Langkah SPK" class="bg-white border border-slate-200 rounded-xl p-3 sm:px-4 sm:py-3">
    {{-- Tampilan Mobile (< 768px): ringkas Langkah x dari 5 + progress bar + tombol lompat --}}
    <div class="md:hidden space-y-2.5">
        <div class="flex items-center justify-between gap-2">
            <div>
                <div class="text-xs font-semibold text-slate-600">
                    Langkah {{ $activeNum }} dari {{ $totalSteps }}
                </div>
                <div class="text-sm font-bold text-slate-900">{{ $activeLabel }}</div>
            </div>
            <button
                type="button"
                data-mobile-stepper-toggle
                aria-expanded="false"
                aria-controls="mobile-stepper-list"
                class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-slate-50 px-3 min-h-[44px] text-xs font-semibold text-slate-900 hover:bg-slate-100 cursor-pointer focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600"
            >
                Daftar Langkah
            </button>
        </div>

        <div class="w-full h-1.5 rounded-full bg-slate-200 overflow-hidden" aria-hidden="true">
            <div class="h-full rounded-full bg-blue-900 transition-all duration-200" style="width: {{ $progressPct }}%"></div>
        </div>

        <ol id="mobile-stepper-list" class="hidden pt-1 space-y-1.5 border-t border-slate-200">
            @foreach ($steps as $step)
                @php
                    $nomor = (int) ($step['nomor'] ?? $loop->iteration);
                    $label = $step['label'] ?? '';
                    $status = $step['status'] ?? 'belum_lengkap';
                    $href = $step['href'] ?? '#';
                    $isActive = $activeNum === $nomor;
                    $isDone = ! $isActive && in_array($status, ['selesai', 'perhatian'], true);
                @endphp
                <li>
                    <a
                        href="{{ $href }}"
                        @if ($isActive) aria-current="step" @endif
                        class="flex items-center gap-2.5 min-h-[44px] px-2.5 py-2 rounded-lg border text-sm font-semibold underline-offset-4 transition {{ $isActive ? 'border-blue-900 bg-blue-50 text-blue-950' : 'border-slate-200 bg-white text-slate-800 hover:bg-slate-50' }}"
                    >
                        <span class="inline-flex items-center justify-center w-6 h-6 rounded-full text-xs font-bold shrink-0 {{ $isActive ? 'bg-blue-900 text-white' : ($isDone ? 'bg-emerald-700 text-white' : 'bg-slate-200 text-slate-800') }}">
                            @if ($isDone)
                                <span aria-hidden="true">&#10003;</span><span class="sr-only">Selesai</span>
                            @else
                                {{ $nomor }}
                            @endif
                        </span>
                        <span>{{ $label }}</span>
                    </a>
                </li>
            @endforeach
        </ol>
    </div>

    {{-- Tampilan Desktop/Tablet (>= 768px): lingkaran bernomor 3 keadaan tanpa badge --}}
    <ol class="hidden md:grid md:grid-cols-5 gap-2">
        @foreach ($steps as $step)
            @php
                $nomor = (int) ($step['nomor'] ?? $loop->iteration);
                $label = $step['label'] ?? '';
                $status = $step['status'] ?? 'belum_lengkap';
                $href = $step['href'] ?? '#';
                $isActive = $activeNum === $nomor;
                $isDone = ! $isActive && in_array($status, ['selesai', 'perhatian'], true);

                $boxClass = $isActive
                    ? 'border-blue-900 bg-blue-50 text-blue-950'
                    : 'border-slate-200 bg-white text-slate-900 hover:bg-slate-50 hover:border-slate-400';

                $circleClass = $isActive
                    ? 'bg-blue-900 text-white border-blue-900'
                    : ($isDone
                        ? 'bg-emerald-700 text-white border-emerald-700'
                        : 'bg-slate-100 text-slate-700 border-slate-300');
            @endphp

            <li class="min-w-0">
                <a
                    href="{{ $href }}"
                    @if ($isActive) aria-current="step" @endif
                    class="flex items-center gap-2.5 h-full min-h-[44px] rounded-lg border px-3 py-2 transition focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-blue-600 cursor-pointer {{ $boxClass }}"
                >
                    <span class="inline-flex items-center justify-center w-7 h-7 rounded-full border text-xs font-bold shrink-0 {{ $circleClass }}">
                        @if ($isDone)
                            <span aria-hidden="true">&#10003;</span><span class="sr-only">Selesai:</span>
                        @else
                            {{ $nomor }}
                        @endif
                    </span>
                    <span class="text-sm font-semibold truncate {{ $isActive ? 'text-blue-950 font-bold' : 'text-slate-800' }}">
                        {{ $label }}
                    </span>
                </a>
            </li>
        @endforeach
    </ol>
</nav>
