<?php

namespace App\Providers;

use App\Models\Pengaturan;
use App\Services\HppCalculator;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(HppCalculator::class, fn () => new HppCalculator(Pengaturan::aktif()));
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
