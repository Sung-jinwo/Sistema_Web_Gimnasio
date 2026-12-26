<?php

namespace Tests\Feature\Auth;

use App\Models\Alumno;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleInterfaceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
    }

    public function test_listados_y_fichas_respetan_la_misma_sede_para_los_tres_roles(): void
    {
        $sede = Sede::factory()->create();
        $otra = Sede::factory()->create();
        $propio = Alumno::factory()->create(['fksede' => $sede->id_sede]);
        $ajeno = Alumno::factory()->create(['fksede' => $otra->id_sede]);

        foreach (['Local', 'Redes', 'Asistencia'] as $rol) {
            $usuario = User::factory()->create(['fksede' => $sede->id_sede]);
            $usuario->assignRole($rol);
            $this->actingAs($usuario)->get('/alumnos')->assertOk()
                ->assertViewHas('alumnos', fn ($alumnos) => $alumnos->pluck('id_alumno')->all() === [$propio->id_alumno]);
            $this->get('/alumnos?sede='.$otra->id_sede)->assertOk()
                ->assertViewHas('alumnos', fn ($alumnos) => $alumnos->isEmpty());
            $this->getJson('/alumnos/'.$propio->id_alumno)->assertOk();
            $this->getJson('/alumnos/'.$ajeno->id_alumno)->assertForbidden();
        }
    }

    public function test_asistencia_no_recibe_datos_comerciales_en_la_ficha_json(): void
    {
        $usuario = User::factory()->create();
        $usuario->assignRole('Asistencia');
        $alumno = Alumno::factory()->create(['fksede' => $usuario->fksede]);

        $this->actingAs($usuario)->getJson('/alumnos/'.$alumno->id_alumno)->assertOk()
            ->assertJsonStructure(['alumno', 'asistencias'])
            ->assertJsonMissingPath('pagos')
            ->assertJsonMissingPath('membresias')
            ->assertJsonMissingPath('vigencias')
            ->assertJsonMissingPath('alumno.ventas')
            ->assertJsonMissingPath('alumno.membresias_alumno');
    }

    public function test_asistencia_solo_ve_informacion_y_asistencias_en_la_ficha(): void
    {
        $usuario = User::factory()->create();
        $usuario->assignRole('Asistencia');
        $alumno = Alumno::factory()->create(['fksede' => $usuario->fksede]);

        $this->actingAs($usuario)->get('/alumnos/'.$alumno->id_alumno)->assertOk()
            ->assertSee('Información Personal')
            ->assertDontSee('Visualizar boleta')
            ->assertDontSee('Visualizar contrato')
            ->assertDontSee('Historial de Pago')
            ->assertDontSee('Historial de Membresía')
            ->assertDontSee('Congelar membresía')
            ->assertDontSee('Vista previa del documento');
        $this->get('/alumnos/'.$alumno->id_alumno.'/boleta')->assertForbidden();
        $this->get('/alumnos/'.$alumno->id_alumno.'/contrato')->assertForbidden();
    }

    public function test_menu_incluye_los_modulos_de_consulta_autorizados(): void
    {
        foreach (['Local', 'Redes', 'Asistencia'] as $rol) {
            $usuario = User::factory()->create();
            $usuario->assignRole($rol);
            $html = $this->actingAs($usuario)->get('/')->assertOk()->getContent();
            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$html);
            $xpath = new \DOMXPath($dom);

            foreach (['alumnos.index', 'asistencias.index'] as $ruta) {
                $this->assertSame(1, $xpath->query('//aside//a[@href="'.route($ruta).'"]')->length, $rol.' debe encontrar '.$ruta.' en el menú.');
            }
            foreach (['usuarios.index', 'sedes.index', 'auditoria.index', 'reportes.index'] as $ruta) {
                $this->assertSame(0, $xpath->query('//aside//a[@href="'.route($ruta).'"]')->length);
            }
        }
    }

    public function test_un_usuario_sin_sede_no_recibe_el_listado_general(): void
    {
        Alumno::factory()->create();
        $usuario = User::factory()->create(['fksede' => null]);
        $usuario->assignRole('Local');

        $this->actingAs($usuario)->get('/alumnos')->assertOk()
            ->assertViewHas('alumnos', fn ($alumnos) => $alumnos->isEmpty());
    }

    public function test_operadores_no_pueden_registrar_alumnos_en_otra_sede(): void
    {
        $otra = Sede::factory()->create();
        foreach (['Local', 'Redes'] as $rol) {
            $usuario = User::factory()->create();
            $usuario->assignRole($rol);
            $datos = Alumno::factory()->make(['fksede' => $otra->id_sede, 'fecha_nac' => '1990-01-01'])->toArray();
            $this->actingAs($usuario)->postJson('/alumnos', $datos)
                ->assertUnprocessable()->assertJsonValidationErrors('fksede');
            $this->assertDatabaseMissing('alumno', ['alum_numDoc' => $datos['alum_numDoc']]);
        }
    }

    public function test_formularios_de_alumnos_solo_ofrecen_sedes_autorizadas(): void
    {
        Sede::factory()->create();
        foreach (['Local', 'Redes'] as $rol) {
            $usuario = User::factory()->create();
            $usuario->assignRole($rol);
            $this->actingAs($usuario)->get('/alumnos')->assertOk()
                ->assertViewHas('sedes', fn ($sedes) => $sedes->pluck('id_sede')->all() === [$usuario->fksede]);
        }
    }

    public function test_asistencia_no_puede_enviar_formularios_de_alumnos_aunque_falten_campos(): void
    {
        $usuario = User::factory()->create();
        $usuario->assignRole('Asistencia');
        $alumno = Alumno::factory()->create(['fksede' => $usuario->fksede]);
        $this->actingAs($usuario)->postJson('/alumnos', [])->assertForbidden();
        $this->patchJson('/alumnos/'.$alumno->id_alumno, [])->assertForbidden();
    }

    public function test_filtro_de_inactivos_respeta_estado_y_sede(): void
    {
        $usuario = User::factory()->create();
        $usuario->assignRole('Local');
        $inactivo = Alumno::factory()->create(['fksede' => $usuario->fksede, 'alum_estado' => false]);
        Alumno::factory()->create(['fksede' => $usuario->fksede, 'alum_estado' => true]);
        Alumno::factory()->create(['alum_estado' => false]);

        $this->actingAs($usuario)->get('/alumnos?estado=0')->assertOk()
            ->assertViewHas('alumnos', fn ($alumnos) => $alumnos->pluck('id_alumno')->all() === [$inactivo->id_alumno]);
    }

    public function test_buscador_de_ventas_no_revela_alumnos_de_otra_sede(): void
    {
        $sede = Sede::factory()->create();
        $propio = Alumno::factory()->create(['fksede' => $sede->id_sede, 'alum_numDoc' => '90112233']);
        Alumno::factory()->create(['alum_numDoc' => '90114455']);

        foreach (['Local', 'Redes'] as $rol) {
            $usuario = User::factory()->create(['fksede' => $sede->id_sede]);
            $usuario->assignRole($rol);
            $this->actingAs($usuario)->getJson('/ventas/alumnos/buscar?q=901')->assertOk()
                ->assertJsonCount(1)->assertJsonPath('0.id_alumno', $propio->id_alumno);
        }
    }
}
