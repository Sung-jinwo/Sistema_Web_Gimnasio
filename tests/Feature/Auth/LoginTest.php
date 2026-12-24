<?php

namespace Tests\Feature\Auth;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_page_is_accessible(): void
    {
        $response = $this->get('/login');

        $response->assertStatus(200);
        $response->assertSee('Iniciar Sesión');
    }

    public function test_login_assets_use_https_behind_a_proxy(): void
    {
        $response = $this->withHeaders(['X-Forwarded-Proto' => 'https'])->get('/login');

        $response->assertOk();
        $response->assertSee('https://localhost/icon/icongym.png', false);
    }

    public function test_user_can_login_with_correct_credentials(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password123',
        ]);

        $response->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_user_cannot_login_with_incorrect_password(): void
    {
        $user = User::factory()->create([
            'password' => bcrypt('password123'),
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'wrongpassword',
        ]);

        $response->assertSessionHasErrors();
        $this->assertGuest();
    }

    public function test_user_can_logout(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user);

        $response = $this->post('/logout');

        $response->assertRedirect('/login');
        $this->assertGuest();
    }

    public function test_get_logout_never_throws_405_nor_logs_out(): void
    {
        $this->get('/logout')->assertRedirect('/login');

        $user = User::factory()->create();
        $this->actingAs($user)->get('/logout')->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_authenticated_user_is_redirected_from_login(): void
    {
        $user = User::factory()->create();

        $response = $this->actingAs($user)->get('/login');

        $response->assertRedirect('/');
    }

    public function test_login_has_rate_limiting(): void
    {
        $user = User::factory()->create();

        for ($i = 0; $i < 6; $i++) {
            $response = $this->post('/login', [
                'email' => $user->email,
                'password' => 'wrongpassword',
            ]);
        }

        $response->assertStatus(429);
    }

    public function test_expired_login_returns_to_a_fresh_form_and_preserves_only_email(): void
    {
        // Activa la comprobación CSRF real, omitida normalmente durante los tests.
        $this->app['env'] = 'local';
        $user = User::factory()->create(['password' => bcrypt('password123')]);

        $this->post('/login', [
            '_token' => 'token-anterior',
            'email' => $user->email,
            'password' => 'password123',
            'remember' => 'on',
        ])->assertRedirect('/login')
            ->assertSessionHas('error', 'Tu sesión expiró. Vuelve a ingresar.')
            ->assertSessionHas('_old_input', ['email' => $user->email]);

        $this->assertGuest();
        $this->get('/login')->assertOk()->assertSee('Tu sesión expiró. Vuelve a ingresar.');

        $this->post('/login', [
            '_token' => session()->token(),
            'email' => $user->email,
            'password' => 'password123',
        ])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
    }

    public function test_expired_json_request_keeps_419_without_redirect_or_flashing_credentials(): void
    {
        $this->app['env'] = 'local';

        $this->postJson('/login', ['_token' => 'token-anterior', 'password' => 'secreto'])
            ->assertStatus(419)
            ->assertSessionMissing('_old_input');
        $this->assertGuest();
    }

    public function test_expired_non_login_form_does_not_preserve_its_data(): void
    {
        $this->app['env'] = 'local';

        $this->post('/logout', ['_token' => 'token-anterior', 'email' => 'otro@example.com'])
            ->assertRedirect('/login')
            ->assertSessionHas('_old_input', []);
    }
}
