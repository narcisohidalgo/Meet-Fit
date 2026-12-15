<?php

use App\Http\Controllers\ActividadController;
use App\Http\Controllers\Admin\PanelController;
use App\Http\Controllers\DemandadaController;
use App\Http\Controllers\HomeController;
use App\Http\Controllers\ParticipantesController;
use App\Http\Controllers\PerfilUsuarioController;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

Route::view('/', 'index');
Route::view('/index', 'index');

Route::get('/todasactividades', [DemandadaController::class, 'todasactividades'])->name('actividades.catalogo');
Route::post('/filtro', [DemandadaController::class, 'todasactividades'])->name('filtro');
Route::get('/nueva', [ActividadController::class, 'nueva']);
Route::get('/obtener-municipios/{id_provincia}', [ActividadController::class, 'obtenerMunicipios'])->whereNumber('id_provincia');
Route::get('/obtener-lugares/{id_municipio}', [ActividadController::class, 'obtenerLugares'])->whereNumber('id_municipio');

Route::middleware('auth')->group(function () {
    Route::get('/crear', [DemandadaController::class, 'crear'])->name('actividades.crear');
    Route::post('/reservar', [DemandadaController::class, 'store'])->middleware('throttle:escritura-actividades')->name('actividades.guardar');
    Route::get('/actividades/{actividadProgramada}/editar', [DemandadaController::class, 'editar'])->whereNumber('actividadProgramada')->name('actividades.editar');
    Route::patch('/actividades/{actividadProgramada}', [DemandadaController::class, 'actualizar'])->whereNumber('actividadProgramada')->middleware('throttle:escritura-actividades')->name('actividades.actualizar');
    Route::get('/misactividades', [DemandadaController::class, 'misactividades'])->name('actividades.propias');
    Route::delete('/eliminar/id={id}', [DemandadaController::class, 'eliminarActividad'])->whereNumber('id')->middleware('throttle:escritura-actividades')->name('eliminar');
    Route::post('/unirse/id={id}', [ParticipantesController::class, 'unirseActividad'])->whereNumber('id')->middleware('throttle:escritura-actividades')->name('unirse');
    Route::delete('/actividades/{id}/inscripcion', [ParticipantesController::class, 'cancelar'])->whereNumber('id')->middleware('throttle:escritura-actividades')->name('inscripciones.cancelar');
    Route::get('/actividades/{id}/participantes', [ParticipantesController::class, 'gestionar'])->whereNumber('id')->name('actividades.participantes');
    Route::delete('/actividades/{id}/participantes/{usuarioId}', [ParticipantesController::class, 'retirarParticipante'])->whereNumber(['id', 'usuarioId'])->middleware('throttle:escritura-actividades')->name('actividades.participantes.retirar');
    Route::get('/nombreParticipantes/id={id}', [ParticipantesController::class, 'nombreParticipantes'])->whereNumber('id');
    Route::get('/obtener-participantes/{id}', [ParticipantesController::class, 'obtenerParticipantes'])->whereNumber('id')->name('participantes.json');
    Route::get('/actividades_usuario', [ParticipantesController::class, 'mostrarActividadesUsuario'])->name('usuario.actividades');
    Route::get('/perfil', [PerfilUsuarioController::class, 'mostrarPerfil'])->name('perfil');
    Route::post('/perfil/modificar', [PerfilUsuarioController::class, 'modificarPerfil'])->middleware('throttle:modificacion-perfil')->name('perfil.modificar');
});

Route::prefix('admin')->name('admin.')->middleware(['auth:web', 'can:administrar'])->group(function () {
    Route::get('/', [PanelController::class, 'actividades'])->name('actividades');
    Route::get('/usuarios', [PanelController::class, 'usuarios'])->name('usuarios');
    Route::get('/historial', [PanelController::class, 'historial'])->name('historial');
    Route::get('/actividades/{actividadProgramada}/moderacion', [PanelController::class, 'confirmar'])
        ->whereNumber('actividadProgramada')->name('actividades.confirmar');
    Route::patch('/actividades/{actividadProgramada}/moderacion', [PanelController::class, 'moderar'])
        ->whereNumber('actividadProgramada')->middleware('throttle:moderacion-actividades')->name('actividades.moderar');
});

Auth::routes();

Route::get('/home', [HomeController::class, 'index'])->name('home');
