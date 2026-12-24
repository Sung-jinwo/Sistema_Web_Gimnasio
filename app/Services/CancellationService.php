<?php

namespace App\Services;

use App\Models\Caja;
use App\Models\Devolucion;
use App\Models\Gasto;
use App\Models\SolicitudCancelacion;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CancellationService
{
    public function cobrado(Venta $venta): float
    {
        return round((float) $venta->abonos()->sum('monto') + (float) $venta->abonos()->sum('recargo'), 2);
    }

    public function solicitar(Venta $venta, array $data): SolicitudCancelacion
    {
        return DB::transaction(function () use ($venta, $data) {
            $venta = Venta::lockForUpdate()->findOrFail($venta->id_venta);
            if ($venta->estado_venta === 'anulado' || SolicitudCancelacion::where('fkventa', $venta->id_venta)->whereIn('estado', ['pendiente', 'aprobada'])->exists()) {
                throw ValidationException::withMessages(['venta' => 'La venta está anulada o ya tiene una solicitud pendiente/aprobada.']);
            }
            if ((float) $data['monto_solicitado'] > $this->cobrado($venta)) {
                throw ValidationException::withMessages(['monto_solicitado' => 'La devolución no puede superar los cobros registrados, incluido el recargo.']);
            }
            $s = SolicitudCancelacion::updateOrCreate(['fkventa' => $venta->id_venta], [
                'solicitado_por' => auth()->id(), 'motivo' => $data['motivo'], 'monto_solicitado' => $data['monto_solicitado'],
                'estado' => 'pendiente', 'observacion_revision' => null, 'revisado_por' => null, 'revisado_at' => null,
            ]);
            app(AuditService::class)->registrarCreacion('cancelaciones', 'SolicitudCancelacion', $s->id_solicitud, $s->toArray());

            return $s;
        });
    }

    public function revisar(SolicitudCancelacion $solicitud, array $data): void
    {
        abort_unless(auth()->user()->hasRole('Administrador'), 403);
        DB::transaction(function () use ($solicitud, $data) {
            $venta = Venta::lockForUpdate()->findOrFail($solicitud->fkventa);
            $s = SolicitudCancelacion::lockForUpdate()->findOrFail($solicitud->id_solicitud);
            if ($s->estado !== 'pendiente') {
                throw ValidationException::withMessages(['solicitud' => 'La solicitud ya fue revisada.']);
            }
            $antes = $s->toArray();
            $monto = $data['decision'] === 'aprobar' ? round((float) $data['monto_aprobado'], 2) : 0;
            if ($monto > $this->cobrado($venta) || $monto > (float) $s->monto_solicitado) {
                throw ValidationException::withMessages(['monto_aprobado' => 'El importe aprobado no puede superar lo solicitado ni lo cobrado.']);
            }
            if ($data['decision'] === 'aprobar') {
                if ($venta->estado_venta === 'anulado') {
                    throw ValidationException::withMessages(['venta' => 'La venta ya está anulada.']);
                }
                $ventaAntes = $venta->toArray();
                app(InventoryReservationService::class)->devolverStockAlAnular($venta);
                $s->comision_por_regularizar = $venta->comisiones()->where('estado', 'liquidada')->sum('comision_final');
                app(CommissionService::class)->anularComisionPorVenta($venta, auth()->id());
                $venta->update(['estado_venta' => 'anulado', 'motivo_anulacion' => $s->motivo, 'anulada_por' => auth()->id(), 'anulada_at' => now()]);
                // No borrar pagos ni asistencia: se cancela el servicio, no su historial.
                $venta->membresiaAlumno()->update(['estado' => 'cancelada']);
                app(AuditService::class)->registrarEdicion('ventas', 'Venta', $venta->id_venta, $ventaAntes, $venta->fresh()->toArray());
            }
            $s->fill(['estado' => $data['decision'] === 'aprobar' ? 'aprobada' : 'rechazada', 'monto_aprobado' => $monto, 'observacion_revision' => $data['observacion_revision'], 'revisado_por' => auth()->id(), 'revisado_at' => now()])->save();
            app(AuditService::class)->registrarEdicion('cancelaciones', 'SolicitudCancelacion', $s->id_solicitud, $antes, $s->fresh()->toArray());
        });
    }

    public function devolver(SolicitudCancelacion $solicitud, array $data): Devolucion
    {
        abort_unless(auth()->user()->hasRole('Administrador'), 403);

        return DB::transaction(function () use ($solicitud, $data) {
            $venta = Venta::lockForUpdate()->findOrFail($solicitud->fkventa);
            $s = SolicitudCancelacion::lockForUpdate()->findOrFail($solicitud->id_solicitud);
            if ($s->estado !== 'aprobada' || $s->monto_aprobado <= 0 || $s->devolucion()->exists()) {
                throw ValidationException::withMessages(['solicitud' => 'La devolución no está aprobada, no tiene importe o ya fue registrada.']);
            }
            if ((float) $s->monto_aprobado > $this->cobrado($venta)) {
                throw ValidationException::withMessages(['monto' => 'El importe supera lo cobrado.']);
            }
            $caja = Caja::lockForUpdate()->findOrFail($data['fkcaja']);
            if ($caja->estado !== 'abierta' || ! $caja->fecha_operativa?->isSameDay(CashClosingService::fechaOperativaActual()) || (int) $caja->fksede !== (int) $venta->fksede) {
                throw ValidationException::withMessages(['fkcaja' => 'Selecciona una caja abierta del día operativo y de la sede de la venta. No se modifican cajas cerradas.']);
            }
            $metodos = \App\Models\MetodoPago::all();
            $metodo = $metodos->firstWhere('id_metod', (int) $data['fkmetodo']);
            $esperados = app(CashClosingService::class)->calcularEsperadoPorMetodo($caja, $metodos);
            if ($metodo?->es_efectivo && ($esperados[$metodo->id_metod] ?? 0) < (float) $s->monto_aprobado) {
                throw ValidationException::withMessages(['fkcaja' => 'La caja seleccionada no tiene efectivo suficiente para registrar esta devolución.']);
            }
            // El egreso aprobado entra en los cierres existentes por método, una sola vez.
            $gasto = Gasto::create(['fksede' => $venta->fksede, 'fkuser' => $caja->fkuser, 'fkcaja' => $caja->id_caja, 'fkmetodo' => $data['fkmetodo'], 'gas_fecha' => today(), 'gas_concepto' => 'Devolución de venta #'.$venta->id_venta, 'gas_monto' => $s->monto_aprobado, 'estado' => 'aprobado', 'aprobado_por' => auth()->id(), 'fecha_aprobacion' => now(), 'gas_comprobante' => $data['referencia']]);
            $d = Devolucion::create(['fksolicitud' => $s->id_solicitud, 'fkgasto' => $gasto->id_gasto, 'registrado_por' => auth()->id(), 'monto' => $s->monto_aprobado, 'destinatario' => $data['destinatario'], 'documento' => $data['documento'], 'referencia' => $data['referencia']]);
            app(AuditService::class)->registrarCreacion('cancelaciones', 'Devolucion', $d->id_devolucion, $d->toArray());
            app(AuditService::class)->registrarCreacion('gastos', 'Gasto', $gasto->id_gasto, $gasto->toArray());

            return $d;
        });
    }
}
