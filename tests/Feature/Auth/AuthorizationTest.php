<?php

namespace Tests\Feature\Auth;

use App\Models\Sede;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthorizationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    public function test_admin_can_access_all_modules(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $this->actingAs($admin);

        $sede = Sede::factory()->create();
        \App\Models\Venta::factory()->create([
            'fksede' => $sede->id_sede, 'estado_venta' => 'completado', 'venta_total' => 200,
        ]);
        $alumno = \App\Models\Alumno::factory()->create(['fksede' => $sede->id_sede]);
        $plan = \App\Models\Membresia::factory()->create(['mem_duracion' => 30]);
        \App\Models\MembresiaAlumno::create([
            'fkalumno' => $alumno->id_alumno, 'fkmem' => $plan->id_mem,
            'fecha_inicio' => today()->subDays(2)->format('Y-m-d'),
            'fecha_fin' => today()->addDays(28)->format('Y-m-d'),
            'precio_vendido' => $plan->mem_precio, 'estado' => 'activa',
        ]);

        $this->get('/dashboard')->assertOk()
            ->assertSee('Ingresos vs Gastos')
            ->assertSee('Membresías por estado')
            ->assertSee('Ventas por sede')
            ->assertSee('data-grafico', false);
        $this->get('/alumnos')->assertStatus(200);
        $this->get('/membresias')->assertStatus(200);
        $this->get('/productos')->assertStatus(200);
        $this->get('/ventas')->assertStatus(200);
        $this->get('/cobranza')->assertStatus(200);
        $this->get('/pagos')->assertRedirect('/cobranza');
        $this->get('/gastos')->assertStatus(200);
        $this->get('/caja')->assertStatus(200);
        $this->get('/comisiones')->assertStatus(200);
        $this->get('/reportes')->assertStatus(200);
        $this->get('/usuarios')->assertStatus(200);
        $this->get('/sedes')->assertStatus(200);
        $this->get('/auditoria')->assertStatus(200);
    }

    public function test_dashboard_chart_configuration_is_valid_json(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');

        $sede = Sede::factory()->create();
        \App\Models\Venta::factory()->create([
            'fksede' => $sede->id_sede,
            'estado_venta' => 'completado',
            'venta_total' => 200,
        ]);

        $html = $this->actingAs($admin)
            ->get('/dashboard')
            ->assertOk()
            ->getContent();

        $document = new \DOMDocument();
        @$document->loadHTML($html);
        $canvases = (new \DOMXPath($document))->query('//canvas[@data-grafico]');

        $this->assertNotEmpty($canvases);

        foreach ($canvases as $canvas) {
            $config = json_decode($canvas->getAttribute('data-grafico'), true);

            $this->assertIsArray($config, json_last_error_msg());
            $this->assertArrayHasKey('type', $config);
            $this->assertArrayHasKey('data', $config);
        }
    }

    public function test_local_user_can_access_allowed_modules(): void
    {
        $sede = Sede::factory()->create();
        $local = User::factory()->create(['fksede' => $sede->id_sede]);
        $local->assignRole('Local');

        $this->actingAs($local);

        $this->get('/alumnos')->assertStatus(200);
        $this->get('/membresias')->assertStatus(200);
        $this->get('/productos')->assertStatus(200);
        $this->get('/ventas')->assertStatus(200);
        $this->get('/cobranza')->assertStatus(200);
        $this->get('/pagos')->assertRedirect('/cobranza');
        $this->get('/gastos')->assertStatus(200);
        $this->get('/caja')->assertStatus(200);
    }

    public function test_local_user_cannot_access_admin_modules(): void
    {
        $sede = Sede::factory()->create();
        $local = User::factory()->create(['fksede' => $sede->id_sede]);
        $local->assignRole('Local');

        $this->actingAs($local);

        $this->get('/usuarios')->assertStatus(403);
        $this->get('/sedes')->assertStatus(403);
        $this->get('/auditoria')->assertStatus(403);
        $this->get('/comisiones')->assertStatus(403);
        $this->get('/reportes')->assertStatus(403);
        $this->get('/reportes/ventas')->assertStatus(403);
    }

    public function test_redes_user_can_access_student_modules(): void
    {
        $sede = Sede::factory()->create();
        $redes = User::factory()->create(['fksede' => $sede->id_sede]);
        $redes->assignRole('Redes');

        $this->actingAs($redes);

        $this->get('/alumnos')->assertStatus(200);
        $this->get('/membresias')->assertStatus(200);
        $this->get('/productos')->assertStatus(200);
        $this->get('/seguimiento')->assertStatus(200);
        $this->get('/ventas')->assertStatus(200);
        $this->get('/cobranza')->assertStatus(200);
        $this->get('/caja')->assertStatus(200);
        $this->get(route('comisiones.mis-comisiones'))->assertStatus(200);
    }

    public function test_redes_user_cannot_access_commercial_modules(): void
    {
        $sede = Sede::factory()->create();
        $redes = User::factory()->create(['fksede' => $sede->id_sede]);
        $redes->assignRole('Redes');

        $this->actingAs($redes);

        $this->get('/gastos')->assertStatus(403);
        $this->get('/comisiones')->assertStatus(403);
        $this->get('/reportes')->assertStatus(403);
    }

    public function test_unauthenticated_user_is_redirected_to_login(): void
    {
        $this->get('/alumnos')->assertRedirect('/login');
        $this->get('/ventas')->assertRedirect('/login');
        $this->get('/usuarios')->assertRedirect('/login');
    }

    public function test_public_attendance_page_is_accessible_without_auth(): void
    {
        $this->get('/asistencia')->assertStatus(200);
    }

    public function test_admin_can_load_and_update_user_from_modal(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $usuario = User::factory()->create();
        $usuario->assignRole('Local');

        $this->actingAs($admin)->getJson(route('usuarios.edit', $usuario))
            ->assertOk()->assertJsonPath('data.id', $usuario->id);

        $this->put(route('usuarios.update', $usuario), [
            'name' => 'Usuario Actualizado',
            'email' => $usuario->email,
            'password' => '',
            'role' => 'Local',
            'fksede' => $usuario->fksede,
            'telefono' => '999888777',
        ])->assertRedirect(route('usuarios.index'));

        $this->assertDatabaseHas('users', ['id' => $usuario->id, 'name' => 'Usuario Actualizado']);
    }
}
