<?php

namespace Tests\Feature;

use App\Mail\UnirseActividad;
use App\Models\Actividad;
use App\Models\Demandada;
use App\Models\Lugar;
use App\Models\Municipio;
use App\Models\Provincia;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class ActivityDatabaseTest extends TestCase
{
    use RefreshDatabase;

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

    public function test_the_date_filter_finds_both_historical_formats_and_keeps_the_original_text(): void
    {
        $fixture = $this->actividad('14-12-2026');
        $datos = $fixture->only(['hora', 'id_users', 'id_actividad', 'id_lugar']);
        $iso = Demandada::create($datos + ['dia' => '2026-12-14']);
        $other = Demandada::create($datos + ['dia' => '2026-12-15']);

        $this->assertSame('14-12-2026', $fixture->fresh()->dia);
        $this->assertSame('2026-12-14', $fixture->fresh()->fecha);
        $this->assertArrayNotHasKey('fecha', $fixture->toArray());

        $this->withSession(['_token' => 'fixture-token'])
            ->post(route('filtro'), [
                '_token' => 'fixture-token',
                'dia' => '2026-12-14',
                'actividad_nombre' => '',
                'provincia_nombre' => '',
            ])
            ->assertOk()
            ->assertViewHas('todasactividades', fn ($actividades) =>
                $actividades->modelKeys() === [$fixture->id, $iso->id]
                && !$actividades->contains($other)
            );
    }

    public function test_joining_the_same_activity_twice_keeps_one_relationship_and_one_email(): void
    {
        Mail::fake();
        $actividad = $this->actividad('2026-12-14');
        $usuario = User::factory()->create();

        $this->actingAs($usuario);

        $this->get('/unirse/id='.$actividad->id)->assertRedirect('/todasactividades');
        $this->get('/unirse/id='.$actividad->id)->assertRedirect('/todasactividades');

        $this->assertSame(1, $actividad->participantes()->count());
        $this->assertTrue($usuario->participantes()->sole()->usuarios->is($usuario));
        Mail::assertSentCount(1);
        Mail::assertSent(UnirseActividad::class);
    }

    public function test_new_activities_reject_an_invalid_date_and_index_a_valid_date(): void
    {
        $fixture = $this->actividad('2026-12-14');
        $this->actingAs($fixture->usuario);

        $data = ['hora' => '12:00', 'actividad' => $fixture->id_actividad, 'lugar' => $fixture->id_lugar];

        $this->get('/reservar?'.http_build_query($data + ['dia' => '2026-02-31']))
            ->assertSessionHasErrors('dia');

        $this->get('/reservar?'.http_build_query($data + ['dia' => '2026-12-16']))
            ->assertRedirect('/misactividades');

        $this->assertDatabaseCount('actdemandada', 2);
        $this->assertDatabaseHas('actdemandada', ['dia' => '2026-12-16', 'fecha' => '2026-12-16']);
    }


    private function actividad(string $dia): Demandada
    {
        $usuario = User::factory()->create();
        $provincia = Provincia::create(['nombre' => 'Provincia de prueba']);
        $municipio = Municipio::create(['nombre' => 'Municipio', 'cp' => '01000', 'id_provincia' => $provincia->id]);
        $lugar = Lugar::create([
            'nombre' => 'Pista', 'latitud' => '0', 'longitud' => '0', 'tipo' => 'Pista', 'id_municipio' => $municipio->id,
        ]);
        $actividad = Actividad::create(['nombre' => 'Deporte', 'tipo' => 'Equipo']);

        return Demandada::create([
            'dia' => $dia,
            'hora' => '10:00',
            'id_users' => $usuario->id,
            'id_actividad' => $actividad->id,
            'id_lugar' => $lugar->id,
        ]);
    }
}
