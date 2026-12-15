<?php

namespace Tests;

use App\Http\Middleware\VerifyCsrfToken;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Foundation\Application;

trait CreatesApplication
{
    /**
     * Creates the application.
     */
    public function createApplication(): Application
    {
        $app = require __DIR__.'/../bootstrap/app.php';

        $app->make(Kernel::class)->bootstrap();

        // Laravel omite CSRF en las peticiones simuladas cuando APP_ENV es testing.
        $app->bind(VerifyCsrfToken::class, fn ($app) => new class($app, $app->make('encrypter')) extends VerifyCsrfToken
        {
            protected function runningUnitTests(): bool
            {
                return false;
            }
        });

        return $app;
    }
}
