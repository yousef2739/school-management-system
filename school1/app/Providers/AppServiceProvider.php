<?php

namespace App\Providers;

use App\Models\User;
use App\Support\DemoAccess;
use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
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
        Auth::provider('school-users', fn ($app, array $config) => (new EloquentUserProvider($app['hash'], $config['model']))
            ->withQuery(fn ($query) => $query->where('role', '<>', 'archived')
                ->when(! DemoAccess::canAuthenticate($app['request']),
                    fn ($users) => $users->whereRaw('LOWER(email) NOT LIKE ?', ['%@'.DemoAccess::DOMAIN]))));

        Paginator::useBootstrapFive();
        Route::model('student', User::class);

        RateLimiter::for('login', function (Request $request): array {
            $email = $request->input('email');
            $email = is_string($email) ? Str::lower(trim($email)) : '';

            return [
                Limit::perMinute(30)->by('ip:'.$request->ip()),
                Limit::perMinute(5)->by('account:'.$email.'|'.$request->ip()),
            ];
        });
    }
}
