<?php

namespace Tests\Feature;

use App\Enums\AvisoInscripcion;
use App\Models\User;
use App\Notifications\EstadoInscripcionNotification;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Password;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

class FrameworkCompatibilityTest extends TestCase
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

    public function test_a_guest_can_open_the_login_form_and_is_redirected_from_home(): void
    {
        $this->get('/index')->assertOk();
        $this->get('/login')->assertOk();
        $this->get('/home')->assertRedirect(route('login'));
    }

    public function test_forms_render_after_validation_rejects_non_text_values(): void
    {
        $datos = array_fill_keys(['email', 'name', 'nombre', 'apellidos'], ['valor']);
        foreach (['/login', '/register', '/password/reset', '/password/reset/fixture'] as $ruta) {
            $this->withSession(['_old_input' => $datos])->get($ruta)->assertOk();
        }

        $this->actingAs(User::factory()->create())->withSession(['_old_input' => $datos])
            ->get('/perfil')->assertOk();
    }

    public function test_a_user_can_log_in_with_the_web_guard(): void
    {
        $user = User::factory()->create();

        $credentials = [
            'email' => $user->email,
            'password' => 'password',
        ];

        $this->post('/login', $credentials)->assertStatus(419);

        $token = csrf_token();

        $this->withSession(['_token' => $token])
            ->post('/login', $credentials + ['_token' => $token])
            ->assertRedirect('/home');

        $this->assertAuthenticatedAs($user, 'web');
    }

    public function test_the_api_requires_and_accepts_a_sanctum_token(): void
    {
        $user = User::factory()->create();

        $this->getJson('/api/user')->assertUnauthorized();

        $this->withToken($user->createToken('test')->plainTextToken)
            ->getJson('/api/user')
            ->assertOk()
            ->assertJsonPath('id', $user->id);
    }

    public function test_the_activity_email_renders_both_formats_and_escapes_html(): void
    {
        $usuario = new User(['name' => 'Participante <b>de prueba</b>']);
        $mensaje = (new EstadoInscripcionNotification(AvisoInscripcion::Confirmada, 'Actividad & deporte'))->toMail($usuario);
        $html = view($mensaje->view['html'], $mensaje->viewData)->render();
        $texto = view($mensaje->view['text'], $mensaje->viewData)->render();

        $this->assertSame('Plaza confirmada · Meet&Fit', $mensaje->subject);
        $this->assertStringContainsString('Participante &lt;b&gt;de prueba&lt;/b&gt;', $html);
        $this->assertStringContainsString('Actividad &amp; deporte', $html);
        $this->assertStringContainsString('Actividad & deporte', $texto);
        $this->assertStringContainsString('/actividades_usuario', $texto);
    }

    public function test_registration_enforces_the_password_policy_and_only_assigns_public_fields(): void
    {
        $datos = [
            '_token' => 'fixture-token',
            'name' => 'Cuenta de prueba',
            'email' => 'registro@example.test',
            'tipo' => 'administrador',
            'es_administrador' => true,
        ];

        $this->withSession(['_token' => 'fixture-token'])->post('/register', $datos + [
            'password' => 'corta',
            'password_confirmation' => 'corta',
        ])->assertSessionHasErrors('password');

        $this->assertDatabaseMissing('users', ['email' => $datos['email']]);

        $this->post('/register', $datos + [
            'password' => 'una frase ficticia larga',
            'password_confirmation' => 'una frase ficticia larga',
        ])->assertRedirect('/home');

        $usuario = User::where('email', $datos['email'])->sole();
        $this->assertAuthenticatedAs($usuario);
        $this->assertNull($usuario->apellidos);
        $this->assertNull($usuario->tipo);
        $this->assertFalse($usuario->es_administrador);
        $this->assertTrue(Hash::check('una frase ficticia larga', $usuario->password));
    }

    public function test_registration_validates_and_persists_the_optional_surname_for_the_owner(): void
    {
        $datos = [
            '_token' => 'fixture-token',
            'name' => 'Carmen',
            'email' => 'carmen@example.test',
            'password' => 'una frase ficticia larga',
            'password_confirmation' => 'una frase ficticia larga',
        ];
        $this->withSession(['_token' => 'fixture-token']);
        foreach ([['valor'], str_repeat('á', 192)] as $invalido) {
            $this->post('/register', $datos + ['apellidos' => $invalido])->assertSessionHasErrors('apellidos');
        }
        $this->post('/register', $datos + ['apellidos' => '  Ríos Gil  '])->assertRedirect('/home');
        $this->assertDatabaseHas('users', ['email' => $datos['email'], 'apellidos' => 'Ríos Gil']);
        $this->get('/perfil')->assertOk()->assertSee('value="Ríos Gil"', false);
    }

    public function test_spanish_credentials_validation_and_generic_recovery_errors(): void
    {
        $usuario = User::factory()->create();
        $token = ['_token' => 'fixture-token'];
        $this->withSession($token);
        $datos = $token + ['email' => $usuario->email, 'password' => 'corta'];
        $this->post('/login', $datos)->assertSessionHasErrors(['email' => 'El correo o la contraseña son incorrectos.']);
        $this->post('/register', $datos + ['name' => 'Prueba', 'password_confirmation' => 'corta'])
            ->assertSessionHasErrors([
                'email' => 'Este correo electrónico ya está registrado.',
                'password' => 'El campo contraseña debe tener al menos 12 caracteres.',
            ]);
        $clave = ['password' => 'una frase ficticia larga', 'token' => 'invalido'];
        $this->post('/password/reset', $clave + $datos + ['password_confirmation' => 'otra frase ficticia'])
            ->assertSessionHasErrors(['password' => 'La confirmación de la contraseña no coincide.']);
        foreach ([$usuario->email, 'inexistente@example.test'] as $correo) {
            $this->post('/password/reset', $token + $clave + [
                'email' => $correo, 'password_confirmation' => $clave['password'],
            ])->assertSessionHasErrors(['email' => 'El correo o el enlace de recuperación no son válidos. Solicita un nuevo enlace.']);
        }

        $this->actingAs($usuario)->post('/perfil/modificar', $token + [
            'seccion' => 'contrasena', 'current_password' => 'password',
            'new_password' => $clave['password'], 'new_password_confirmation' => 'otra frase ficticia',
        ])->assertSessionHasErrors(['new_password' => 'La confirmación de la contraseña no coincide.']);
    }

    public function test_recovery_displays_the_same_feedback_for_any_email(): void
    {
        Notification::fake();
        $usuario = User::factory()->create();
        $feedback = 'Si existe una cuenta con ese correo, recibirás instrucciones para restablecer la contraseña.';

        $this->withSession(['_token' => 'fixture-token'])
            ->post('/password/email', ['_token' => 'fixture-token', 'email' => 'sin-cuenta@example.test'])
            ->assertSessionHas('status', $feedback);
        Notification::assertNothingSent();

        $this->post('/password/email', ['_token' => 'fixture-token', 'email' => $usuario->email])
            ->assertSessionHas('status', $feedback);

        Notification::assertSentTo($usuario, ResetPassword::class, function ($notification, $channels) use ($usuario) {
            $host = parse_url(config('app.url'), PHP_URL_HOST);

            $mensaje = $notification->toMail($usuario);

            return parse_url($mensaje->actionUrl, PHP_URL_HOST) === $host
                && $mensaje->subject === 'Restablece tu contraseña · Meet&Fit'
                && $channels === ['mail'];
        });
    }

    public function test_production_recovery_disables_local_and_logging_mailers(): void
    {
        $usuario = User::factory()->create();
        $this->app->instance('env', 'production');
        Notification::fake();

        foreach (['log', 'array', 'mailpit', 'failover'] as $transporte) {
            config(['mail.default' => $transporte]);
            $this->withSession(['_token' => 'fixture-token'])
                ->post('/password/email', ['_token' => 'fixture-token', 'email' => $usuario->email])
                ->assertSessionHas('status');
        }

        Notification::assertNothingSent();
        $this->assertDatabaseMissing('password_reset_tokens', ['email' => $usuario->email]);
    }

    public function test_recovery_keeps_the_same_feedback_when_the_transport_fails(): void
    {
        $usuario = User::factory()->create();
        Mail::mailer('array')->setSymfonyTransport(new class extends AbstractTransport
        {
            protected function doSend(SentMessage $message): void
            {
                throw new TransportException('Fallo de prueba');
            }

            public function __toString(): string
            {
                return 'fallo-prueba';
            }
        });

        $feedback = 'Si existe una cuenta con ese correo, recibirás instrucciones para restablecer la contraseña.';
        $this->withSession(['_token' => 'fixture-token']);
        foreach ([$usuario->email, 'sin-cuenta@example.test'] as $correo) {
            $this->post('/password/email', ['_token' => 'fixture-token', 'email' => $correo])
                ->assertRedirect()
                ->assertSessionHas('status', $feedback);
        }
    }

    public function test_a_password_reset_consumes_its_token_and_revokes_api_credentials(): void
    {
        $usuario = User::factory()->create();
        $usuario->createToken('fixture');
        $reset = Password::broker()->createToken($usuario);
        $datos = [
            '_token' => 'fixture-token',
            'email' => $usuario->email,
            'password' => 'otra frase ficticia larga',
            'password_confirmation' => 'otra frase ficticia larga',
        ];

        $this->withSession(['_token' => 'fixture-token'])
            ->post('/password/reset', $datos + ['token' => 'token-no-emitido'])
            ->assertSessionHasErrors('email');

        $this->assertSame(1, $usuario->tokens()->count());
        $this->post('/password/reset', $datos + ['token' => $reset])
            ->assertRedirect('/home')
            ->assertSessionHasNoErrors();

        $this->assertTrue(Hash::check($datos['password'], $usuario->fresh()->password));
        $this->assertSame(0, $usuario->tokens()->count());
        $this->assertFalse(Password::broker()->tokenExists($usuario, $reset));
        $this->assertAuthenticatedAs($usuario);
    }

    public function test_the_api_declines_web_sessions_and_expired_tokens(): void
    {
        $usuario = User::factory()->create();
        $token = $usuario->createToken('fixture', ['*'], now()->subMinute())->plainTextToken;

        $this->actingAs($usuario, 'web')->getJson('/api/user')->assertUnauthorized();
        $this->withToken($token)->getJson('/api/user')->assertUnauthorized();
    }

    public function test_a_session_with_the_previous_password_is_signed_out(): void
    {
        $usuario = User::factory()->create();
        $anterior = $usuario->getAuthPassword();
        $usuario->cambiarContrasena('frase nueva para la prueba');

        $this->actingAs($usuario, 'web')->withSession(['password_hash_web' => $anterior])
            ->get('/perfil')->assertRedirect('/login');

        $this->assertGuest('web');
    }

    public function test_security_headers_and_diagnostics_removal(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertHeader('X-Content-Type-Options', 'nosniff')
            ->assertHeader('X-Frame-Options', 'DENY')
            ->assertHeader('Content-Security-Policy', "frame-ancestors 'none'; base-uri 'self'; form-action 'self'; object-src 'none'");
        $this->get('/act')->assertNotFound();
        $this->get('/prueba')->assertNotFound();
        $this->getJson('/api/user', ['Origin' => 'https://otro.example.test'])
            ->assertUnauthorized()
            ->assertHeaderMissing('Access-Control-Allow-Origin');
    }

    public function test_login_limits_repeated_failed_attempts(): void
    {
        $usuario = User::factory()->create();

        $this->withSession(['_token' => 'fixture-token']);
        foreach (range(1, 5) as $intento) {
            $this->post('/login', [
                '_token' => 'fixture-token',
                'email' => $usuario->email,
                'password' => 'incorrecta',
            ])->assertSessionHasErrors('email');
        }

        $this->post('/login', [
            '_token' => 'fixture-token',
            'email' => $usuario->email,
            'password' => 'password',
        ])->assertSessionHasErrors('email');
        $this->assertGuest('web');
    }
}
