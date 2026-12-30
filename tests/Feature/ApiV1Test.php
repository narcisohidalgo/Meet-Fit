<?php

namespace Tests\Feature;

use App\Models\Actividad;
use App\Models\Demandada;
use App\Models\Lugar;
use App\Models\Municipio;
use App\Models\Provincia;
use App\Models\User;
use App\Notifications\EstadoInscripcionNotification;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Testing\TestResponse;
use Opis\JsonSchema\Errors\ErrorFormatter;
use Opis\JsonSchema\Validator;
use Tests\TestCase;

class ApiV1Test extends TestCase
{
    use RefreshDatabase;

    private object $openapi;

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

    protected function setUp(): void
    {
        parent::setUp();

        $this->openapi = json_decode(file_get_contents(resource_path('openapi/v1.json')), flags: JSON_THROW_ON_ERROR);
    }

    public function test_the_openapi_document_is_served_and_matches_the_versioned_routes(): void
    {
        $this->get(route('api.documentacion'))->assertOk()
            ->assertSee('id="swagger-ui"', false)
            ->assertSee('/api/openapi.json');

        $archivo = $this->get(route('api.openapi'))->assertOk()->assertHeader('Content-Type', 'application/json');
        ob_start();
        try {
            $archivo->baseResponse->sendContent();
            $publicado = json_decode(ob_get_contents(), flags: JSON_THROW_ON_ERROR);
        } finally {
            ob_end_clean();
        }

        $this->assertEquals($this->openapi, $publicado);
        $this->assertStringStartsWith('3.1.', $publicado->openapi);
        $this->assertSame('/api/v1', $publicado->servers[0]->url);

        $documentadas = [];
        foreach ($publicado->paths as $ruta => $operaciones) {
            foreach ($operaciones as $metodo => $operacion) {
                if (isset($operacion->operationId)) {
                    $documentadas[] = strtoupper($metodo).' /api/v1'.$ruta;
                }
            }
        }

        $implementadas = collect(app('router')->getRoutes()->getRoutes())
            ->filter(fn ($ruta) => str_starts_with($ruta->uri(), 'api/v1/'))
            ->flatMap(fn ($ruta) => collect($ruta->methods())->reject(fn ($metodo) => $metodo === 'HEAD')
                ->map(fn ($metodo) => $metodo.' /'.$ruta->uri()))
            ->all();

        $this->assertEqualsCanonicalizing($implementadas, $documentadas);
    }

    public function test_public_search_and_catalogues_expose_only_documented_fields(): void
    {
        $visible = $this->actividad();
        $atributos = $visible->only(['dia', 'hora', 'id_users', 'id_actividad', 'id_lugar']);
        for ($i = 0; $i < 20; $i++) {
            Demandada::create($atributos);
        }
        $oculta = Demandada::create($atributos);
        $oculta->forceFill(['oculta' => true])->save();

        $primera = $this->contrato($this->get('/api/v1/actividades?q=Pista&ignorar=campo'), 'get', '/actividades', 200);
        $primera->assertJsonCount(20, 'data')
            ->assertJsonPath('data.0.fecha', '2026-12-15')
            ->assertJsonPath('data.0.lugar.nombre', 'Pista Norte')
            ->assertJsonPath('data.0.plazas_disponibles', 1)
            ->assertJsonMissingPath('data.0.id_users')
            ->assertJsonMissingPath('data.0.lugar.latitud');
        $siguiente = $primera->json('links.next');
        $this->assertStringContainsString('q=Pista', $siguiente);
        $this->assertStringNotContainsString('ignorar', $siguiente);
        $this->contrato($this->get($siguiente), 'get', '/actividades', 200)
            ->assertJsonCount(1, 'data')->assertJsonPath('links.next', null);
        $this->contrato($this->get('/api/v1/actividades?page=0'), 'get', '/actividades', 422)
            ->assertJsonValidationErrors('page');

        $detalle = '/actividades/{actividadProgramada}';
        $this->contrato($this->get('/api/v1/actividades/'.$visible->id), 'get', $detalle, 200);
        $this->contrato($this->get('/api/v1/actividades/'.$oculta->id), 'get', $detalle, 404);
        $this->contrato($this->get('/api/v1/deportes'), 'get', '/deportes', 200)->assertJsonCount(1, 'data');
        $this->contrato($this->get('/api/v1/lugares?municipio_id='.$visible->lugar->id_municipio), 'get', '/lugares', 200)
            ->assertJsonPath('data.0.id', $visible->id_lugar);
        $this->contrato($this->get('/api/v1/lugares?provincia_id=-1'), 'get', '/lugares', 422);
    }

