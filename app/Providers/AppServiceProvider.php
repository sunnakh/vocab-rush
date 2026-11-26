<?php

namespace App\Providers;

use App\Http\Middleware\EnsureGuestToken;
use Carbon\CarbonImmutable;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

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
        $this->configureDefaults();
        $this->configureRateLimits();
    }

    /**
     * Starting runs is limited per user, or per guest token and per IP so a cleared cookie doesn't reset it.
     */
    protected function configureRateLimits(): void
    {
        RateLimiter::for('start-run', function (Request $request) {
            $perMinute = (int) config('quiz.rate_limits.start_run_per_minute');

            return $request->user() !== null
                ? Limit::perMinute($perMinute)->by('user:'.$request->user()->id)
                : [
                    Limit::perMinute($perMinute)->by('guest:'.$request->attributes->get(EnsureGuestToken::COOKIE)),
                    Limit::perMinute($perMinute)->by('ip:'.$request->ip()),
                ];
        });

        RateLimiter::for('vote', fn (Request $request) => Limit::perMinute((int) config('quiz.rate_limits.vote_per_minute'))
            ->by('user:'.$request->user()?->id));
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
