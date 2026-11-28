<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

use App\Models\Earning;
use App\Models\Job;
use App\Models\PaymentMethod;
use App\Policies\EarningPolicy;
use App\Policies\JobPolicy;
use App\Policies\PaymentMethodPolicy;
use Illuminate\Support\Facades\Gate;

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
        // Register resource authorization policies
        Gate::policy(Job::class, JobPolicy::class);
        Gate::policy(Earning::class, EarningPolicy::class);
        Gate::policy(PaymentMethod::class, PaymentMethodPolicy::class);

        // Prevent N+1 queries by throwing exceptions on lazy loading in development/testing
        Model::preventLazyLoading(!app()->isProduction());

        // Brute-force protection for authentication endpoints (strict 6/min in production)
        RateLimiter::for('auth', function (Request $request) {
            return app()->isProduction()
                ? Limit::perMinute(6)->by($request->ip())
                : Limit::perMinute(60)->by($request->ip());
        });

        // Abuse protection for public submission endpoints (contact, bookings, newsletter, reviews)
        RateLimiter::for('public-write', function (Request $request) {
            return app()->isProduction()
                ? Limit::perMinute(15)->by($request->ip())
                : Limit::perMinute(120)->by($request->ip());
        });

        // Large/chunked media uploads: generous, keyed per user
        RateLimiter::for('uploads', function (Request $request) {
            return Limit::perMinute(600)->by('upload:' . ($request->user()?->id ?: $request->ip()));
        });

        // General rate limiter for authenticated engineer and admin API groups
        RateLimiter::for('api-general', function (Request $request) {
            return app()->isProduction()
                ? Limit::perMinute(60)->by($request->user()?->id ?: $request->ip())
                : Limit::perMinute(300)->by($request->user()?->id ?: $request->ip());
        });
    }
}
