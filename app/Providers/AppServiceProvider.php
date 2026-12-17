<?php

namespace App\Providers;

use App\Support\AuditLogger;
use Illuminate\Auth\Events\Logout;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();

        Gate::before(function ($user, string $ability) {
            return $user->hasRole('Super Admin') ? true : null;
        });

        Event::listen(Logout::class, function (Logout $event) {
            if ($event->user) {
                AuditLogger::log('core', 'auth.logout', $event->user, null, null, $event->user->getAuthIdentifier());
            }
        });

        $host = (string) request()->getHost();
        $isHttpsTunnel = preg_match('/\.(lhr\.life|ngrok-free\.dev|ngrok-free\.app|ngrok\.io|loca\.lt|trycloudflare\.com)$/i', $host) === 1;

        if (
            app()->isProduction()
            || request()->isSecure()
            || strtolower((string) request()->header('X-Forwarded-Proto')) === 'https'
            || $isHttpsTunnel
        ) {
            URL::forceScheme('https');
        }
    }
}
