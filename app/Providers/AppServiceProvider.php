<?php

namespace App\Providers;

use App\Models\Kegiatan;
use App\Models\Program;
use App\Models\RealisasiTriwulan;
use App\Models\SubKegiatan;
use App\Models\TargetTriwulan;
use App\Models\TriwulanPeriodLock;
use App\Models\Tujuan;
use App\Models\User;
use App\Observers\AuditableObserver;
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
        foreach ([
            User::class,
            Tujuan::class,
            Program::class,
            Kegiatan::class,
            SubKegiatan::class,
            TargetTriwulan::class,
            RealisasiTriwulan::class,
            TriwulanPeriodLock::class,
        ] as $model) {
            $model::observe(AuditableObserver::class);
        }
    }
}