    public function test_a_private_operation_requires_a_valid_bearer_token_and_its_ability(): void
    {
        $cuenta = User::factory()->create();
        $this->actingAs($cuenta, 'web');
        $this->contrato($this->get('/api/v1/perfil'), 'get', '/perfil', 401)->assertHeader('WWW-Authenticate', 'Bearer');

        $this->autorizar($cuenta, 'inscripciones:leer');
        $this->getJson('/api/user')->assertForbidden()->assertJsonMissingPath('email');
        $this->contrato($this->get('/api/v1/perfil'), 'get', '/perfil', 403);

        $this->autorizar($cuenta, 'perfil:leer');
        $this->getJson('/api/user')->assertOk()->assertJsonPath('email', $cuenta->email);
        $this->contrato($this->get('/api/v1/perfil'), 'get', '/perfil', 200)
            ->assertJsonPath('data.id', $cuenta->id)->assertJsonPath('data.email', $cuenta->email)
            ->assertJsonMissingPath('data.password');

        $cuenta->tokens()->delete();
        $this->app['auth']->forgetGuards();
        $this->contrato($this->get('/api/v1/perfil'), 'get', '/perfil', 401);
        $this->replaceToken($cuenta->createToken('fixture', ['perfil:leer'], now()->subMinute())->plainTextToken);
        $this->contrato($this->get('/api/v1/perfil'), 'get', '/perfil', 401);

        $this->patch('/api/v1/perfil')->assertStatus(405)
            ->assertJsonPath('message', 'Método no permitido.');
    }

    public function test_only_the_organizer_can_update_an_activity_with_a_valid_schedule_and_capacity(): void
    {
        $fixture = $this->actividad();
        $usuario = $fixture->usuario;
        $datos = [
            'dia' => '2026-12-16', 'hora' => '17:00', 'actividad' => $fixture->id_actividad,
            'lugar' => $fixture->id_lugar, 'municipio' => $fixture->lugar->id_municipio, 'aforo' => 2,
        ];

        $this->autorizar($usuario, 'actividades:escribir');
        $this->contrato($this->postJson('/api/v1/actividades', ['id_users' => $usuario->id] + $datos), 'post', '/actividades', 422)
            ->assertJsonValidationErrors('id_users');
        $creada = $this->contrato($this->postJson('/api/v1/actividades', $datos), 'post', '/actividades', 201);
        $actividad = Demandada::findOrFail($creada->json('data.id'));
        $url = '/api/v1/actividades/'.$actividad->id;
        $creada->assertHeader('Location', $url)->assertJsonPath('data.aforo', 2);
        $this->assertSame($usuario->id, $actividad->id_users);

        $detalle = '/actividades/{actividadProgramada}';
        $this->contrato($this->putJson($url, ['hora' => '17:00:45'] + $datos), 'put', $detalle, 200)
            ->assertJsonPath('data.hora', '17:00:45');
        $otra = User::factory()->create();
        $this->autorizar($otra, 'actividades:escribir');
        $this->contrato($this->putJson($url, ['dia' => 'invalido'] + $datos), 'put', $detalle, 404);
        $this->autorizar($usuario, 'actividades:escribir');

        foreach (User::factory(2)->create() as $asistente) {
            $actividad->participantes()->create(['id_users' => $asistente->id]);
        }
        $this->contrato($this->putJson($url, ['aforo' => 1] + $datos), 'put', $detalle, 422)
            ->assertJsonValidationErrors('aforo');
        $this->contrato($this->putJson($url, ['dia' => '17-12-2026', 'aforo' => 3] + $datos), 'put', $detalle, 200)
            ->assertJsonPath('data.fecha', '2026-12-17')->assertJsonPath('data.plazas_disponibles', 1)
            ->assertJsonPath('data.hora', '17:00');
    }

