<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

Route::middleware(['auth:sanctum', CheckAbilities::class.':perfil:leer'])->get('/user', function (Request $request) {
    return $request->user()->only(['id', 'name', 'apellidos', 'tipo', 'email', 'email_verified_at', 'created_at', 'updated_at']);
});

Route::prefix('v1')->name('api.v1.')->group(base_path('routes/api-v1.php'));

Route::view('/documentacion', 'api.documentacion')->name('api.documentacion');
Route::get('/openapi.json', fn () => response()->file(resource_path('openapi/v1.json'), [
    'Content-Type' => 'application/json',
]))->name('api.openapi');
