<?php

namespace App\Providers;

use Illuminate\Support\Facades\Broadcast;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Railway expone DATABASE_URL; Laravel usa DB_URL
        if (! env('DB_URL') && env('DATABASE_URL')) {
            putenv('DB_URL='.env('DATABASE_URL'));
            $_ENV['DB_URL'] = env('DATABASE_URL');
            $_SERVER['DB_URL'] = env('DATABASE_URL');
        }
    }

    public function boot(): void
    {
        Broadcast::routes(['middleware' => ['auth:sanctum']]);

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }
    }
}
