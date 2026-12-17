<?php

namespace Tests\Feature\Caja;

use App\Models\Abono;
use App\Models\Caja;
use App\Models\Gasto;
use App\Models\MetodoPago;
use App\Models\Sede;
use App\Models\User;
use App\Models\Venta;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CierreDiarioCajaTest extends TestCase
{
    use RefreshDatabase;

    private Sede $sede;

    private User $admin;

    private User $local;

    private MetodoPago $efectivo;

    private MetodoPago $yape;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(\Database\Seeders\RolePermissionSeeder::class);
        $this->sede = Sede::factory()->create();
        $this->admin = User::factory()->create(['fksede' => $this->sede->id_sede]);
        $this->admin->assignRole('Administrador');
        $this->local = User::factory()->create(['fksede' => $this->sede->id_sede]);
        $this->local->assignRole('Local');
        $this->efectivo = MetodoPago::factory()->create(['metod_nombre' => 'Efectivo', 'es_efectivo' => true]);
        $this->yape = MetodoPago::factory()->create(['metod_nombre' => 'Yape/Plin', 'es_efectivo' => false]);
    }

    protected function tearDown(): void
    {
        Carbon::setTestNow();
        parent::tearDown();
    }

    private function crearCaja(User $usuario, string $estado, string $fechaOperativa, float $inicial = 0): Caja
    {
        return Caja::create([
            'fksede' => $this->sede->id_sede,
            'fkuser' => $usuario->id,
            'fecha_apertura' => Carbon::parse($fechaOperativa.' 08:00:00'),
            'fecha_operativa' => $fechaOperativa,
            'monto_inicial' => $inicial,
            'estado' => $estado,
        ]);
    }

    public function test_admin_filtra_historial_por_empleado_y_fecha_operativa(): void
    {
        $ayer = today()->subDay()->format('Y-m-d');
        $hoy = today()->format('Y-m-d');
        $vieja = $this->crearCaja($this->local, 'pendiente_revision', $ayer, 10);
        $nueva = $this->crearCaja($this->local, 'pendiente_revision', $hoy, 20);
        $abierta = $this->crearCaja($this->local, 'abierta', $hoy, 30);

        $otro = User::factory()->create(['fksede' => $this->sede->id_sede, 'name' => 'Empleado fuera del filtro']);
        $otro->assignRole('Local');
        $cajaOtro = $this->crearCaja($otro, 'abierta', $hoy, 40);

        $respuesta = $this->actingAs($this->admin)->get(route('caja.index', [
            'fecha' => $hoy,
            'empleado' => $this->local->id,
        ]));

        $respuesta->assertOk()
            ->assertSee(route('caja.show', $nueva), false)
            ->assertSee(route('caja.show', $abierta), false)
            ->assertDontSee(route('caja.show', $vieja), false)
            ->assertDontSee(route('caja.show', $cajaOtro), false)
            ->assertSee('value="'.$hoy.'"', false);
    }

    public function test_caja_del_dia_anterior_bloquea_operaciones_y_nueva_apertura(): void
    {
        Carbon::setTestNow('2026-09-25 08:00:00');
        $caja = $this->caja('2026-09-24 09:00:00', 20);

        $this->actingAs($this->local)->post(route('gastos.store'), [
            'gas_concepto' => 'Limpieza',
            'gas_monto' => 10,
            'fkmetodo' => $this->efectivo->id_metod,
        ])->assertSessionHasErrors('error');

        $this->post(route('caja.apertura'), ['monto_inicial' => 10])
            ->assertRedirect(route('caja.index'));

        $this->assertSame('pendiente_cierre', $caja->fresh()->estado);
        $this->assertDatabaseCount('gastos', 0);
        $this->assertEquals(1, Caja::where('fkuser', $this->local->id)->where('estado', 'abierta')->count());
    }

    public function test_admin_cierra_la_caja_anterior_y_el_empleado_abre_la_del_dia_actual(): void
    {
        Carbon::setTestNow('2026-09-25 08:00:00');
        $caja = $this->caja('2026-09-24 09:00:00', 20);

        $this->actingAs($this->admin)->post(route('caja.cierre', $caja), [
            'monto_entregado' => 20,
        ])->assertRedirect(route('caja.show', $caja));

        $this->assertSame('cerrada', $caja->fresh()->estado);
        $this->actingAs($this->local)->post(route('caja.apertura'), ['monto_inicial' => 30])
            ->assertRedirect(route('caja.index'));

        $nueva = Caja::where('fkuser', $this->local->id)->where('estado', 'abierta')->firstOrFail();
        $this->assertSame('2026-09-25', $nueva->fecha_operativa->toDateString());
    }

    public function test_cierre_concilia_monto_inicial_abonos_gastos_y_entrega_total(): void
    {
        Carbon::setTestNow('2026-09-25 20:00:00');
        $caja = $this->caja('2026-09-25 08:00:00', 100);
        $venta = Venta::factory()->create([
            'fksede' => $this->sede->id_sede,
            'fkusers' => $this->local->id,
            'fkmetodo' => $this->efectivo->id_metod,
            'fkcaja' => $caja->id_caja,
        ]);
        $this->abono($venta, $caja, $this->efectivo, 50);
        $this->abono($venta, $caja, $this->yape, 30);
        $this->gasto($caja, $this->efectivo, 20, 'aprobado');
        $this->gasto($caja, $this->yape, 5, 'aprobado');

        $this->actingAs($this->admin)->post(route('caja.cierre', $caja), [
            'monto_entregado' => 145,
        ])->assertRedirect(route('caja.show', $caja));

        $caja->refresh();
        $this->assertEquals(155, $caja->total_ingresos_esperado);
        $this->assertEquals(145, $caja->monto_entregado);
        $this->assertEquals(10, $caja->diferencia);
        $this->assertDatabaseCount('caja_cierre_detalles', 0);
    }

    public function test_comision_pendiente_de_revision_bloquea_el_cierre_administrativo(): void
    {
        $caja = $this->caja(now()->subHour()->format('Y-m-d H:i:s'), 50);
        \App\Models\Comision::create([
            'fkuser' => $this->local->id,
            'fkcaja' => $caja->id_caja,
            'monto' => 10,
            'comision_base' => 10,
            'penalizacion' => 0,
            'comision_final' => 10,
            'tipo' => 'venta',
            'estado' => 'pendiente_revision',
        ]);

        $this->actingAs($this->admin)->post(route('caja.cierre', $caja), [
            'monto_entregado' => 50,
        ])->assertSessionHasErrors('caja');

        $this->assertSame('abierta', $caja->fresh()->estado);
    }

    public function test_empleado_no_puede_enviar_el_cierre_de_su_caja(): void
    {
        Carbon::setTestNow('2026-09-25 20:00:00');
        $caja = $this->caja('2026-09-25 08:00:00', 50);

        $this->actingAs($this->local)->post(route('caja.cierre', $caja), [
            'monto_entregado' => 50,
        ])->assertForbidden();

        $this->assertSame('abierta', $caja->fresh()->estado);
    }

    private function caja(string $apertura, float $montoInicial): Caja
    {
        return Caja::create([
            'fksede' => $this->sede->id_sede,
            'fkuser' => $this->local->id,
            'fecha_apertura' => Carbon::parse($apertura),
            'fecha_operativa' => Carbon::parse($apertura)->toDateString(),
            'monto_inicial' => $montoInicial,
            'estado' => 'abierta',
        ]);
    }

    private function abono(Venta $venta, Caja $caja, MetodoPago $metodo, float $monto): void
    {
        Abono::create([
            'fkventa' => $venta->id_venta,
            'fkmetodo' => $metodo->id_metod,
            'fksede' => $this->sede->id_sede,
            'fkcaja' => $caja->id_caja,
            'fkuser' => $this->local->id,
            'monto' => $monto,
            'fecha_abono' => now(),
        ]);
    }

    private function gasto(Caja $caja, MetodoPago $metodo, float $monto, string $estado): void
    {
        Gasto::create([
            'fksede' => $this->sede->id_sede,
            'fkuser' => $this->local->id,
            'fkcaja' => $caja->id_caja,
            'fkmetodo' => $metodo->id_metod,
            'gas_fecha' => today(),
            'gas_concepto' => 'Gasto '.$metodo->metod_nombre,
            'gas_monto' => $monto,
            'estado' => $estado,
        ]);
    }
}
