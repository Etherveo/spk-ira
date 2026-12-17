<?php

namespace App\Providers;

use App\Models\Alternatif;
use App\Models\Kriteria;
use App\Models\SesiKeputusan;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Route::bind('sesi', function (string $value): SesiKeputusan {
            $userId = Auth::id();
            abort_if($userId === null || ! ctype_digit($value), 404);

            return SesiKeputusan::query()
                ->where('id', (int) $value)
                ->where('user_id', $userId)
                ->firstOrFail();
        });

        Route::bind('alternatif', function (string $value): Alternatif {
            $userId = Auth::id();
            abort_if($userId === null || ! ctype_digit($value), 404);

            return Alternatif::query()
                ->where('id', (int) $value)
                ->whereHas('sesiKeputusan', static fn ($q) => $q->where('user_id', $userId))
                ->firstOrFail();
        });

        Route::bind('kriteria', function (string $value): Kriteria {
            $userId = Auth::id();
            abort_if($userId === null || ! ctype_digit($value), 404);

            return Kriteria::query()
                ->where('id', (int) $value)
                ->whereHas('sesiKeputusan', static fn ($q) => $q->where('user_id', $userId))
                ->firstOrFail();
        });
    }
}
