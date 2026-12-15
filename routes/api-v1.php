<?php

use App\Http\Controllers\Api\V1\ActividadesController;
use App\Http\Controllers\Api\V1\CatalogosController;
use App\Http\Controllers\Api\V1\InscripcionesController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::get('/actividades', [ActividadesController::class, 'index'])->name('actividades.index');
Route::get('/actividades/{actividadProgramada}', [ActividadesController::class, 'show'])
    ->whereNumber('actividadProgramada')->name('actividades.show');
Route::get('/deportes', [CatalogosController::class, 'deportes']);
Route::get('/lugares', [CatalogosController::class, 'lugares']);

Route::middleware('auth:sanctum')->group(function () {
    Route::get('/perfil', function (Request $request) {
        $usuario = $request->user();

        return ['data' => [
            'id' => $usuario->id,
            'nombre' => $usuario->name,
            'apellidos' => $usuario->apellidos,
            'email' => $usuario->email,
        ]];
    })->middleware(CheckAbilities::class.':perfil:leer');

    Route::middleware(CheckAbilities::class.':actividades:escribir')->group(function () {
        Route::post('/actividades', [ActividadesController::class, 'store']);
        Route::put('/actividades/{actividadProgramada}', [ActividadesController::class, 'update'])
            ->whereNumber('actividadProgramada');
    });

    Route::get('/inscripciones', [InscripcionesController::class, 'index'])
        ->middleware(CheckAbilities::class.':inscripciones:leer');
    Route::middleware(CheckAbilities::class.':inscripciones:escribir')->group(function () {
        Route::put('/actividades/{actividadProgramada}/inscripcion', [InscripcionesController::class, 'store'])
            ->whereNumber('actividadProgramada');
        Route::delete('/actividades/{actividadProgramada}/inscripcion', [InscripcionesController::class, 'destroy'])
            ->whereNumber('actividadProgramada');
    });
});
