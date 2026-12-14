<?php

namespace Tests\Feature;

use App\Mail\UnirseActividad;
use App\Models\User;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Testing\RefreshDatabase;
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

    public function test_the_activity_confirmation_renders_the_existing_mail_view(): void
    {
        $user = new User(['name' => 'Participante de prueba']);

        $message = new UnirseActividad($user, 'Actividad de prueba');

        $message->assertSeeInHtml('Participante de prueba');
        $message->assertSeeInHtml('Actividad de prueba');
    }
}
