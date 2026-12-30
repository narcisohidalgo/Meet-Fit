<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use RuntimeException;
use Tests\TestCase;

class ErrorPagesTest extends TestCase
{
    public function test_web_errors_preserve_status_and_headers_without_exposing_details(): void
    {
        Route::get('/prueba/{codigo}', function (int $codigo) {
            abort($codigo, 'detalle privado', ['Retry-After' => '25']);
        });

        foreach ([
            403 => 'Acceso denegado',
            404 => 'Página no encontrada',
            419 => 'Sesión expirada',
            429 => 'Demasiadas solicitudes',
            500 => 'Error inesperado del servidor',
            503 => 'Servicio temporalmente no disponible',
        ] as $codigo => $titulo) {
            $this->get('/prueba/'.$codigo)->assertStatus($codigo)->assertHeader('Retry-After', '25')
                ->assertSee('<h1>'.$titulo.'</h1>', false)->assertSee('Volver al inicio')
                ->assertDontSee('detalle privado')->assertDontSee(base_path());
        }

        $this->post('/login')->assertStatus(419)->assertSee('Sesión expirada');
        $this->get('/ruta-inexistente')->assertNotFound()->assertSee('Página no encontrada');
        $this->get('/api/v1/ruta-inexistente')->assertNotFound()->assertExactJson(['message' => 'Recurso no encontrado.']);
    }

    public function test_server_errors_need_no_database_or_assets_even_in_debug_mode(): void
    {
        config(['database.default' => 'inexistente', 'app.debug' => true]);
        Route::get('/fallo', fn () => DB::connection());
        Route::get('/servicio', fn () => abort(503, 'detalle privado'));
        Route::get('/api/v1/fallo', fn () => throw new RuntimeException('detalle privado'));

        $this->get('/fallo')->assertStatus(500)->assertSee('Error inesperado del servidor')
            ->assertDontSee('inexistente')->assertDontSee('Exception')->assertDontSee('/build/');
        $this->get('/servicio')->assertStatus(503)->assertSee('Servicio temporalmente no disponible')
            ->assertDontSee('detalle privado');
        $this->get('/api/v1/fallo')->assertStatus(500)->assertExactJson(['message' => 'Se produjo un error interno.']);
    }
}
