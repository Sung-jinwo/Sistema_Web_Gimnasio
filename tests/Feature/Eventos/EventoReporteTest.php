<?php

namespace Tests\Feature\Eventos;

use App\Models\Abono;
use App\Models\Caja;
use App\Models\Evento;
use App\Models\EventoInscripcion;
use App\Models\MetodoPago;
use App\Models\Sede;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\AbreCaja;
use Tests\TestCase;

class EventoReporteTest extends TestCase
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

    public function test_reporte_eventos_suma_historicos_pagados_y_abonos_reales_de_ventas_de_evento(): void
    {
        $evento = Evento::create([
            'event_nombre' => 'Maratón de Spinning',
            'event_fecha' => today()->addDays(5)->format('Y-m-d'),
            'event_precio' => 20,
            'event_cupo' => 30,
            'fksede' => $this->sede->id_sede,
            'fkuser' => $this->admin->id,
            'event_estado' => 'A',
        ]);

        // 1) Inscripción histórica pagada sin venta: cuenta su monto.
        EventoInscripcion::create([
            'fk_evento' => $evento->id_evento,
            'fkalum' => null,
            'insc_nombre' => 'Histórico Pagado',
            'insc_monto' => 20,
            'insc_estado_pago' => 'completo',
            'insc_asistio' => true,
            'fkuser' => $this->admin->id,
        ]);

        // 2) Venta de evento pagada: cuenta lo realmente abonado, no el insc_monto.
        $ventaPagada = Venta::create([
            'fkalum' => null,
            'fkusers' => $this->admin->id,
            'fksede' => $this->sede->id_sede,
            'fkcaja' => $this->caja->id_caja,
            'fkmetodo' => $this->efectivo->id_metod,
            'tipo_venta' => 'evento',
            'estado_venta' => 'completado',
            'estado_pago' => 'pagado',
            'venta_total' => 15,
            'venta_descuento' => 0,
            'monto_pagado' => 15,
            'saldo' => 0,
            'venta_fecha' => today()->format('Y-m-d'),
        ]);
        $inscripcionPagada = EventoInscripcion::create([
            'fk_evento' => $evento->id_evento,
            'fkalum' => null,
            'fkventa' => $ventaPagada->id_venta,
            'insc_nombre' => 'Venta Pagada',
            'insc_monto' => 99,
            'insc_estado_pago' => 'completo',
            'fkmetodo' => $this->efectivo->id_metod,
            'fkuser' => $this->admin->id,
        ]);
        Abono::create([
            'fkventa' => $ventaPagada->id_venta,
            'fkmetodo' => $this->efectivo->id_metod,
            'fksede' => $this->sede->id_sede,
            'fkcaja' => $this->caja->id_caja,
            'fkuser' => $this->admin->id,
            'monto' => 15,
            'recargo' => 0,
            'fecha_abono' => now(),
        ]);

        // 3) Venta de evento pendiente con abono parcial: cuenta solo el abono real.
        $ventaParcial = Venta::create([
            'fkalum' => null,
            'fkusers' => $this->admin->id,
            'fksede' => $this->sede->id_sede,
            'fkmetodo' => null,
            'tipo_venta' => 'evento',
            'estado_venta' => 'completado',
            'estado_pago' => 'parcial',
            'venta_total' => 10,
            'venta_descuento' => 0,
            'monto_pagado' => 4,
            'saldo' => 6,
            'venta_fecha' => today()->format('Y-m-d'),
        ]);
        EventoInscripcion::create([
            'fk_evento' => $evento->id_evento,
            'fkalum' => null,
            'fkventa' => $ventaParcial->id_venta,
            'insc_nombre' => 'Venta Parcial',
            'insc_monto' => 10,
            'insc_estado_pago' => 'pendiente',
            'fkmetodo' => $this->efectivo->id_metod,
            'fkuser' => $this->admin->id,
        ]);
        Abono::create([
            'fkventa' => $ventaParcial->id_venta,
            'fkmetodo' => $this->efectivo->id_metod,
            'fksede' => $this->sede->id_sede,
            'fkcaja' => $this->caja->id_caja,
            'fkuser' => $this->admin->id,
            'monto' => 4,
            'recargo' => 0,
            'fecha_abono' => now(),
        ]);

        // 4) Pendiente histórico sin venta: no suma recaudado.
        EventoInscripcion::create([
            'fk_evento' => $evento->id_evento,
            'fkalum' => null,
            'insc_nombre' => 'Histórico Pendiente',
            'insc_monto' => 10,
            'insc_estado_pago' => 'pendiente',
            'fkuser' => $this->admin->id,
        ]);

        $response = $this->actingAs($this->admin)->get(route('reportes.eventos'));

        $response->assertOk()
            ->assertSee('Lista de asistencia')
            ->assertSee('Maratón de Spinning');

        $response->assertViewHas('totales', function (array $totales) {
            return $totales['eventos'] === 1
                && $totales['inscritos'] === 4
                && $totales['pagados'] === 2
                && $totales['asistieron'] === 1
                && abs((float) $totales['recaudado'] - 39.0) < 0.001;
        });

        $eventos = $response->viewData('eventos');
        $this->assertEquals(39.0, (float) $eventos->first()->recaudado);

        $preview = $this->get(route('eventos.lista-pdf', ['evento' => $evento, 'preview' => 1]));
        $preview->assertOk();
        $this->assertStringContainsString('application/pdf', $preview->headers->get('Content-Type'));
    }
}
