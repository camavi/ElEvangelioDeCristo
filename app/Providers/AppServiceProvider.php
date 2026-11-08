<?php

namespace App\Providers;

use App\DailyReadings;
use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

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
        Gate::define('review-bible-questions', fn (User $user): bool => $user->hasVerifiedEmail() && Str::lower($user->email) === 'ccamavi@gmail.com');
        Gate::define('manage-daily-readings', fn (User $user): bool => Gate::forUser($user)->allows('review-bible-questions'));
        Gate::define('manage-users', fn (User $user): bool => Gate::forUser($user)->allows('review-bible-questions'));
        View::composer('layout', fn (\Illuminate\Contracts\View\View $view) => $view->with('dailyAvailable', (bool) app(DailyReadings::class)->settings()?->is_public));
        if ($this->app->environment('production')) {
            URL::forceRootUrl(config('app.url'));
            URL::forceScheme(parse_url(config('app.url'), PHP_URL_SCHEME) ?: 'https');
        }
        RateLimiter::for('account-login', function (Request $request): array {
            $email = $request->input('email');
            $key = hash('sha256', (is_string($email) ? Str::lower(trim($email)) : '').'|'.$request->ip());

            return [Limit::perMinute(30)->by('login-ip:'.$request->ip()), Limit::perMinute(5)->by('login:'.$key)];
        });
        RateLimiter::for('live-state', fn (Request $request): array => [Limit::perMinute(90)->by('live-session:'.$request->session()->getId()), Limit::perMinute(600)->by('live-ip:'.$request->ip())]);
        RateLimiter::for('registration', fn (Request $request) => Limit::perMinute(3)->by('register:'.$request->ip()));
        RateLimiter::for('password-recovery', fn (Request $request) => Limit::perMinute(3)->by('recovery:'.$request->ip()));
    }
}
