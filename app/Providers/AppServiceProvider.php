<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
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
        RateLimiter::for('assessment-pdf', fn (Request $request): array => [
            Limit::perMinute(6)->by('session:'.$request->session()->getId()),
            Limit::perMinute(30)->by('ip:'.$request->ip()),
        ]);
    }
}
