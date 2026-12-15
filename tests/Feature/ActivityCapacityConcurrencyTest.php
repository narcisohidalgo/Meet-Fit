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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Process\Process;
use Tests\TestCase;

class ActivityCapacityConcurrencyTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        if (getenv('MEETFIT_TEST_CONCURRENCIA') !== '1') {
            $this->markTestSkipped('Requiere una base MySQL desechable y MEETFIT_TEST_CONCURRENCIA=1.');
        }

        $this->assertSame('mysql', DB::getDriverName());
        $this->assertStringStartsWith('meetfit_test_', DB::connection()->getDatabaseName());
        config(['mail.default' => 'array']);
    }

    public function test_parallel_enrollment_and_cancellation_respect_capacity_and_queue_order(): void
    {
        $actividad = $this->crearActividad(1);
        [$uno, $dos, $nuevo] = User::factory(3)->create()->all();

        $this->ejecutarEnParalelo($actividad, ['inscribir', $uno->id], ['inscribir', $dos->id]);
        $this->assertSame(1, $actividad->confirmados()->count());
        $this->assertSame(1, $actividad->enEspera()->count());
        $confirmado = $actividad->confirmados()->sole()->id_users;
        $pendiente = $actividad->enEspera()->sole()->id_users;

        $this->ejecutarEnParalelo($actividad, ['retirar', $confirmado], ['inscribir', $nuevo->id]);

        $this->assertSame([$pendiente], $actividad->confirmados()->pluck('id_users')->all());
        $this->assertSame([$nuevo->id], $actividad->enEspera()->pluck('id_users')->all());
        $this->assertSame(2, $actividad->participantes()->count());
    }

    public function test_parallel_enrollment_and_capacity_reduction_never_overbook(): void
    {
        $actividad = $this->crearActividad(2);
        [$confirmado, $nuevo] = User::factory(2)->create()->all();
        app(GestionarInscripciones::class)->inscribir($actividad, $confirmado);

        $this->ejecutarEnParalelo($actividad, ['reducir', $actividad->id_users], ['inscribir', $nuevo->id]);

        $aforo = $actividad->fresh()->aforo;
        $this->assertContains($aforo, [1, 2]);
        $this->assertSame($aforo, $actividad->confirmados()->count());
        $this->assertSame(2 - $aforo, $actividad->enEspera()->count());
        $this->assertSame(2, $actividad->participantes()->count());
    }

    public function test_parallel_moderation_and_enrollment_preserve_capacity_and_audit(): void
    {
        $actividad = $this->crearActividad(1);
        $admin = User::factory()->create();
        $admin->forceFill(['es_administrador' => true])->save();
        $usuario = User::factory()->create();

        $this->ejecutarEnParalelo($actividad, ['ocultar', $admin->id], ['inscribir-visible', $usuario->id]);

        $this->assertTrue($actividad->fresh()->oculta);
        $this->assertLessThanOrEqual(1, $actividad->confirmados()->count());
        $this->assertSame(0, $actividad->enEspera()->count());
        $this->assertDatabaseHas('moderaciones_actividad', [
            'actividad_id' => $actividad->id,
            'administrador_id' => $admin->id,
            'oculta' => true,
        ]);
    }

    public function test_a_rolled_back_promotion_keeps_the_queue_and_never_notifies(): void
    {
        $actividad = $this->crearActividad(1);
        [$confirmada, $siguiente] = User::factory(2)->create()->all();
        $gestion = app(GestionarInscripciones::class);
        $gestion->inscribir($actividad, $confirmada);
        $gestion->inscribir($actividad, $siguiente);
        Notification::fake();

        DB::beginTransaction();
        try {
            $gestion->retirar($actividad, $confirmada, $confirmada->id);
            $this->assertSame([$siguiente->id], $actividad->confirmados()->pluck('id_users')->all());
            Notification::assertNothingSent();
        } finally {
            DB::rollBack();
        }

        $this->assertSame([$confirmada->id], $actividad->confirmados()->pluck('id_users')->all());
        $this->assertSame([$siguiente->id], $actividad->enEspera()->pluck('id_users')->all());
        Notification::assertNothingSent();

        $gestion->retirar($actividad, $confirmada, $confirmada->id);
        $this->assertSame([$siguiente->id], $actividad->confirmados()->pluck('id_users')->all());
        $this->assertSame(0, $actividad->enEspera()->count());
        Notification::assertCount(1);
        Notification::assertSentTo($siguiente, EstadoInscripcionNotification::class, fn ($aviso) => $aviso->aviso === AvisoInscripcion::Promovida);
    }

    private function ejecutarEnParalelo(Demandada $actividad, array ...$operaciones): void
    {
        $script = <<<'PHP'
            require 'vendor/autoload.php';

            $app = require 'bootstrap/app.php';
            $app->make(\Illuminate\Contracts\Console\Kernel::class)->bootstrap();
            [$operacion, $actividadId, $usuarioId, $base] = array_slice($argv, 1);
            $db = \Illuminate\Support\Facades\DB::connection();
            if ($db->getDriverName() !== 'mysql' || $db->getDatabaseName() !== $base) {
                exit(2);
            }

            config(['mail.default' => 'array']);
            $gestion = $app->make(\App\Actions\GestionarInscripciones::class);
            $actividad = \App\Models\Demandada::findOrFail($actividadId);
            $usuario = \App\Models\User::findOrFail($usuarioId);
            echo "listo\n";

            try {
                match ($operacion) {
                    'ocultar' => $gestion->moderarActividad($actividad, $usuario, true, 'datos_incorrectos'),
                    'inscribir', 'inscribir-visible' => $gestion->inscribir($actividad, $usuario),
                    'retirar' => $gestion->retirar($actividad, $usuario, $usuario->id),
                    'reducir' => $gestion->actualizarActividad($actividad, ['aforo' => 1]),
                };
            } catch (\Symfony\Component\HttpKernel\Exception\NotFoundHttpException $error) {
                if ($operacion !== 'inscribir-visible' || !$actividad->fresh()->oculta) {
                    throw $error;
                }
            } catch (\Illuminate\Validation\ValidationException $error) {
                if ($operacion !== 'reducir' || !isset($error->errors()['aforo'])) {
                    throw $error;
                }
            }
            PHP;

        $procesos = [];
        try {
            DB::transaction(function () use ($actividad, $operaciones, $script, &$procesos): void {
                Demandada::query()->lockForUpdate()->findOrFail($actividad->id);

                foreach ($operaciones as [$operacion, $usuarioId]) {
                    $proceso = new Process([
                        PHP_BINARY, '-r', $script, $operacion, (string) $actividad->id,
                        (string) $usuarioId, DB::connection()->getDatabaseName(),
                    ], base_path(), timeout: 15);
                    $proceso->start();
                    $procesos[] = $proceso;
                }

                foreach ($procesos as $proceso) {
                    $this->assertTrue($proceso->waitUntil(fn ($tipo, $salida) => str_contains($salida, "listo\n")));
                    $this->assertTrue($proceso->isRunning());
                }
            });

            foreach ($procesos as $proceso) {
                $this->assertSame(0, $proceso->wait(), 'El proceso de inscripción concurrente falló.');
            }
        } finally {
            foreach ($procesos as $proceso) {
                $proceso->stop(1);
            }
        }
    }

    private function crearActividad(int $aforo): Demandada
    {
        $usuario = User::factory()->create();
        $provincia = Provincia::create(['nombre' => 'Provincia de pruebas']);
        $municipio = Municipio::create(['nombre' => 'Municipio', 'cp' => fake()->unique()->numerify('9#####'), 'id_provincia' => $provincia->id]);
        $lugar = Lugar::create([
            'nombre' => 'Pista', 'latitud' => '0', 'longitud' => '0', 'tipo' => 'Pista', 'id_municipio' => $municipio->id,
        ]);
        $actividad = Actividad::create(['nombre' => 'Deporte', 'tipo' => 'Equipo']);

        return $usuario->demandadas()->create([
            'dia' => '2026-12-15', 'hora' => '10:00', 'aforo' => $aforo,
            'id_actividad' => $actividad->id, 'id_lugar' => $lugar->id,
        ]);
    }
}
