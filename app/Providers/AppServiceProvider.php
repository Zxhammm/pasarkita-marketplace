<?php

namespace App\Providers;

use App\Mail\Transport\BrevoTransport;
use Carbon\Carbon;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Mail;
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
        if (app()->isProduction()) {
            URL::forceScheme('https');
        }

        Mail::extend('brevo', function (array $config = []): BrevoTransport {
            return new BrevoTransport(
                apiKey: (string) ($config['api_key'] ?? config('services.brevo.api_key', '')),
                endpoint: (string) ($config['endpoint'] ?? config('services.brevo.endpoint', 'https://api.brevo.com/v3/smtp/email')),
            );
        });

        Paginator::defaultView('vendor.pagination.marketplace');
        Carbon::setLocale('id');
    }
}
