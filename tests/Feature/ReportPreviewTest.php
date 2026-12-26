<?php

namespace Tests\Feature;

use App\Models\Producto;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use PhpOffice\PhpSpreadsheet\IOFactory;
use Tests\TestCase;

class ReportPreviewTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $admin = User::factory()->create();
        $admin->assignRole('Administrador');
        $this->actingAs($admin);
    }

    public function test_every_type_exposes_its_columns_without_loading_results(): void
    {
        foreach (['ventas', 'membresias', 'productos', 'comisiones', 'gastos', 'caja', 'eventos', 'vencimientos'] as $tipo) {
            $this->get('/reportes?tipo='.$tipo)->assertOk()->assertViewHas('preview', null)->assertViewHas('campos', fn ($columns) => count($columns) > 0);
            $this->get('/reportes?'.http_build_query(['tipo' => $tipo, 'cargar' => 1, 'columnas' => ['0']]))->assertOk()->assertViewHas('headings', fn ($headings) => count($headings) === 1);
        }
    }

    public function test_preview_and_both_downloads_use_only_selected_columns_and_frozen_rows(): void
    {
        $product = Producto::factory()->create(['prod_nombre' => 'Producto original', 'prod_precio' => 25]);
        $result = $this->get('/reportes?'.http_build_query(['tipo' => 'productos', 'cargar' => 1, 'columnas' => ['1', '2', '3']]))->assertOk();
        $result->assertViewHas('headings', ['Nombre', 'Precio', 'Stock']);
        $result->assertViewHas('rows', [['Producto original', 25.0, 0]]);
        $id = $result->viewData('preview');
        $product->update(['prod_nombre' => 'Nombre cambiado', 'prod_precio' => 99]);

        $excel = $this->get(route('reportes.preview.download', ['preview' => $id, 'formato' => 'excel']))->assertOk();
        $sheet = IOFactory::load($excel->baseResponse->getFile()->getPathname())->getActiveSheet();
        $this->assertSame([['Nombre', 'Precio', 'Stock'], ['Producto original', 25.0, 0]], $sheet->toArray(null, false, false));
        $pdf = $this->get(route('reportes.preview.download', ['preview' => $id, 'formato' => 'pdf']))->assertOk();
        $this->assertStringContainsString('application/pdf', $pdf->headers->get('Content-Type'));
        $this->assertStringStartsWith('%PDF', $pdf->getContent());
        $this->assertSame([['Producto original', 25.0, 0]], iterator_to_array(app(\App\Services\ReportPreviewService::class)->filas($id), false));
    }

    public function test_invalid_columns_empty_selection_and_formats_are_rejected(): void
    {
        $this->get('/reportes?tipo=productos&cargar=1')->assertSessionHasErrors('columnas');
        $this->get('/reportes?tipo=productos&cargar=1&columnas[]=999')->assertSessionHasErrors('columnas.0');
        $this->get('/reportes?tipo=desconocido')->assertSessionHasErrors('tipo');
        $this->get('/reportes?tipo=ventas&cargar=1&columnas[]=0&fecha_inicio=2026-02-02&fecha_fin=2026-01-01')->assertSessionHasErrors('fecha_fin');
    }

    public function test_snapshot_is_not_accessible_by_another_user_or_after_expiration(): void
    {
        $r = $this->get('/reportes?tipo=productos&cargar=1&columnas[]=1')->assertOk();
        $id = $r->viewData('preview');
        $admin = auth()->user();
        $other = User::factory()->create();
        $other->assignRole('Administrador');
        $this->actingAs($other)->get(route('reportes.preview.download', ['preview' => $id, 'formato' => 'excel']))->assertNotFound();
        $this->actingAs($admin);
        app(\App\Services\ReportPreviewService::class)->expirar($id);
        $this->get(route('reportes.preview.download', ['preview' => $id, 'formato' => 'pdf']))->assertStatus(410);
    }

    public function test_employee_cannot_use_general_report_builder(): void
    {
        $employee = User::factory()->create();
        $employee->assignRole('Local');
        $this->actingAs($employee)->get('/reportes?tipo=ventas')->assertForbidden();
    }

    public function test_dates_stored_as_strings_are_formatted_in_nonempty_reports(): void
    {
        $alumno = \App\Models\Alumno::factory()->create();
        $plan = \App\Models\Membresia::factory()->create();
        \App\Models\MembresiaAlumno::create(['fkalumno' => $alumno->id_alumno, 'fkmem' => $plan->id_mem, 'fecha_inicio' => '2026-01-02', 'fecha_fin' => '2026-12-30', 'precio_vendido' => 50, 'estado' => 'activa']);
        \App\Models\Gasto::create(['fksede' => $alumno->fksede, 'fkuser' => auth()->id(), 'gas_fecha' => '2026-04-03', 'gas_concepto' => 'Prueba fechas', 'gas_monto' => 10]);
        foreach (['membresias' => ['2', '3'], 'vencimientos' => ['2'], 'gastos' => ['0']] as $tipo => $columns) {
            $r = $this->get('/reportes?'.http_build_query(['tipo' => $tipo, 'cargar' => 1, 'columnas' => $columns]))->assertOk();
            $this->assertSame(match ($tipo) {
                'membresias' => [['02/01/2026', '30/12/2026']],
                'vencimientos' => [['30/12/2026']],
                'gastos' => [['03/04/2026']],
            }, $r->viewData('rows'));
        }
    }

    public function test_reports_has_only_one_navigation_link_without_submenus(): void
    {
        foreach (['ventas', 'membresias', 'productos', 'comisiones', 'gastos', 'caja', 'eventos', 'vencimientos', null] as $tipo) {
            $r = $this->get('/reportes'.($tipo ? '?tipo='.$tipo : ''))->assertOk();
            $dom = new \DOMDocument;
            @$dom->loadHTML('<?xml encoding="utf-8" ?>'.$r->getContent());
            $links = (new \DOMXPath($dom))->query('//nav[@id="sigg-sidebar-nav"]//a[@aria-current="page"]');
            $this->assertCount(1, $links);
            $this->assertSame(route('reportes.index'), $links->item(0)->getAttribute('href'));
            $this->assertCount(1, (new \DOMXPath($dom))->query('//nav[@id="sigg-sidebar-nav"]//a[contains(@href,"/reportes")]'));
            $this->assertCount(0, (new \DOMXPath($dom))->query('//nav[@id="sigg-sidebar-nav"]//button[contains(normalize-space(.),"Reportes")]'));
        }
    }
}
