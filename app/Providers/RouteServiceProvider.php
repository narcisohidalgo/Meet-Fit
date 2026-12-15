<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Foundation\Support\Providers\RouteServiceProvider as ServiceProvider;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Route;

class RouteServiceProvider extends ServiceProvider
{
    /**
     * The path to the "home" route for your application.
     *
     * Typically, users are redirected here after authentication.
     *
     * @var string
     */
    public const HOME = '/home';

    /**
     * Define your route model bindings, pattern filters, and other route configuration.
     */
    public function boot(): void
    {
        $this->configureRateLimiting();

        $this->routes(function () {
            Route::middleware('api')
                ->prefix('api')
                ->group(base_path('routes/api.php'));

            Route::middleware('web')
                ->group(base_path('routes/web.php'));
        });
    }

    /**
     * Configure the rate limiters for the application.
     */
    protected function configureRateLimiting(): void
    {
        foreach ([
            'inicio-sesion' => 20,
            'registro' => 6,
            'solicitud-restablecimiento' => 6,
            'restablecimiento' => 10,
        ] as $nombre => $intentos) {
            RateLimiter::for($nombre, fn (Request $request) => Limit::perMinute($intentos)->by($request->ip()));
        }

        foreach ([
            'confirmacion-contrasena' => 10,
            'modificacion-perfil' => 10,
            'escritura-actividades' => 30,
            'moderacion-actividades' => 10,
        ] as $nombre => $intentos) {
            RateLimiter::for($nombre, fn (Request $request) => Limit::perMinute($intentos)->by($request->user()->id));
        }

        RateLimiter::for('api', function (Request $request) {
            return Limit::perMinute(60)->by($request->user()?->id ?: $request->ip());
        });
    }
}
