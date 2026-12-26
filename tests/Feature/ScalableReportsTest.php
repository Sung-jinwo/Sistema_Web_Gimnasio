<?php

namespace Tests\Feature;

use App\Models\Alumno;
use App\Models\Producto;
use App\Models\User;
use App\Services\ReportPreviewService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ScalableReportsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $user = User::factory()->create();
        $user->assignRole('Administrador');
        $this->actingAs($user);
    }

    public function test_large_snapshot_is_paged_frozen_and_exports_every_row(): void
    {
        $product = Producto::factory()->create(['prod_nombre' => '=1+1']);
        $attributes = $product->getAttributes();
        unset($attributes['id_productos']);
        for ($batch = 0; $batch < 12; $batch++) {
            $rows = [];
            for ($i = 0; $i < 500; $i++) {
                $rows[] = array_replace($attributes, ['prod_nombre' => sprintf('Producto %05d', $batch * 500 + $i), 'prod_codigo' => sprintf('GR%05d', $batch * 500 + $i)]);
            }
            DB::table('productos')->insert($rows);
        }
        $params = ['tipo' => 'productos', 'cargar' => 1, 'columnas' => ['1', '2']];
        $response = $this->get('/reportes?'.http_build_query($params))->assertOk();
        $this->assertCount(15, $response->viewData('rows'));
        $this->assertSame(6001, $response->viewData('totalRegistros'));
        $id = $response->viewData('preview');
        $snapshot = app(ReportPreviewService::class)->obtener($id);
        $this->assertArrayNotHasKey('rows', $snapshot);
        DB::table('productos')->update(['prod_nombre' => 'Modificado después']);
        $page = $this->get('/reportes?'.http_build_query($params + ['preview_id' => $id, 'page' => 2]))->assertOk();
        $this->assertCount(15, $page->viewData('rows'));
        $this->assertNotSame('Modificado después', $page->viewData('rows')[0][0]);
        $export = $this->get('/reportes-vista/'.$id.'/descargar?formato=excel')->assertOk();
        $sheet = IOFactory::load($export->baseResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame(6002, $sheet->getHighestDataRow());
        $this->assertSame('=1+1', (string) $sheet->getCell('A2')->getValue());
        $this->assertNotSame('f', $sheet->getCell('A2')->getDataType());
        $this->getJson('/reportes-vista/'.$id.'/descargar?formato=pdf')->assertUnprocessable();
    }

    public function test_student_pagination_uses_the_same_frozen_snapshot_as_downloads(): void
    {
        Alumno::factory()->count(20)->create(['created_at' => '2026-01-03']);
        $params = ['periodo' => 'anio', 'anio' => 2026, 'alcance' => 'registrados', 'columnas' => ['nombres', 'dni']];
        $first = $this->get('/alumnos-reporte-mensual?'.http_build_query($params))->assertOk();
        $id = $first->viewData('preview');
        DB::table('alumno')->update(['alum_nombre' => 'Alterado']);
        $page = $this->get('/alumnos-reporte-mensual?'.http_build_query($params + ['preview_id' => $id, 'page' => 2]))->assertOk();
        $this->assertSame(20, $page->viewData('registros')->total());
        $this->assertCount(5, $page->viewData('registros'));
        foreach ($page->viewData('registros') as $row) {
            $this->assertNotSame('Alterado', $row['nombres']);
        }
    }

    public function test_student_history_and_transfer_candidates_are_bounded(): void
    {
        $alumno = Alumno::factory()->create();
        for ($i = 0; $i < 35; $i++) {
            \App\Models\Asistencia::create(['fkalum' => $alumno->id_alumno, 'fksede' => $alumno->fksede, 'fkuser' => auth()->id(), 'visi_fecha' => now()->subMinutes($i), 'tipo_ingreso' => 'dni']);
        }
        $r = $this->get('/alumnos/'.$alumno->id_alumno)->assertOk();
        $this->assertCount(15, $r->viewData('asistencias'));
        $this->assertSame(35, $r->viewData('asistencias')->total());
        $this->assertEmpty($r->viewData('alumnosTransferencia'));
    }

    public function test_regular_lists_can_return_only_the_page_fragment(): void
    {
        $r = $this->withHeaders(['X-SIGG-Fragment' => 'page-content'])->get('/alumnos')->assertOk();
        $r->assertSee('id="sigg-page-content"', false)->assertDontSee('<html', false)->assertDontSee('sigg-sidebar-nav', false);
    }

    public function test_header_does_not_load_notification_messages_until_opened(): void
    {
        \App\Models\Notificacion::create(['fkuser' => auth()->id(), 'tipo' => 'pago_pendiente',
            'titulo' => 'Aviso diferido exclusivo', 'mensaje' => 'Detalle privado', 'leida' => false]);
        $this->get('/alumnos')->assertOk()->assertDontSee('Aviso diferido exclusivo');
        $this->getJson('/notificaciones/no-leidas')->assertOk()->assertJsonPath('total', 1)
            ->assertJsonPath('notificaciones.0.titulo', 'Aviso diferido exclusivo');
    }

    public function test_transfer_search_is_limited_and_only_available_to_admin(): void
    {
        $origen = Alumno::factory()->create(['alum_nombre' => 'Origen']);
        Alumno::factory()->count(25)->create(['alum_nombre' => 'Coincidencia']);
        $url = '/alumnos/'.$origen->getKey().'/candidatos-transferencia?q=Coincidencia';
        $this->getJson($url)->assertOk()->assertJsonCount(20);
        $this->getJson('/alumnos/'.$origen->getKey().'/candidatos-transferencia?q=C')->assertUnprocessable();
        $otro = User::factory()->create(['fksede' => $origen->fksede]);
        $otro->assignRole('Local');
        $this->actingAs($otro)->getJson($url)->assertForbidden();
    }

    public function test_month_without_year_preserves_matches_across_years(): void
    {
        $alumno = Alumno::factory()->create();
        $plan = \App\Models\Membresia::factory()->create();
        foreach (['2025-12-10', '2026-12-10', '2026-01-10'] as $fin) {
            \App\Models\MembresiaAlumno::create(['fkalumno' => $alumno->getKey(), 'fkmem' => $plan->getKey(),
                'fecha_inicio' => \Carbon\Carbon::parse($fin)->subMonth()->toDateString(), 'fecha_fin' => $fin, 'precio_vendido' => 100]);
        }
        $params = ['tipo' => 'vencimientos', 'mes' => 12, 'cargar' => 1, 'columnas' => ['2']];
        $this->get('/reportes?'.http_build_query($params))->assertOk()
            ->assertViewHas('rows', [['10/12/2025'], ['10/12/2026']]);
    }
}
