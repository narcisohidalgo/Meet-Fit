<?php

use App\Http\Controllers\ActividadController;
use App\Http\Controllers\DemandadaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ParticipantesController;
use App\Http\Controllers\PerfilUsuarioController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'index');
Route::view('/index', 'index');

Route::get('/crear', [DemandadaController::class, 'crear']);
Route::get('/todasactividades', [DemandadaController::class, 'todasactividades']);
Route::post('/filtro', [DemandadaController::class, 'filtro'])->name('filtro');
Route::get('/nombreParticipantes/id={id}', [ParticipantesController::class, 'nombreParticipantes']);
Route::get('/obtener-participantes/{id}', [ParticipantesController::class, 'obtenerParticipantes']);

Route::get('/act', [ActividadController::class, 'act']);
Route::get('/nueva', [ActividadController::class, 'nueva']);
Route::get('/obtener-municipios/{id_provincia}', [ActividadController::class, 'obtenerMunicipios']);
Route::get('/obtener-lugares/{id_municipio}', [ActividadController::class, 'obtenerLugares']);
Route::get('/prueba', [HomeController::class, 'prueba']);

Route::middleware('auth')->group(function () {
    Route::get('/reservar', [DemandadaController::class, 'store']);
    Route::get('/misactividades', [DemandadaController::class, 'misactividades']);
    Route::get('/eliminar/id={id}', [DemandadaController::class, 'eliminarActividad'])->name('eliminar');
    Route::get('/unirse/id={id}', [ParticipantesController::class, 'unirseActividad'])->name('unirse');
    Route::get('/actividades_usuario', [ParticipantesController::class, 'mostrarActividadesUsuario'])->name('usuario.actividades');
    Route::get('/perfil', [PerfilUsuarioController::class, 'mostrarPerfil'])->name('perfil');
    Route::post('/perfil/modificar', [PerfilUsuarioController::class, 'modificarPerfil'])->name('perfil.modificar');
});

Auth::routes();

Route::get('/home', [HomeController::class, 'index'])->name('home');
