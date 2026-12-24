<?php

namespace Tests\Feature\Eventos;

use App\Models\Abono;
use App\Models\Alumno;
use App\Models\Caja;
use App\Models\Cuota;
use App\Models\Evento;
use App\Models\EventoInscripcion;
use App\Models\MetodoPago;
use App\Models\Sede;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\AbreCaja;
use Tests\TestCase;

class EventoPagoCajaTest extends TestCase
{
    use AbreCaja;
    use RefreshDatabase;

    private Sede $sede;

    private User $admin;

    private MetodoPago $efectivo;

    private Caja $caja;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->sede = Sede::factory()->create();
        $this->admin = User::factory()->create(['fksede' => $this->sede->id_sede]);
        $this->admin->assignRole('Administrador');
        $this->efectivo = MetodoPago::factory()->create([
            'metod_nombre' => 'Efectivo',
            'es_efectivo' => true,
        ]);
        $this->caja = $this->abrirCajaPara($this->admin, $this->sede->id_sede);
    }

    private function crearEvento(array $overrides = []): Evento
    {
        return Evento::create(array_merge([
            'event_nombre' => 'Clase de Funcional',
            'event_descripcion' => 'Entrenamiento funcional',
            'event_fecha' => today()->addDays(3)->format('Y-m-d'),
            'event_precio' => 20,
            'event_cupo' => 10,
            'fksede' => $this->sede->id_sede,
            'fkuser' => $this->admin->id,
            'event_estado' => 'A',
        ], $overrides));
    }

    private function crearAlumno(string $nombre = 'Ana', string $apellido = 'Perez'): Alumno
    {
        return Alumno::factory()->create([
            'fksede' => $this->sede->id_sede,
            'alum_nombre' => $nombre,
            'alum_apellido' => $apellido,
        ]);
    }

    public function test_inscripcion_pagada_genera_venta_de_evento_y_abono_en_caja_sin_comision(): void
    {
        $alumno = $this->crearAlumno();
        $evento = $this->crearEvento();

        $this->actingAs($this->admin)->post(route('eventos.inscribir', $evento), [
            'fkalum' => $alumno->id_alumno,
            'insc_nombre' => $alumno->nombreCompleto,
            'insc_telefono' => $alumno->alum_telefo,
            'insc_monto' => 20,
            'insc_estado_pago' => 'completo',
            'fkmetodo' => $this->efectivo->id_metod,
        ])->assertRedirect();

        $inscripcion = EventoInscripcion::firstOrFail();
        $this->assertSame('completo', $inscripcion->insc_estado_pago);
        $this->assertNotNull($inscripcion->fkventa);

        $venta = $inscripcion->venta;
        $this->assertSame('evento', $venta->tipo_venta);
        $this->assertSame('completado', $venta->estado_venta);
        $this->assertSame('pagado', $venta->estado_pago);
        $this->assertEquals(0, (float) $venta->saldo);
        $this->assertSame($this->caja->id_caja, $venta->fkcaja);
        $this->assertSame($this->efectivo->id_metod, $venta->fkmetodo);

        $this->assertDatabaseHas('abonos', [
            'fkventa' => $venta->id_venta,
            'fkmetodo' => $this->efectivo->id_metod,
            'fkcaja' => $this->caja->id_caja,
            'fkuser' => $this->admin->id,
            'monto' => 20,
        ]);
        $this->assertDatabaseCount('comisiones', 0);

        $this->get(route('eventos.show', $evento))
            ->assertOk()
            ->assertSee('Venta #'.$venta->id_venta)
            ->assertSee('Caja #'.$this->caja->id_caja)
            ->assertSee('Revisar e imprimir lista');

        $this->get(route('caja.show', $this->caja))
            ->assertOk()
            ->assertSee($alumno->nombreCompleto)
            ->assertSee('Evento');

        $this->get(route('cobranza.historial', ['search' => $alumno->alum_nombre]))
            ->assertOk()
            ->assertSee($alumno->nombreCompleto);
    }

    public function test_inscripcion_pendiente_aparece_en_cobranza_y_se_cobra_parcial_y_total(): void
    {
        $alumno = $this->crearAlumno('Luis', 'Torres');
        $evento = $this->crearEvento();

        $this->actingAs($this->admin)->post(route('eventos.inscribir', $evento), [
            'fkalum' => $alumno->id_alumno,
            'insc_nombre' => $alumno->nombreCompleto,
            'insc_monto' => 20,
            'insc_estado_pago' => 'pendiente',
        ])->assertRedirect();

        $inscripcion = EventoInscripcion::firstOrFail();
        $venta = $inscripcion->venta;

        $this->assertNotNull($venta);
        $this->assertSame('evento', $venta->tipo_venta);
        $this->assertSame('completado', $venta->estado_venta);
        $this->assertSame('pendiente', $venta->estado_pago);
        $this->assertEquals(20, (float) $venta->saldo);
        $this->assertNull($venta->fkmetodo);
        $this->assertNull($venta->fkcaja);
        $this->assertSame($evento->event_fecha->toDateString(), $venta->fecha_acordada->toDateString());
        $this->assertDatabaseHas('cuotas', [
            'fkventa' => $venta->id_venta,
            'saldo' => 20,
            'estado' => 'pendiente',
            'fecha_acordada' => $evento->event_fecha->toDateString(),
        ]);
        $this->assertDatabaseCount('abonos', 0);

        $this->get(route('cobranza.index'))
            ->assertOk()
            ->assertSee('Evento: '.$evento->event_nombre)
            ->assertSee($alumno->nombreCompleto);

        $this->get(route('eventos.show', $evento))
            ->assertOk()
            ->assertSee('Registrar pago')
            ->assertSee('Saldo: S/ 20.00');

        // Abono parcial desde el detalle del evento.
        $this->post(route('evento-inscripciones.pago', $inscripcion), [
            'monto' => 5,
            'fkmetodo' => $this->efectivo->id_metod,
            'fecha_abono' => today()->format('Y-m-d'),
        ])->assertRedirect();

        $inscripcion->refresh();
        $venta->refresh();
        $this->assertSame('pendiente', $inscripcion->insc_estado_pago);
        $this->assertSame('parcial', $venta->estado_pago);
        $this->assertSame('completado', $venta->estado_venta);
        $this->assertEquals(15, (float) $venta->saldo);
        $this->assertDatabaseHas('abonos', [
            'fkventa' => $venta->id_venta,
            'fkcaja' => $this->caja->id_caja,
            'monto' => 5,
        ]);

        // Cobro final desde Cobranza.
        $this->post(route('cobranza.abonar', $venta), [
            'monto' => 15,
            'fkmetodo' => $this->efectivo->id_metod,
            'fecha_abono' => today()->format('Y-m-d'),
        ])->assertRedirect();

        $inscripcion->refresh();
        $venta->refresh();
        $this->assertSame('completo', $inscripcion->insc_estado_pago);
        $this->assertSame('pagado', $venta->estado_pago);
        $this->assertEquals(0, (float) $venta->saldo);

        $cuota = Cuota::where('fkventa', $venta->id_venta)->firstOrFail();
        $this->assertSame('pagada', $cuota->estado);
        $this->assertEquals(0, (float) $cuota->saldo);
        $this->assertSame(2, Abono::where('fkventa', $venta->id_venta)->count());
        $this->assertDatabaseCount('comisiones', 0);
    }

    public function test_cobro_pagado_requiere_caja_y_evento_gratuito_no_genera_venta(): void
    {
        $alumno = $this->crearAlumno();
        $evento = $this->crearEvento();
        $this->caja->update(['estado' => 'pendiente_cierre']);

        $this->actingAs($this->admin)->post(route('eventos.inscribir', $evento), [
            'fkalum' => $alumno->id_alumno,
            'insc_nombre' => $alumno->nombreCompleto,
            'insc_monto' => 20,
            'insc_estado_pago' => 'completo',
            'fkmetodo' => $this->efectivo->id_metod,
        ])->assertSessionHasErrors('caja');

        $this->assertDatabaseCount('evento_inscripciones', 0);
        $this->assertDatabaseCount('ventas', 0);

        // Pendiente no necesita caja ni método.
        $this->post(route('eventos.inscribir', $evento), [
            'fkalum' => $alumno->id_alumno,
            'insc_nombre' => $alumno->nombreCompleto,
            'insc_monto' => 20,
            'insc_estado_pago' => 'pendiente',
        ])->assertRedirect();

        $this->assertDatabaseCount('evento_inscripciones', 1);
        $this->assertDatabaseCount('ventas', 1);
        $this->assertDatabaseCount('abonos', 0);

        $eventoGratis = $this->crearEvento([
            'event_nombre' => 'Taller gratuito',
            'event_precio' => 0,
        ]);
        $otroAlumno = $this->crearAlumno('Maria', 'Garcia');

        $this->post(route('eventos.inscribir', $eventoGratis), [
            'fkalum' => $otroAlumno->id_alumno,
            'insc_nombre' => $otroAlumno->nombreCompleto,
            'insc_monto' => 0,
            'insc_estado_pago' => 'pendiente',
        ])->assertRedirect();

        $inscripcionGratis = EventoInscripcion::where('fk_evento', $eventoGratis->id_evento)->firstOrFail();
        $this->assertSame('completo', $inscripcionGratis->insc_estado_pago);
        $this->assertNull($inscripcionGratis->fkventa);
        $this->assertDatabaseCount('ventas', 1);
    }

    public function test_no_permite_eliminar_con_pagos_y_cancelar_conserva_historial_sin_permitir_asistencia(): void
    {
        $alumno = $this->crearAlumno();
        $evento = $this->crearEvento();

        $this->actingAs($this->admin)->post(route('eventos.inscribir', $evento), [
            'fkalum' => $alumno->id_alumno,
            'insc_nombre' => $alumno->nombreCompleto,
            'insc_monto' => 20,
            'insc_estado_pago' => 'completo',
            'fkmetodo' => $this->efectivo->id_metod,
        ])->assertRedirect();

        $inscripcion = EventoInscripcion::firstOrFail();
        $venta = $inscripcion->venta;

        $this->delete(route('evento-inscripciones.destroy', $inscripcion))
            ->assertSessionHasErrors('inscripcion');
        $this->assertDatabaseHas('evento_inscripciones', ['id_inscripcion' => $inscripcion->id_inscripcion]);
        $this->assertDatabaseHas('ventas', ['id_venta' => $venta->id_venta]);

        $this->post(route('ventas.anular', $venta), [
            'motivo_anulacion' => 'Registro duplicado',
        ])->assertRedirect(route('cancelaciones.index', ['venta' => $venta->id_venta]));

        $this->post(route('cancelaciones.store'), ['fkventa' => $venta->id_venta, 'motivo' => 'Registro duplicado', 'monto_solicitado' => 20])->assertSessionHasNoErrors();
        $this->post(route('cancelaciones.revisar', \App\Models\SolicitudCancelacion::firstOrFail()), ['decision' => 'aprobar', 'monto_aprobado' => 20, 'observacion_revision' => 'Confirmado'])->assertSessionHasNoErrors();

        $venta->refresh();
        $inscripcion->refresh();
        $this->assertSame('anulado', $venta->estado_venta);
        $this->assertEquals($venta->id_venta, $inscripcion->fkventa);
        $this->assertTrue($inscripcion->cancelada);
        $this->assertDatabaseHas('abonos', ['fkventa' => $venta->id_venta, 'monto' => 20]);
        $this->postJson(route('evento-inscripciones.asistencia', $inscripcion))->assertUnprocessable();
        $this->delete(route('evento-inscripciones.destroy', $inscripcion))->assertSessionHasErrors('inscripcion');

        $this->get(route('eventos.show', $evento))
            ->assertOk()
            ->assertSee('Cancelada');
    }

    public function test_elimina_inscripcion_pendiente_sin_pagos_junto_con_su_venta(): void
    {
        $alumno = $this->crearAlumno();
        $evento = $this->crearEvento();

        $this->actingAs($this->admin)->post(route('eventos.inscribir', $evento), [
            'fkalum' => $alumno->id_alumno,
            'insc_nombre' => $alumno->nombreCompleto,
            'insc_monto' => 20,
            'insc_estado_pago' => 'pendiente',
        ])->assertRedirect();

        $inscripcion = EventoInscripcion::firstOrFail();
        $ventaId = $inscripcion->fkventa;

        $this->delete(route('evento-inscripciones.destroy', $inscripcion))->assertRedirect();

        $this->assertDatabaseMissing('evento_inscripciones', ['id_inscripcion' => $inscripcion->id_inscripcion]);
        $this->assertDatabaseMissing('ventas', ['id_venta' => $ventaId]);
        $this->assertDatabaseMissing('cuotas', ['fkventa' => $ventaId]);
    }

    public function test_lista_pdf_tiene_vista_previa_descarga_y_filtros(): void
    {
        $ana = $this->crearAlumno('Ana', 'Zapata');
        $zoe = $this->crearAlumno('Zoe', 'Alvarez');
        $evento = $this->crearEvento();

        $this->actingAs($this->admin)->post(route('eventos.inscribir', $evento), [
            'fkalum' => $ana->id_alumno,
            'insc_nombre' => $ana->nombreCompleto,
            'insc_monto' => 20,
            'insc_estado_pago' => 'completo',
            'fkmetodo' => $this->efectivo->id_metod,
        ])->assertRedirect();

        $this->post(route('eventos.inscribir', $evento), [
            'fkalum' => $zoe->id_alumno,
            'insc_nombre' => $zoe->nombreCompleto,
            'insc_monto' => 20,
            'insc_estado_pago' => 'pendiente',
        ])->assertRedirect();

        $this->post(route('eventos.inscribir', $evento), [
            'insc_nombre' => 'Invitado Externo',
            'insc_monto' => 20,
            'insc_estado_pago' => 'pendiente',
        ])->assertRedirect();

        $preview = $this->get(route('eventos.lista-pdf', ['evento' => $evento, 'preview' => 1]));
        $preview->assertOk();
        $this->assertStringContainsString('application/pdf', $preview->headers->get('Content-Type'));
        $this->assertStringContainsString('inline', $preview->headers->get('Content-Disposition'));
        $this->assertStringStartsWith('%PDF', $preview->streamedContent());

        $descarga = $this->get(route('eventos.lista-pdf', $evento));
        $descarga->assertOk();
        $this->assertStringContainsString('attachment', $descarga->headers->get('Content-Disposition'));
        $this->assertStringContainsString('.pdf', $descarga->headers->get('Content-Disposition'));

        $this->get(route('eventos.lista-pdf', [
            'evento' => $evento,
            'preview' => 1,
            'solo_pagados' => 1,
            'tipo' => 'alumnos',
        ]))->assertOk();

        $html = view('eventos.pdf.lista', [
            'evento' => $evento->load(['sede', 'inscripciones.alumno', 'inscripciones.venta']),
            'inscripciones' => $evento->inscripciones
                ->sortBy(fn ($inscripcion) => mb_strtolower($inscripcion->nombre_asistente))
                ->values(),
            'soloPagados' => false,
            'tipo' => 'todos',
        ])->render();

        $this->assertStringContainsString('gym-checkbox-empty.png', $html);
        $this->assertStringContainsString('PAGADO', $html);
        $this->assertStringContainsString('PENDIENTE', $html);
        $this->assertLessThan(
            mb_strpos($html, 'Zoe Alvarez'),
            mb_strpos($html, 'Ana Zapata')
        );
    }

    public function test_usuario_sin_permiso_no_puede_generar_lista_de_evento(): void
    {
        $evento = $this->crearEvento();
        $asistencia = User::factory()->create(['fksede' => $this->sede->id_sede]);
        $asistencia->assignRole('Asistencia');

        $this->actingAs($asistencia)
            ->get(route('eventos.lista-pdf', $evento))
            ->assertForbidden();
    }
}
