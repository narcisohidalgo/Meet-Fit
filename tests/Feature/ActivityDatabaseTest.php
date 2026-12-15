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
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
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
            ->assertViewHas('todasactividades', fn ($actividades) => $actividades->modelKeys() === [$fixture->id, $iso->id]
                && ! $actividades->contains($other)
            );
    }

    public function test_joining_the_same_activity_twice_keeps_one_relationship_and_one_email(): void
    {
        Mail::fake();
        $actividad = $this->actividad('2026-12-14');
        $usuario = User::factory()->create();

        $this->actingAs($usuario)->withSession(['_token' => 'fixture-token']);

        $this->post('/unirse/id='.$actividad->id, ['_token' => 'fixture-token'])->assertRedirect('/todasactividades');
        $this->post('/unirse/id='.$actividad->id, ['_token' => 'fixture-token'])->assertRedirect('/todasactividades');

        $this->assertSame(1, $actividad->participantes()->count());
        $this->assertTrue($usuario->participantes()->sole()->usuarios->is($usuario));
        Mail::assertSentCount(1);
        Mail::assertSent(UnirseActividad::class);
    }

    public function test_new_activities_reject_an_invalid_date_and_index_a_valid_date(): void
    {
        $fixture = $this->actividad('2026-12-14');
        $this->actingAs($fixture->usuario)->withSession(['_token' => 'fixture-token']);

        $data = ['hora' => '12:00', 'actividad' => $fixture->id_actividad, 'lugar' => $fixture->id_lugar];

        $this->post('/reservar', $data + ['dia' => '2026-02-31', '_token' => 'fixture-token'])
            ->assertSessionHasErrors('dia');

        $this->post('/reservar', $data + ['dia' => '2026-12-16', '_token' => 'fixture-token'])
            ->assertRedirect('/misactividades');

        $this->assertDatabaseCount('actdemandada', 2);
        $this->assertDatabaseHas('actdemandada', ['dia' => '2026-12-16', 'fecha' => '2026-12-16']);
    }

    public function test_the_catalogue_and_filter_report_the_same_registration_state(): void
    {
        $inscrita = $this->actividad('2026-12-14');
        $otra = Demandada::create($inscrita->only(['dia', 'hora', 'id_users', 'id_actividad', 'id_lugar']));
        $usuario = User::factory()->create();
        $inscrita->participantes()->create(['id_users' => $usuario->id]);

        $this->actingAs($usuario)->withSession(['_token' => 'fixture-token']);

        $estados = fn ($actividades) => $actividades->pluck('unido', 'id')->all() === [
            $inscrita->id => true,
            $otra->id => false,
        ];

        $this->get('/todasactividades')->assertOk()->assertViewHas('todasactividades', $estados);
        $this->withSession(['_token' => 'fixture-token'])
            ->post(route('filtro'), [
                '_token' => 'fixture-token',
                'dia' => '14-12-2026',
                'actividad_nombre' => $inscrita->id_actividad,
                'provincia_nombre' => 'Provincia de prueba',
            ])
            ->assertOk()
            ->assertViewHas('todasactividades', $estados);

        $this->get(route('usuario.actividades'))->assertOk()
            ->assertViewHas('actividades', fn ($inscripciones) => $inscripciones->pluck('id_actdemandada')->all() === [$inscrita->id]
            );
    }

    public function test_participant_views_and_json_keep_the_activity_and_names(): void
    {
        $actividad = $this->actividad('2026-12-14');
        $usuario = User::factory()->create(['name' => 'Participante de prueba']);
        $actividad->participantes()->create(['id_users' => $usuario->id]);

        $this->actingAs($usuario)->get('/nombreParticipantes/id='.$actividad->id)
            ->assertOk()
            ->assertViewIs('participantes')
            ->assertViewHas('participantes', ['Participante de prueba']);

        $this->getJson('/obtener-participantes/'.$actividad->id)
            ->assertOk()
            ->assertExactJson([
                'actividad' => $actividad->actividad->toArray(),
                'participantes' => ['Participante de prueba'],
            ]);

        $this->getJson('/obtener-participantes/99999')->assertNotFound();
    }

    public function test_the_catalogue_query_count_does_not_grow_with_the_number_of_activities(): void
    {
        $actividad = $this->actividad('2026-12-14');
        $usuario = User::factory()->create();
        $actividad->participantes()->create(['id_users' => $usuario->id]);
        $this->actingAs($usuario)->withSession(['_token' => 'fixture-token']);

        DB::enableQueryLog();
        $this->get('/todasactividades')->assertOk();
        $consultas = count(DB::getQueryLog());

        foreach (range(1, 5) as $numero) {
            $otra = Demandada::create($actividad->only(['dia', 'hora', 'id_users', 'id_actividad', 'id_lugar']));
            $otra->participantes()->create(['id_users' => $usuario->id]);
        }

        DB::flushQueryLog();
        $this->get('/todasactividades')->assertOk();
        $this->assertCount($consultas, DB::getQueryLog());
        DB::disableQueryLog();
    }

    public function test_only_the_owner_can_delete_an_activity(): void
    {
        $actividad = $this->actividad('2026-12-14');
        $otroUsuario = User::factory()->create();
        $actividad->participantes()->create(['id_users' => $otroUsuario->id]);

        $ruta = route('eliminar', ['id' => $actividad->id]);

        $this->withSession(['_token' => 'fixture-token'])->delete($ruta, ['_token' => 'fixture-token'])->assertRedirect(route('login'));
        $this->actingAs($otroUsuario)->delete($ruta, ['_token' => 'fixture-token'])->assertNotFound();
        $this->assertModelExists($actividad);
        $this->actingAs($actividad->usuario)->delete($ruta, ['_token' => 'fixture-token'])
            ->assertRedirect('/misactividades')
            ->assertSessionHas('success', 'Actividad eliminada correctamente');
        $this->assertModelMissing($actividad);
        $this->assertDatabaseMissing('participante', ['id_actdemandada' => $actividad->id]);
    }

    public function test_the_profile_validates_the_current_password_and_keeps_password_changes_optional(): void
    {
        $usuario = User::factory()->create();
        $ruta = route('perfil.modificar');

        $this->actingAs($usuario)->withSession(['_token' => 'fixture-token']);
        $this->post($ruta, [
            '_token' => 'fixture-token',
            'nombre' => 'Nombre modificado',
            'current_password' => 'incorrecta',
        ])->assertSessionHasErrors(['current_password' => 'La contraseña actual es incorrecta.']);
        $this->assertNotSame('Nombre modificado', $usuario->fresh()->name);

        $this->from(route('perfil'))->post($ruta, [
            '_token' => 'fixture-token',
            'nombre' => 'Nombre modificado',
            'current_password' => 'password',
        ])->assertRedirect(route('perfil'))->assertSessionHasNoErrors();

        $this->assertSame('Nombre modificado', $usuario->fresh()->name);
        $this->assertTrue(Hash::check('password', $usuario->fresh()->password));
        $usuario->createToken('fixture');

        $this->from(route('perfil'))->post($ruta, [
            '_token' => 'fixture-token',
            'nombre' => 'Nombre modificado',
            'current_password' => 'password',
            'new_password' => 'contrasena-ficticia',
            'new_password_confirmation' => 'contrasena-ficticia',
        ])->assertRedirect(route('perfil'))->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check('contrasena-ficticia', $usuario->fresh()->password));
        $this->assertSame(0, $usuario->tokens()->count());
    }

    public function test_writes_require_the_intended_http_method_and_csrf_token(): void
    {
        $actividad = $this->actividad('2026-12-14');
        $this->actingAs($actividad->usuario);

        foreach (['/reservar', route('unirse', ['id' => $actividad->id]), route('eliminar', ['id' => $actividad->id])] as $uri) {
            $this->get($uri)->assertMethodNotAllowed();
        }

        $this->post('/reservar')->assertStatus(419);
        $this->post(route('unirse', ['id' => $actividad->id]))->assertStatus(419);
        $this->delete(route('eliminar', ['id' => $actividad->id]))->assertStatus(419);

        $this->assertDatabaseCount('actdemandada', 1);
        $this->assertDatabaseCount('participante', 0);
    }

    public function test_public_catalogue_hides_participant_names_from_guests(): void
    {
        $actividad = $this->actividad('2026-12-14');
        $usuario = User::factory()->create(['name' => 'Nombre reservado']);
        $actividad->participantes()->create(['id_users' => $usuario->id]);

        $this->get('/todasactividades')->assertOk()->assertDontSee('Nombre reservado')->assertDontSee('data-participantes-url');
        $this->getJson(route('participantes.json', ['id' => $actividad->id]))->assertUnauthorized();
        $this->get('/nombreParticipantes/id='.$actividad->id)->assertRedirect(route('login'));

        $otroUsuario = User::factory()->create();
        $this->actingAs($otroUsuario)->getJson(route('participantes.json', ['id' => $actividad->id]))->assertNotFound();
        $this->get('/todasactividades')->assertOk()->assertDontSee('data-participantes-url');

        $this->actingAs($actividad->usuario)->getJson(route('participantes.json', ['id' => $actividad->id]))
            ->assertOk()->assertJsonPath('participantes.0', 'Nombre reservado');
        $this->actingAs($usuario)->getJson(route('participantes.json', ['id' => $actividad->id]))
            ->assertOk()->assertJsonPath('participantes.0', 'Nombre reservado');
    }

    public function test_invalid_profile_data_never_flashes_new_password_fields(): void
    {
        $usuario = User::factory()->create();
        $this->actingAs($usuario)->withSession(['_token' => 'fixture-token'])
            ->post(route('perfil.modificar'), [
                '_token' => 'fixture-token',
                'nombre' => 'Perfil de prueba',
                'current_password' => 'incorrecta',
                'new_password' => 'frase-ficticia-de-prueba',
                'new_password_confirmation' => 'frase-ficticia-de-prueba',
            ])->assertSessionHasErrors('current_password')
            ->assertSessionMissing('_old_input.new_password')
            ->assertSessionMissing('_old_input.new_password_confirmation');
    }

    public function test_a_profile_requires_authentication_and_only_displays_the_signed_in_account(): void
    {
        $titular = User::factory()->create(['email' => 'titular@example.test']);
        $otro = User::factory()->create(['email' => 'otra-cuenta@example.test']);

        $this->get(route('perfil'))->assertRedirect(route('login'));
        $this->withSession(['_token' => 'fixture-token'])
            ->post(route('perfil.modificar'), ['_token' => 'fixture-token'])
            ->assertRedirect(route('login'));

        $this->actingAs($titular)->get(route('perfil', ['user_id' => $otro->id]))
            ->assertOk()
            ->assertSee($titular->email)
            ->assertDontSee($otro->email)
            ->assertDontSee($titular->password)
            ->assertDontSee($titular->getRememberToken())
            ->assertHeader('Cache-Control', 'no-store, private');
    }

    public function test_the_owner_can_update_and_clear_the_optional_surname(): void
    {
        $titular = User::factory()->create(['apellidos' => 'Anterior']);
        $ruta = route('perfil.modificar');

        $this->actingAs($titular)->withSession(['_token' => 'fixture-token']);
        $this->post($ruta, [
            '_token' => 'fixture-token',
            'seccion' => 'datos',
            'nombre' => '  Carmen  ',
            'apellidos' => '  García-López  ',
            'current_password' => 'password',
        ])->assertRedirect(route('perfil'))->assertSessionHasNoErrors();

        $this->assertSame('Carmen', $titular->fresh()->name);
        $this->assertSame('García-López', $titular->fresh()->apellidos);

        $this->post($ruta, [
            '_token' => 'fixture-token',
            'seccion' => 'datos',
            'nombre' => 'Carmen',
            'apellidos' => '',
            'current_password' => 'password',
        ])->assertRedirect(route('perfil'))->assertSessionHasNoErrors();

        $this->assertNull($titular->fresh()->apellidos);
    }

    public function test_profile_validation_preserves_existing_data_and_rejects_identity_fields(): void
    {
        $titular = User::factory()->create();
        $otro = User::factory()->create();
        $ruta = route('perfil.modificar');
        $this->actingAs($titular)->withSession(['_token' => 'fixture-token']);
        $base = ['_token' => 'fixture-token', 'seccion' => 'datos', 'current_password' => 'password'];

        $this->post($ruta, $base + ['nombre' => '   ', 'apellidos' => str_repeat('á', 192)])
            ->assertSessionHasErrors(['nombre', 'apellidos']);

        $this->post($ruta, $base + [
            'nombre' => 'Nombre modificado',
            'user_id' => $otro->id,
            'email' => 'otro@example.test',
            'tipo' => 'admin',
        ])->assertSessionHasErrors(['user_id', 'email', 'tipo']);

        $this->assertSame($titular->name, $titular->fresh()->name);
        $this->assertSame($titular->apellidos, $titular->fresh()->apellidos);
        $this->assertSame($titular->email, $titular->fresh()->email);
        $this->assertSame($otro->name, $otro->fresh()->name);
    }

    public function test_changing_only_the_password_preserves_the_profile_details(): void
    {
        $titular = User::factory()->create();
        $datos = $titular->only(['name', 'apellidos', 'email']);
        $ruta = route('perfil.modificar');
        $this->actingAs($titular)->withSession(['_token' => 'fixture-token']);

        $this->post($ruta, [
            '_token' => 'fixture-token', 'seccion' => 'contrasena', 'current_password' => 'password',
        ])->assertSessionHasErrors('new_password');

        $this->post($ruta, [
            '_token' => 'fixture-token',
            'seccion' => 'contrasena',
            'current_password' => 'password',
            'new_password' => 'frase ficticia para perfil',
            'new_password_confirmation' => 'frase ficticia para perfil',
        ])->assertRedirect(route('perfil'))->assertSessionHasNoErrors();

        $this->assertSame($datos, $titular->fresh()->only(['name', 'apellidos', 'email']));
        $this->assertTrue(Hash::check('frase ficticia para perfil', $titular->fresh()->password));
    }

    public function test_the_organizer_can_edit_an_activity_without_changing_its_owner_or_registrations(): void
    {
        $actividad = $this->actividad('14-12-2026');
        $participante = User::factory()->create();
        $actividad->participantes()->create(['id_users' => $participante->id]);
        $lugar = $actividad->lugar;

        $this->actingAs($actividad->usuario)->withSession(['_token' => 'fixture-token'])
            ->get(route('actividades.editar', $actividad))->assertOk()
            ->assertViewHas('seleccion', fn (array $seleccion) => $seleccion['dia'] === '2026-12-14'
                && $seleccion['lugar'] === $lugar->id && $seleccion['municipio'] === $lugar->id_municipio);

        $this->patch(route('actividades.actualizar', $actividad), [
            '_token' => 'fixture-token',
            'dia' => '2026-12-16',
            'hora' => '19:30:45',
            'actividad' => $actividad->id_actividad,
            'lugar' => $lugar->id,
            'municipio' => $lugar->id_municipio,
            'provincia' => $lugar->municipio->id_provincia,
        ])->assertRedirect(route('actividades.propias'))->assertSessionHasNoErrors();

        $this->assertDatabaseHas('actdemandada', [
            'id' => $actividad->id, 'id_users' => $actividad->id_users,
            'dia' => '2026-12-16', 'fecha' => '2026-12-16', 'hora' => '19:30:45',
        ]);
        $this->assertDatabaseHas('participante', ['id_actdemandada' => $actividad->id, 'id_users' => $participante->id]);
    }

    public function test_guests_and_other_users_cannot_edit_or_update_an_activity(): void
    {
        $actividad = $this->actividad('2026-12-14');
        $editar = route('actividades.editar', $actividad);
        $actualizar = route('actividades.actualizar', $actividad);
        $datos = ['_token' => 'fixture-token', 'dia' => '2026-12-16'];

        $this->get($editar)->assertRedirect(route('login'));
        $this->withSession(['_token' => 'fixture-token'])->patch($actualizar, $datos)->assertRedirect(route('login'));

        $this->actingAs(User::factory()->create());
        $this->get($editar)->assertNotFound();
        $this->patch($actualizar, $datos)->assertNotFound();

        $this->assertSame('2026-12-14', $actividad->fresh()->dia);
    }

    public function test_activity_writes_require_a_schedule_and_a_coherent_location(): void
    {
        $actividad = $this->actividad('2026-12-14');
        $provincia = Provincia::create(['nombre' => 'Otra provincia']);
        $otroMunicipio = Municipio::create(['nombre' => 'Otro municipio', 'cp' => '02000', 'id_provincia' => $provincia->id]);
        $base = ['_token' => 'fixture-token', 'actividad' => $actividad->id_actividad, 'lugar' => $actividad->id_lugar];

        $this->actingAs($actividad->usuario)->withSession(['_token' => 'fixture-token']);
        $this->post(route('actividades.guardar'), $base)->assertSessionHasErrors(['dia', 'hora']);
        $this->post(route('actividades.guardar'), $base + ['dia' => '2026-12-17', 'hora' => '25:30'])->assertSessionHasErrors('hora');
        $this->from(route('actividades.editar', $actividad))->patch(
            route('actividades.actualizar', $actividad),
            $base + ['dia' => '2026-12-17', 'hora' => '17:00', 'municipio' => $otroMunicipio->id],
        )->assertRedirect(route('actividades.editar', $actividad))->assertSessionHasErrors('lugar');

        $this->assertDatabaseCount('actdemandada', 1);
        $this->assertSame('2026-12-14', $actividad->fresh()->dia);
    }

    public function test_a_full_activity_queues_and_promotes_registrations_in_order(): void
    {
        Mail::fake();
        $actividad = $this->actividad('2026-12-14');
        $actividad->update(['aforo' => 1]);
        [$primero, $segundo, $tercero] = User::factory(3)->create()->all();
        $join = route('unirse', ['id' => $actividad->id]);
        $cancelar = route('inscripciones.cancelar', $actividad);
        $token = ['_token' => 'fixture-token'];

        $this->withSession($token)->actingAs($primero)->post($join, $token)->assertRedirect('/todasactividades');
        $this->actingAs($segundo)->post($join, $token)->assertSessionHas('success', 'Aforo completo. Estás en la lista de espera.');
        $this->post($join, $token)->assertRedirect('/todasactividades');
        $this->actingAs($tercero)->post($join, $token)->assertRedirect('/todasactividades');
        $this->get(route('usuario.actividades'))->assertOk()->assertSee('En lista de espera');
        $this->getJson(route('participantes.json', ['id' => $actividad->id]))->assertNotFound();

        $this->assertSame([$primero->id], $actividad->confirmados()->pluck('id_users')->all());
        $this->assertSame([$segundo->id, $tercero->id], $actividad->enEspera()->orderBy('id')->pluck('id_users')->all());
        Mail::assertSentCount(1);

        $this->actingAs($primero)->delete($cancelar, $token)->assertRedirect(route('usuario.actividades'));
        $this->delete($cancelar, $token)->assertRedirect(route('usuario.actividades'));
        $this->assertSame([$segundo->id], $actividad->confirmados()->pluck('id_users')->all());
        $this->assertSame([$tercero->id], $actividad->enEspera()->pluck('id_users')->all());
        Mail::assertSentCount(2);

        $this->actingAs($tercero)->delete($cancelar, $token)->assertRedirect(route('usuario.actividades'));
        $this->assertSame([$segundo->id], $actividad->confirmados()->pluck('id_users')->all());
        $this->assertSame(0, $actividad->enEspera()->count());
        Mail::assertSentCount(2);
    }

    public function test_only_the_organizer_manages_participants_and_a_removal_promotes_the_first_waiter(): void
    {
        Mail::fake();
        $actividad = $this->actividad('2026-12-14');
        $actividad->update(['aforo' => 1]);
        [$confirmado, $pendiente] = User::factory(2)->create()->all();
        $gestionar = route('actividades.participantes', $actividad);
        $retirar = route('actividades.participantes.retirar', ['id' => $actividad->id, 'usuarioId' => $confirmado->id]);
        $join = route('unirse', ['id' => $actividad->id]);
        $token = ['_token' => 'fixture-token'];

        $this->withSession($token)->actingAs($confirmado)->post($join, $token);
        $this->actingAs($pendiente)->post($join, $token);
        $this->get($gestionar)->assertNotFound();
        $this->delete($retirar, $token)->assertNotFound();

        $this->actingAs($actividad->usuario)->get($gestionar)
            ->assertOk()->assertSee($confirmado->name)->assertSee($pendiente->name)->assertDontSee($pendiente->email);
        $this->delete($retirar, $token)->assertRedirect($gestionar);
        $this->assertSame([$pendiente->id], $actividad->confirmados()->pluck('id_users')->all());
        $this->assertSame(0, $actividad->enEspera()->count());
    }

    public function test_capacity_changes_promote_waiters_and_cannot_displace_confirmed_participants(): void
    {
        Mail::fake();
        $actividad = $this->actividad('2026-12-14');
        $actividad->update(['aforo' => 1]);
        [$confirmado, $pendiente] = User::factory(2)->create()->all();
        $token = ['_token' => 'fixture-token'];
        $join = route('unirse', ['id' => $actividad->id]);
        $update = route('actividades.actualizar', $actividad);
        $datos = $token + [
            'dia' => '2026-12-14', 'hora' => '10:00',
            'actividad' => $actividad->id_actividad, 'lugar' => $actividad->id_lugar,
        ];

        $this->withSession($token)->actingAs($confirmado)->post($join, $token);
        $this->actingAs($pendiente)->post($join, $token);
        $this->actingAs($actividad->usuario)->patch($update, $datos + ['aforo' => 2])
            ->assertRedirect(route('actividades.propias'))->assertSessionHasNoErrors();

        $this->assertSame(2, $actividad->confirmados()->count());
        $this->assertSame(0, $actividad->enEspera()->count());
        $this->patch($update, $datos + ['aforo' => 1])->assertSessionHasErrors('aforo');
        $this->assertSame(2, $actividad->fresh()->aforo);
        $this->assertSame(2, $actividad->confirmados()->count());
        $this->post(route('actividades.guardar'), $datos + ['aforo' => 0])->assertSessionHasErrors('aforo');
    }

    public function test_the_map_only_contains_distinct_valid_locations_from_the_listed_activities(): void
    {
        $primera = $this->actividad('2026-12-15');
        $primera->lugar->update(['nombre' => 'Pista Norte', 'latitud' => '37.89', 'longitud' => '-4.77']);
        Demandada::create($primera->only(['dia', 'hora', 'id_users', 'id_actividad', 'id_lugar']));
        $invalida = $this->actividad('2026-12-15', '02000');
        $invalida->lugar->update(['latitud' => '91', 'longitud' => 'texto']);
        $otra = $this->actividad('2026-12-16', '03000');
        $otra->lugar->update(['nombre' => 'Pista Sur', 'latitud' => '-33.4', 'longitud' => '-70.6']);

        $this->get('/todasactividades')->assertOk()->assertViewHas('lugaresMapa', fn ($lugares) => $lugares->all() === [
            ['lat' => 37.89, 'lng' => -4.77, 'nombre' => 'Pista Norte'],
            ['lat' => -33.4, 'lng' => -70.6, 'nombre' => 'Pista Sur'],
        ]);

        $this->withSession(['_token' => 'fixture-token'])
            ->post(route('filtro'), ['_token' => 'fixture-token', 'dia' => '2026-12-15'])
            ->assertOk()->assertViewHas('lugaresMapa', fn ($lugares) => $lugares->pluck('nombre')->all() === ['Pista Norte']);
    }

    public function test_the_catalogue_remains_available_when_coordinates_are_missing(): void
    {
        $actividad = $this->actividad('2026-12-15');
        $actividad->lugar->update(['latitud' => '', 'longitud' => '']);

        $this->get('/todasactividades')->assertOk()
            ->assertSee($actividad->actividad->nombre)
            ->assertSee('No hay lugares con coordenadas válidas')
            ->assertDontSee('data-cargar-mapa');
    }

    private function actividad(string $dia, string $cp = '01000'): Demandada
    {
        $usuario = User::factory()->create();
        $provincia = Provincia::create(['nombre' => 'Provincia de prueba']);
        $municipio = Municipio::create(['nombre' => 'Municipio', 'cp' => $cp, 'id_provincia' => $provincia->id]);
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