    public function test_inscriptions_are_scoped_to_the_token_and_keep_waiting_order(): void
    {
        Notification::fake();
        $actividad = $this->actividad();
        [$uno, $dos] = User::factory(2)->create()->all();
        $ruta = '/actividades/{actividadProgramada}/inscripcion';
        $url = '/api/v1/actividades/'.$actividad->id.'/inscripcion';

        $this->autorizar($uno, 'inscripciones:escribir');
        $this->contrato($this->putJson($url, ['id_users' => $dos->id]), 'put', $ruta, 200)
            ->assertJsonPath('data.estado', 'confirmada');
        $this->contrato($this->putJson($url), 'put', $ruta, 200)->assertJsonPath('data.estado', 'confirmada');
        $this->assertSame([$uno->id], $actividad->confirmados()->pluck('id_users')->all());

        $this->autorizar($dos, 'inscripciones:escribir', 'inscripciones:leer');
        $this->contrato($this->putJson($url), 'put', $ruta, 200)->assertJsonPath('data.estado', 'en_espera');
        $this->contrato($this->get('/api/v1/inscripciones'), 'get', '/inscripciones', 200)
            ->assertJsonCount(1, 'data')->assertJsonPath('data.0.estado', 'en_espera');
        Notification::assertSentTimes(EstadoInscripcionNotification::class, 2);

        $this->autorizar($uno, 'inscripciones:escribir');
        $this->contrato($this->deleteJson($url), 'delete', $ruta, 204);
        $this->contrato($this->deleteJson($url), 'delete', $ruta, 204);
        $this->assertSame([$dos->id], $actividad->confirmados()->pluck('id_users')->all());

        $actividad->forceFill(['oculta' => true])->save();
        $this->contrato($this->putJson($url), 'put', $ruta, 404);
        $this->autorizar($dos, 'inscripciones:escribir');
        $this->contrato($this->deleteJson($url), 'delete', $ruta, 204);
        $this->assertSame(0, $actividad->participantes()->count());
        Notification::assertSentTimes(EstadoInscripcionNotification::class, 3);
    }

    public function test_the_rate_limit_returns_the_documented_json_error(): void
    {
        for ($i = 0; $i < 60; $i++) {
            $this->get('/api/v1/deportes')->assertOk();
        }

        $this->contrato($this->get('/api/v1/deportes'), 'get', '/deportes', 429)
            ->assertHeader('Retry-After');
    }

    public function test_private_responses_are_not_shared_across_origins_or_authenticated_from_the_url(): void
    {
        $cuenta = User::factory()->create();
        $token = $cuenta->createToken('fixture', ['perfil:leer'])->plainTextToken;

        $this->getJson('/api/v1/perfil?'.http_build_query(['token' => $token]))
            ->assertUnauthorized()
            ->assertHeader('WWW-Authenticate', 'Bearer');

        $this->call('OPTIONS', '/api/v1/perfil', [], [], [], [
            'HTTP_ORIGIN' => 'https://otro.example.test',
            'HTTP_ACCESS_CONTROL_REQUEST_METHOD' => 'GET',
            'HTTP_ACCESS_CONTROL_REQUEST_HEADERS' => 'Authorization',
        ])->assertHeaderMissing('Access-Control-Allow-Origin')
            ->assertHeaderMissing('Access-Control-Allow-Credentials');

        $this->withToken($token)->getJson('/api/v1/perfil', ['Origin' => 'https://otro.example.test'])
            ->assertOk()
            ->assertHeader('Cache-Control', 'no-store, private')
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    private function autorizar(User $usuario, string ...$permisos): void
    {
        $this->replaceToken($usuario->createToken('fixture', $permisos)->plainTextToken);
    }

    private function replaceToken(string $token): void
    {
        $this->app['auth']->forgetGuards();
        $this->withToken($token);
    }

    private function contrato(TestResponse $respuesta, string $metodo, string $ruta, int $estado): TestResponse
    {
        $respuesta->assertStatus($estado);
        $op = $this->openapi->paths->{$ruta}->{$metodo}->responses->{$estado};
        if (isset($op->{'$ref'})) {
            $op = $this->openapi->components->responses->{basename($op->{'$ref'})};
        }
        if ($estado === 204) {
            $respuesta->assertNoContent();

            return $respuesta;
        }

        $respuesta->assertHeader('Content-Type', 'application/json');
        $esquema = (object) ([
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'components' => $this->openapi->components,
        ] + (array) $op->content->{'application/json'}->schema);
        $datos = json_decode($respuesta->getContent(), flags: JSON_THROW_ON_ERROR);
        $resultado = (new Validator)->validate($datos, $esquema);

        $this->assertTrue($resultado->isValid(), $resultado->isValid()
            ? ''
            : json_encode((new ErrorFormatter)->format($resultado->error()), JSON_UNESCAPED_UNICODE));

        return $respuesta;
    }

    private function actividad(): Demandada
    {
        $provincia = Provincia::create(['nombre' => 'Provincia de prueba']);
        $municipio = Municipio::create(['nombre' => 'Municipio', 'cp' => '01000', 'id_provincia' => $provincia->id]);
        $lugar = Lugar::create([
            'nombre' => 'Pista Norte', 'latitud' => '37.89', 'longitud' => '-4.77', 'tipo' => 'Pista', 'id_municipio' => $municipio->id,
        ]);

        return Demandada::create([
            'dia' => '15-12-2026',
            'hora' => '10:00',
            'id_users' => User::factory()->create()->id,
            'id_actividad' => Actividad::create(['nombre' => 'Deporte de prueba', 'tipo' => 'Equipo'])->id,
            'id_lugar' => $lugar->id,
            'aforo' => 1,
        ]);
    }
}
