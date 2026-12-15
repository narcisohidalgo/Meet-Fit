<?php

namespace Tests\Feature;

use App\Actions\GestionarInscripciones;
use App\Enums\AvisoInscripcion;
use App\Models\Actividad;
use App\Models\Demandada;
use App\Models\Lugar;
use App\Models\Municipio;
use App\Models\Provincia;
use App\Models\User;
use App\Notifications\EstadoInscripcionNotification;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use RuntimeException;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    private const CONTRASENA = 'frase ficticia de administrador';

    private const CSRF = ['_token' => 'moderacion-fixture'];

    public function createApplication(): Application
    {
        $app = parent::createApplication();

        $app['config']->set([
            'database.default' => 'sqlite',
            'database.connections.sqlite.url' => null,
            'database.connections.sqlite.database' => ':memory:',
        ]);

        return $app;
    }

    public function test_only_web_accounts_with_the_new_permission_can_access_the_panel(): void
    {
        $actividad = $this->actividad();
        $cuenta = User::factory()->create(['tipo' => 'administrador']);
        $admin = $this->administrador();
        $url = route('admin.actividades.moderar', $actividad);
        $datos = $this->datosOcultar();

        foreach (['admin.actividades', 'admin.usuarios', 'admin.historial'] as $ruta) {
            $this->get(route($ruta))->assertRedirect(route('login'));
        }
        $this->withToken($admin->createToken('fixture')->plainTextToken)
            ->getJson(route('admin.actividades'))->assertUnauthorized();
        $this->withSession(self::CSRF)->patch($url, $datos)->assertRedirect(route('login'));

        $this->entrar($cuenta);
        foreach (['admin.actividades', 'admin.usuarios', 'admin.historial'] as $ruta) {
            $this->get(route($ruta))->assertForbidden();
        }
        $this->get($url)->assertForbidden();
        $this->patch($url, $datos)->assertForbidden();
        $this->get(route('actividades.catalogo'))->assertOk()->assertDontSee(route('admin.actividades'));

        $this->assertFalse($actividad->fresh()->oculta);
        $this->assertDatabaseCount('moderaciones_actividad', 0);
    }

    public function test_the_admin_can_read_filtered_activities_and_paginated_accounts_without_email_addresses(): void
    {
        $actividad = $this->actividad();
        $datos = $actividad->only(['dia', 'hora', 'id_actividad', 'id_lugar', 'id_users']);
        $oculta = Demandada::create($datos);
        $oculta->forceFill(['oculta' => true])->save();
        User::factory(20)->create();
        $cuenta = User::factory()->create(['name' => '<b>Cuenta ficticia</b>', 'email' => 'privado@meetfit.test']);

        $this->entrar($this->administrador())
            ->get(route('admin.actividades', ['estado' => 'ocultas']))
            ->assertOk()->assertHeader('Cache-Control', 'no-store, private')
            ->assertViewHas('actividades', fn ($pagina) => $pagina->modelKeys() === [$oculta->id])
            ->assertSee(route('admin.actividades.confirmar', $oculta))
            ->assertDontSee(route('admin.actividades.confirmar', $actividad));

        $this->get(route('admin.actividades', ['id' => $actividad->id]))
            ->assertOk()->assertViewHas('actividades', fn ($pagina) => $pagina->modelKeys() === [$actividad->id]);

        $this->get(route('admin.usuarios'))->assertOk()->assertSee($cuenta->name)
            ->assertDontSee($cuenta->email)->assertSee('Siguiente')
            ->assertViewHas('usuarios', fn ($pagina) => $pagina->count() === 20 && $pagina->hasMorePages());
        $this->get(route('admin.usuarios', ['page' => 2]))->assertOk()->assertSee('Anterior');

        $this->get(route('admin.actividades', ['id' => ['inválido']]))
            ->assertRedirect(route('admin.actividades'))->assertSessionHasErrors('id');
    }

    public function test_moderation_requires_csrf_the_current_password_and_a_valid_reason(): void
    {
        $actividad = $this->actividad();
        $url = route('admin.actividades.moderar', $actividad);
        $this->entrar($this->administrador());

        $this->get($url)->assertOk()->assertSee('Ocultar actividad');
        $this->post($url, $this->datosOcultar())->assertStatus(405);
        $this->patch($url, array_diff_key($this->datosOcultar(), self::CSRF))->assertStatus(419);

        $this->withSession(self::CSRF)->from($url)
            ->patch($url, ['current_password' => 'contraseña ficticia incorrecta'] + $this->datosOcultar())
            ->assertRedirect($url)->assertSessionHasErrors('current_password')
            ->assertSessionMissing('_old_input.current_password');
        $this->patchJson($url, ['motivo' => 'revision_completada'] + $this->datosOcultar())->assertUnprocessable()
            ->assertJsonValidationErrors('motivo');
        $this->patchJson($url, ['accion' => ['ocultar']] + $this->datosOcultar())->assertUnprocessable()
            ->assertJsonValidationErrors('accion');

        $this->assertFalse($actividad->fresh()->oculta);
        $this->assertDatabaseCount('moderaciones_actividad', 0);
    }

    public function test_hiding_and_restoring_an_activity_preserves_enrollment_and_audits_each_change_once(): void
    {
        Notification::fake();
        $admin = $this->administrador();
        $actividad = $this->actividad();
        [$titular, $primero, $segundo, $nuevo] = User::factory(4)->create()->all();
        $inscripciones = app(GestionarInscripciones::class);
        $inscripciones->inscribir($actividad, $titular);
        $inscripciones->inscribir($actividad, $primero);
        $inscripciones->inscribir($actividad, $segundo);
        Notification::assertCount(3);

        $url = route('admin.actividades.moderar', $actividad);
        $this->withSession(self::CSRF)->entrar($admin);
        $this->patch($url, $this->datosOcultar())->assertRedirect(route('admin.actividades'));
        $this->patch($url, $this->datosOcultar())->assertRedirect(route('admin.actividades'));
        $this->assertDatabaseCount('moderaciones_actividad', 1);
        $this->assertDatabaseHas('moderaciones_actividad', [
            'actividad_id' => $actividad->id,
            'administrador_id' => $admin->id,
            'oculta' => true,
            'motivo' => 'datos_incorrectos',
        ]);
        $this->assertSame([$titular->id], $actividad->confirmados()->pluck('id_users')->all());

        $this->entrar($nuevo)->get(route('actividades.catalogo'))->assertOk()
            ->assertViewHas('todasactividades', fn ($pagina) => $pagina->isEmpty())
            ->assertViewHas('lugaresMapa', fn ($lugares) => $lugares->isEmpty());
        $this->post(route('unirse', $actividad), self::CSRF)->assertNotFound();
        $this->entrar($titular)->get(route('usuario.actividades'))->assertOk()->assertSee('Actividad oculta del catálogo');
        $this->delete(route('inscripciones.cancelar', $actividad), self::CSRF)->assertRedirect(route('usuario.actividades'));
        $this->assertSame(0, $actividad->confirmados()->count());
        $this->assertSame([$primero->id, $segundo->id], $actividad->enEspera()->orderBy('id')->pluck('id_users')->all());
        Notification::assertCount(3);

        $this->entrar($actividad->usuario)->get(route('actividades.propias'))->assertOk()->assertSee('Oculta del catálogo');
        $this->patch(route('actividades.actualizar', $actividad), [
            'dia' => '2026-12-15', 'hora' => '12:00', 'actividad' => $actividad->id_actividad,
            'lugar' => $actividad->id_lugar, 'oculta' => false,
        ] + self::CSRF)->assertSessionHasErrors('oculta');

        $this->entrar($admin)->get($url)->assertOk()->assertSee('Restaurar actividad');
        $this->patch($url, ['accion' => 'restaurar', 'motivo' => 'revision_completada'] + $this->datosOcultar())
            ->assertRedirect(route('admin.actividades'));
        $this->assertFalse($actividad->fresh()->oculta);
        $this->assertSame([$primero->id], $actividad->confirmados()->pluck('id_users')->all());
        $this->assertSame([$segundo->id], $actividad->enEspera()->pluck('id_users')->all());
        Notification::assertSentTo($primero, EstadoInscripcionNotification::class, fn ($aviso) => $aviso->aviso === AvisoInscripcion::Promovida);
        Notification::assertCount(4);
        $this->get(route('admin.historial'))->assertOk()->assertSee('Restauración')->assertSee('Datos incorrectos');
        $this->get(route('actividades.catalogo'))->assertOk()
            ->assertViewHas('todasactividades', fn ($pagina) => $pagina->modelKeys() === [$actividad->id]);

        $this->entrar($actividad->usuario)->delete(route('eliminar', ['id' => $actividad->id]), self::CSRF)
            ->assertRedirect(route('actividades.propias'));
        $this->assertDatabaseCount('moderaciones_actividad', 2);
    }

    public function test_moderation_rechecks_revoked_permissions_and_rolls_back_the_audit_with_the_change(): void
    {
        $actividad = $this->actividad();
        $admin = $this->administrador();
        User::whereKey($admin->id)->update(['es_administrador' => false]);

        $url = route('admin.actividades.moderar', $actividad);
        $this->entrar($admin)->withSession(self::CSRF)->patch($url, $this->datosOcultar())->assertForbidden();
        $this->assertFalse($actividad->fresh()->oculta);

        $admin = $this->administrador();
        try {
            DB::transaction(function () use ($admin, $actividad): void {
                app(GestionarInscripciones::class)->moderarActividad($actividad, $admin, true, 'datos_incorrectos');
                $this->assertTrue($actividad->fresh()->oculta);
                $this->assertDatabaseCount('moderaciones_actividad', 1);

                throw new RuntimeException('Reversión de prueba');
            });
        } catch (RuntimeException $error) {
            $this->assertSame('Reversión de prueba', $error->getMessage());
        }

        $this->assertFalse($actividad->fresh()->oculta);
        $this->assertDatabaseCount('moderaciones_actividad', 0);
    }

    public function test_repeated_moderation_requests_are_rate_limited_per_account(): void
    {
        $url = route('admin.actividades.moderar', $this->actividad());
        $datos = ['current_password' => 'contraseña ficticia incorrecta'] + $this->datosOcultar();
        $this->entrar($this->administrador())->withSession(self::CSRF);

        for ($i = 0; $i < 10; $i++) {
            $this->patchJson($url, $datos)->assertUnprocessable();
        }
        $this->patchJson($url, $datos)->assertTooManyRequests();
        $this->entrar($this->administrador())->patchJson($url, $datos)->assertUnprocessable();
        $this->assertDatabaseCount('moderaciones_actividad', 0);
    }

    private function entrar(User $usuario): static
    {
        return $this->withSession(['password_hash_web' => null])->actingAs($usuario);
    }

    private function datosOcultar(): array
    {
        return self::CSRF + [
            'accion' => 'ocultar',
            'motivo' => 'datos_incorrectos',
            'current_password' => self::CONTRASENA,
        ];
    }

    private function administrador(): User
    {
        $usuario = User::factory()->create(['password' => bcrypt(self::CONTRASENA)]);
        $usuario->forceFill(['es_administrador' => true])->save();

        return $usuario;
    }

    private function actividad(): Demandada
    {
        $provincia = Provincia::create(['nombre' => 'Provincia de prueba']);
        $municipio = Municipio::create(['nombre' => 'Municipio', 'cp' => '01000', 'id_provincia' => $provincia->id]);
        $lugar = Lugar::create([
            'nombre' => 'Pista', 'latitud' => '0', 'longitud' => '0', 'tipo' => 'Pista', 'id_municipio' => $municipio->id,
        ]);

        return Demandada::create([
            'dia' => '2026-12-15',
            'hora' => '10:00',
            'id_users' => User::factory()->create()->id,
            'id_actividad' => Actividad::create(['nombre' => 'Deporte a moderar', 'tipo' => 'Equipo'])->id,
            'id_lugar' => $lugar->id,
            'aforo' => 1,
        ]);
    }
}
