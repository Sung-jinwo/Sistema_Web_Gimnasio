<?php

namespace Tests\Feature\Alumnos;

use App\Models\Alumno;
use App\Models\Caja;
use App\Models\Membresia;
use App\Models\MetodoPago;
use App\Models\Sede;
use App\Models\SolicitudCancelacion;
use App\Models\User;
use App\Models\Venta;
use App\Services\CashClosingService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MenoresYDevolucionesTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $local;

    private Caja $caja;

    private MetodoPago $metodo;

    private Membresia $plan;

    protected function setUp(): void
    {
        parent::setUp();
        \Carbon\Carbon::setTestNow('2026-12-23 10:00:00');
        Storage::fake('local');
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $sede = Sede::factory()->create();
        $this->admin = User::factory()->create(['fksede' => $sede->id_sede]);
        $this->admin->assignRole('Administrador');
        $this->local = User::factory()->create(['fksede' => $sede->id_sede]);
        $this->local->assignRole('Local');
        $this->caja = Caja::create(['fkuser' => $this->local->id, 'fksede' => $sede->id_sede, 'monto_inicial' => 200, 'fecha_apertura' => now(), 'fecha_operativa' => today(), 'estado' => 'abierta']);
        $this->metodo = MetodoPago::factory()->create(['metod_nombre' => 'Efectivo', 'es_efectivo' => true, 'es_tarjeta' => false]);
        $this->plan = Membresia::factory()->create(['mem_precio' => 100, 'mem_duracion' => 30, 'comision' => 10]);
        $this->actingAs($this->local);
    }

    protected function tearDown(): void
    {
        \Carbon\Carbon::setTestNow();
        parent::tearDown();
    }

    private function menor(): Alumno
    {
        $a = Alumno::factory()->create(['fecha_nac' => '2012-05-01', 'fksede' => $this->local->fksede, 'fkuser' => $this->local->id]);
        app(\App\Services\GuardianService::class)->guardar($a, ['apoderado_nombre' => 'Madre de prueba', 'apoderado_documento' => '12345678', 'apoderado_telefono' => '999999999', 'apoderado_parentesco' => 'madre']);

        return $a->fresh();
    }

    private function autorizar(Alumno $a): void
    {
        $this->post(route('alumnos.autorizacion', $a), ['confirmar' => 1, 'documento_firmado' => UploadedFile::fake()->create('autorizacion.pdf', 10, 'application/pdf')])->assertSessionHasNoErrors();
    }

    private function vender(Alumno $a)
    {
        return $this->postJson('/ventas', ['tipo_venta' => 'membresia', 'fkalum' => $a->id_alumno, 'fkmem' => $this->plan->id_mem, 'fecha_inicio' => today()->toDateString(), 'cobros' => [['fkmetodo' => $this->metodo->id_metod, 'monto' => 100]]]);
    }

    public function test_menor_necesita_apoderado_y_no_puede_cobrarse_sin_autorizacion(): void
    {
        $datos = Alumno::factory()->make(['fecha_nac' => '2012-05-01', 'fksede' => $this->local->fksede])->toArray();
        $this->postJson('/alumnos', $datos)->assertUnprocessable()->assertJsonValidationErrors(['apoderado_nombre', 'apoderado_documento']);
        $a = $this->menor();
        $this->vender($a)->assertUnprocessable();
        $this->assertDatabaseCount('ventas', 0);
        $this->assertDatabaseCount('abonos', 0);
        $this->assertDatabaseCount('membresias_alumno', 0);
        $this->autorizar($a);
        $this->vender($a)->assertCreated();
        $this->assertDatabaseCount('abonos', 1);
        $this->get(route('alumnos.autorizacion.documento', $a))->assertOk();
        $this->delete(route('alumnos.autorizacion.revocar', $a), ['motivo' => 'Retiro de autorización'])->assertSessionHasNoErrors();
        $this->vender($a)->assertUnprocessable();
        $this->assertFalse(app(\App\Services\AttendanceService::class)->validarMembresiaVigente($a->fresh()));
        $ingreso = app(\App\Services\AttendanceService::class)->procesarRegistroPublico($a->alum_numDoc, $this->local->fksede);
        $this->assertFalse($ingreso['success']);
        $this->assertStringContainsString('autorización del apoderado', $ingreso['message']);
        $v = Venta::first();
        $this->postJson(route('cobranza.abonar', $v), ['monto' => 1, 'fkmetodo' => $this->metodo->id_metod])->assertUnprocessable();
    }

    public function test_cumplir_18_no_exige_apoderado_y_cambio_de_identidad_invalida_autorizacion(): void
    {
        $adulto = Alumno::factory()->create(['fecha_nac' => today()->subYears(18), 'fksede' => $this->local->fksede]);
        $this->assertTrue(app(\App\Services\GuardianService::class)->autorizado($adulto));
        $a = $this->menor();
        $this->autorizar($a);
        $a->update(['alum_numDoc' => '44556677']);
        $this->assertFalse(app(\App\Services\GuardianService::class)->autorizado($a->fresh()));
        $this->autorizar($a);
        $a->update(['fecha_nac' => '2013-05-01']);
        $this->assertFalse(app(\App\Services\GuardianService::class)->autorizado($a->fresh()));
    }

    public function test_solo_admin_aprueba_y_registra_una_devolucion_sin_borrar_cobros(): void
    {
        $a = $this->menor();
        $this->autorizar($a);
        $this->vender($a)->assertCreated();
        $v = Venta::first();
        $this->post('/cancelaciones', ['fkventa' => $v->id_venta, 'motivo' => 'Apoderado solicita cancelación', 'monto_solicitado' => 100])->assertSessionHasNoErrors();
        $s = SolicitudCancelacion::first();
        $review = ['decision' => 'aprobar', 'monto_aprobado' => 100, 'observacion_revision' => 'Servicio no utilizado'];
        $this->postJson(route('cancelaciones.revisar', $s), $review)->assertForbidden();
        $this->assertSame('completado', $v->fresh()->estado_venta);
        $this->actingAs($this->admin)->post(route('cancelaciones.revisar', $s), $review)->assertSessionHasNoErrors();
        $this->assertSame('anulado', $v->fresh()->estado_venta);
        $this->assertSame('cancelada', $v->fresh()->membresiaAlumno->estado);
        $this->assertSame('anulada', $v->fresh()->comisiones->first()->estado);
        $this->assertDatabaseCount('abonos', 1);
        $this->assertDatabaseCount('devoluciones', 0);
        $refund = ['fkcaja' => $this->caja->id_caja, 'fkmetodo' => $this->metodo->id_metod, 'destinatario' => 'Madre de prueba', 'documento' => '12345678', 'referencia' => 'REC-001', 'confirmar_entrega' => 1];
        $before = app(CashClosingService::class)->calcularMontoEsperado($this->caja);
        $this->post(route('cancelaciones.devolver', $s), $refund)->assertSessionHasNoErrors();
        $this->assertEquals($before - 100, app(CashClosingService::class)->calcularMontoEsperado($this->caja));
        $this->postJson(route('cancelaciones.devolver', $s), $refund)->assertUnprocessable();
        $this->assertDatabaseCount('devoluciones', 1);
        $this->assertDatabaseCount('gastos', 1);
        $this->assertDatabaseCount('abonos', 1);
    }

    public function test_autorizacion_exige_archivo_y_cambio_de_apoderado_requiere_nueva_verificacion(): void
    {
        $a = $this->menor();
        $this->postJson(route('alumnos.autorizacion', $a), ['confirmar' => 1])->assertUnprocessable()->assertJsonValidationErrors('documento_firmado');
        $this->post(route('alumnos.autorizacion', $a), ['confirmar' => 1, 'documento_firmado' => UploadedFile::fake()->create('archivo.txt', 1, 'text/plain')])->assertSessionHasErrors('documento_firmado');
        $this->autorizar($a);
        $anterior = $a->fresh()->apoderado;
        app(\App\Services\GuardianService::class)->guardar($a->fresh(), ['apoderado_nombre' => 'Nuevo tutor', 'apoderado_documento' => '87654321', 'apoderado_telefono' => '999888777', 'apoderado_parentesco' => 'tutor']);
        $this->assertFalse(app(\App\Services\GuardianService::class)->autorizado($a->fresh()));
        Storage::disk('local')->assertExists($anterior->evidencia);
        $this->vender($a)->assertUnprocessable();
    }

    public function test_rechazo_y_caja_cerrada_impiden_devolucion_y_no_permiten_alterar_egreso(): void
    {
        $a = $this->menor();
        $this->autorizar($a);
        $this->vender($a)->assertCreated();
        $v = Venta::first();
        $this->post('/cancelaciones', ['fkventa' => $v->id_venta, 'motivo' => 'Cancelación', 'monto_solicitado' => 100])->assertSessionHasNoErrors();
        $s = SolicitudCancelacion::first();
        $this->actingAs($this->admin)->post(route('cancelaciones.revisar', $s), ['decision' => 'rechazar', 'observacion_revision' => 'No corresponde'])->assertSessionHasNoErrors();
        $this->assertSame('completado', $v->fresh()->estado_venta);
        $refund = ['fkcaja' => $this->caja->id_caja, 'fkmetodo' => $this->metodo->id_metod, 'destinatario' => 'Madre de prueba', 'documento' => '12345678', 'referencia' => 'REC-002', 'confirmar_entrega' => 1];
        $this->postJson(route('cancelaciones.devolver', $s), $refund)->assertUnprocessable();
        $this->post('/cancelaciones', ['fkventa' => $v->id_venta, 'motivo' => 'Nueva evidencia', 'monto_solicitado' => 100])->assertSessionHasNoErrors();
        $this->post(route('cancelaciones.revisar', $s), ['decision' => 'aprobar', 'monto_aprobado' => 100, 'observacion_revision' => 'Confirmado'])->assertSessionHasNoErrors();
        $this->postJson(route('cancelaciones.revisar', $s), ['decision' => 'aprobar', 'monto_aprobado' => 100, 'observacion_revision' => 'Repetida'])->assertUnprocessable();
        $this->caja->update(['estado' => 'cerrada']);
        $this->postJson(route('cancelaciones.devolver', $s), $refund)->assertUnprocessable();
        $this->assertDatabaseCount('gastos', 0);
        $this->caja->update(['estado' => 'abierta']);
        $this->post(route('cancelaciones.devolver', $s), $refund)->assertSessionHasNoErrors();
        $gasto = \App\Models\Gasto::first();
        $this->assertFalse($this->admin->can('update', $gasto));
        $this->deleteJson(route('gastos.destroy', $gasto))->assertForbidden();
        $this->assertDatabaseCount('devoluciones', 1);
    }

    public function test_no_puede_solicitar_devolver_mas_de_lo_cobrado_ni_ventas_ajenas(): void
    {
        $a = $this->menor();
        $this->autorizar($a);
        $this->vender($a)->assertCreated();
        $v = Venta::first();
        $this->postJson('/cancelaciones', ['fkventa' => $v->id_venta, 'motivo' => 'Prueba', 'monto_solicitado' => 101])->assertUnprocessable();
        $redes = User::factory()->create();
        $redes->assignRole('Redes');
        $this->actingAs($redes)->postJson('/cancelaciones', ['fkventa' => $v->id_venta, 'motivo' => 'Prueba', 'monto_solicitado' => 0])->assertForbidden();
        $this->get(route('alumnos.autorizacion.documento', $a))->assertForbidden();
    }

    public function test_foto_firmada_se_visualiza_privadamente_y_se_descarga_sin_alterar_el_archivo(): void
    {
        $a = $this->menor();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ1sAAAAASUVORK5CYII=');
        $this->post(route('alumnos.autorizacion', $a), [
            'confirmar' => 1,
            'documento_firmado' => UploadedFile::fake()->create('foto-documento-firmado.png', $png),
        ])->assertSessionHasNoErrors();
        $this->assertTrue(app(\App\Services\GuardianService::class)->autorizado($a->fresh()));

        $url = route('alumnos.autorizacion.documento', $a);
        $vista = $this->get($url)->assertOk()->assertHeader('Content-Type', 'image/png')->assertHeader('X-Content-Type-Options', 'nosniff')->assertStreamedContent($png);
        $this->assertStringStartsWith('inline;', $vista->headers->get('Content-Disposition'));
        $this->assertStringContainsString('no-store', $vista->headers->get('Cache-Control'));
        $descarga = $this->get($url.'?descargar=1')->assertOk()->assertStreamedContent($png);
        $this->assertStringStartsWith('attachment;', $descarga->headers->get('Content-Disposition'));
        $this->get(route('alumnos.show', $a))->assertOk()->assertSee('Ver documento firmado')->assertSee('Foto del documento firmado del apoderado');

        $otro = User::factory()->create();
        $otro->assignRole('Local');
        $this->actingAs($otro)->get($url)->assertForbidden();
        $this->get($url.'?descargar=1')->assertForbidden();
    }

    public function test_varias_hojas_se_guardan_en_orden_y_solo_se_consultan_con_permiso(): void
    {
        $a = $this->menor();
        $png = base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+aZ1sAAAAASUVORK5CYII=');
        $pdf = "%PDF-1.4\nDocumento DEMO hoja 2\n%%EOF";
        $this->post(route('alumnos.autorizacion', $a), [
            'confirmar' => 1,
            'documentos_firmados' => [
                UploadedFile::fake()->create('hoja-1.png', $png),
                UploadedFile::fake()->create('hoja-2.pdf', $pdf),
                UploadedFile::fake()->create('hoja-3.png', $png.'hoja3'),
            ],
        ])->assertSessionHasNoErrors();
        $p = $a->fresh()->apoderado;
        $this->assertCount(3, $p->archivosFirmados());
        $this->assertSame(3, $p->documentos()->count());
        $p->update(['evidencia' => null, 'evidencias' => null]);
        foreach ($p->archivosFirmados() as $path) {
            Storage::disk('local')->assertExists($path);
        }
        $this->assertArrayNotHasKey('evidencias', $p->toArray());
        $this->assertTrue(app(\App\Services\GuardianService::class)->autorizado($a->fresh()));
        $url = route('alumnos.autorizacion.documento', $a);
        $this->get($url.'?hoja=1')->assertOk()->assertStreamedContent($png);
        $this->get($url.'?hoja=2')->assertOk()->assertHeader('Content-Type', 'application/pdf')->assertStreamedContent($pdf);
        $this->get($url.'?hoja=3&descargar=1')->assertOk()->assertStreamedContent($png.'hoja3');
        $this->get($url.'?hoja=4')->assertNotFound();
        $this->getJson($url.'?hoja=0')->assertUnprocessable();
        $this->get(route('alumnos.show', $a))->assertOk()->assertSee('(3 archivos)')->assertSee('Seleccionar hoja del documento');
        $otro = User::factory()->create();
        $otro->assignRole('Local');
        $this->actingAs($otro)->get($url.'?hoja=2')->assertForbidden();
        $this->get($url.'?hoja=3&descargar=1')->assertForbidden();
    }

    public function test_archivo_invalido_o_exceso_no_guarda_hojas_ni_autoriza_parcialmente(): void
    {
        $a = $this->menor();
        $url = route('alumnos.autorizacion', $a);
        $this->post($url, ['confirmar' => 1, 'documentos_firmados' => [
            UploadedFile::fake()->create('valido.pdf', 1, 'application/pdf'),
            UploadedFile::fake()->create('no-valido.txt', 1, 'text/plain'),
        ]])->assertSessionHasErrors('documentos_firmados.1');
        $this->post($url, ['confirmar' => 1, 'documentos_firmados' => array_map(fn ($i) => UploadedFile::fake()->create('hoja'.$i.'.pdf', 1, 'application/pdf'), range(1, 11))])->assertSessionHasErrors('documentos_firmados');
        $this->post($url, ['confirmar' => 1, 'documentos_firmados' => [UploadedFile::fake()->create('grande.pdf', 5121, 'application/pdf')]])->assertSessionHasErrors('documentos_firmados.0');
        $this->post($url, ['confirmar' => 1, 'documentos_firmados' => array_map(fn ($i) => UploadedFile::fake()->create('hoja'.$i.'.pdf', 5120, 'application/pdf'), range(1, 5))])->assertSessionHasErrors('documentos_firmados');
        $this->assertSame([], Storage::disk('local')->allFiles('autorizaciones'));
        $this->assertFalse(app(\App\Services\GuardianService::class)->autorizado($a->fresh()));
        $a->update(['fecha_nac' => '1990-01-01']);
        $this->post($url, ['confirmar' => 1, 'documentos_firmados' => [
            UploadedFile::fake()->create('hoja-1.pdf', 1, 'application/pdf'),
            UploadedFile::fake()->create('hoja-2.pdf', 1, 'application/pdf'),
        ]])->assertSessionHasErrors('apoderado');
        $this->assertSame([], Storage::disk('local')->allFiles('autorizaciones'));
    }

    public function test_autorizacion_antigua_con_un_solo_archivo_sigue_disponible(): void
    {
        $a = $this->menor();
        $this->autorizar($a);
        $p = $a->fresh()->apoderado;
        $p->documentos()->delete();
        $p->update(['evidencias' => null]);
        $this->assertSame([$p->evidencia], $p->archivosFirmados());
        $this->get(route('alumnos.autorizacion.documento', $a))->assertOk();
        $this->get(route('alumnos.show', $a))->assertOk()->assertSee('Ver documento firmado');
    }
}
