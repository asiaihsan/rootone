<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        // Too many requests gives a 429. Users are counted by id, guests by IP address.
        RateLimiter::for('api', fn (Request $request) => $request->user()
            ? Limit::perMinute(60)->by('user:'.$request->user()->id)
            : Limit::perMinute(20)->by('guest:'.$request->ip()));
    }
}
