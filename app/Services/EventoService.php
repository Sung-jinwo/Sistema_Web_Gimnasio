<?php

namespace App\Services;

use App\Models\Abono;
use App\Models\Caja;
use App\Models\Cuota;
use App\Models\Evento;
use App\Models\EventoInscripcion;
use App\Models\Sede;
use App\Models\User;
use App\Models\Venta;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class EventoService
{
    public function __construct(
        private readonly PaymentService $paymentService,
        private readonly CashClosingService $cashClosingService,
        private readonly AuditService $auditService,
    ) {}

    public function inscribir(Evento $evento, array $data, ?int $userId = null, ?Caja $cajaOperativa = null): EventoInscripcion
    {
        return DB::transaction(function () use ($evento, $data, $userId, $cajaOperativa) {
            app(GuardianService::class)->exigirAutorizacion($data['fkalum'] ?? null);
            $userId ??= auth()->id();
            $evento = Evento::lockForUpdate()->findOrFail($evento->id_evento);

            if ($evento->event_estado !== 'A') {
                throw ValidationException::withMessages(['evento' => 'No se puede inscribir en un evento inactivo.']);
            }

            if (empty($data['fkalum']) && empty($data['insc_nombre'])) {
                throw ValidationException::withMessages(['insc_nombre' => 'Indique un alumno o un nombre.']);
            }

            if ($evento->event_cupo && $evento->inscripciones()->whereDoesntHave('venta', fn ($q) => $q->where('estado_venta', 'anulado'))->count() >= $evento->event_cupo) {
                throw ValidationException::withMessages(['cupo' => 'Se alcanzó el cupo del evento.']);
            }

            $monto = array_key_exists('insc_monto', $data)
                ? round((float) $data['insc_monto'], 2)
                : round((float) $evento->event_precio, 2);
            $monto = max(0, $monto);
            $esGratuito = $monto <= 0;

            $estadoPago = $esGratuito ? 'completo' : ($data['insc_estado_pago'] ?? 'pendiente');
            if (! in_array($estadoPago, ['completo', 'pendiente'], true)) {
                throw ValidationException::withMessages(['insc_estado_pago' => 'Seleccione un estado de pago válido.']);
            }

            $metodoId = $data['fkmetodo'] ?? null;
            $caja = null;
            $cobraAhora = ! $esGratuito && $estadoPago === 'completo';

            if ($cobraAhora) {
                if (empty($metodoId)) {
                    throw ValidationException::withMessages(['fkmetodo' => 'Seleccione un método de pago para registrar el cobro de la inscripción.']);
                }
                $caja = $this->resolverCaja($userId, $cajaOperativa);
            }

            $inscripcion = EventoInscripcion::create([
                'fk_evento' => $evento->id_evento,
                'fkalum' => $data['fkalum'] ?? null,
                'insc_nombre' => $data['insc_nombre'] ?? null,
                'insc_telefono' => $data['insc_telefono'] ?? null,
                'insc_monto' => $monto,
                'insc_estado_pago' => $estadoPago,
                'fkmetodo' => $cobraAhora ? (int) $metodoId : null,
                'insc_asistio' => false,
                'fkuser' => $userId,
            ]);

            if (! $esGratuito) {
                $venta = $this->crearVentaEvento(
                    $evento,
                    $inscripcion,
                    $monto,
                    $estadoPago,
                    $metodoId ? (int) $metodoId : null,
                    $caja,
                    (int) $userId,
                    $data
                );
                $inscripcion->update(['fkventa' => $venta->id_venta]);
            }

            return $inscripcion->fresh(['alumno', 'metodo', 'venta']);
        });
    }

    public function registrarPago(EventoInscripcion $inscripcion, array $data, int $userId): Abono
    {
        return DB::transaction(function () use ($inscripcion, $data, $userId) {
            $inscripcion = EventoInscripcion::with(['evento', 'venta'])
                ->lockForUpdate()
                ->findOrFail($inscripcion->id_inscripcion);

            $monto = round((float) ($data['monto'] ?? 0), 2);
            if ($monto <= 0) {
                throw ValidationException::withMessages(['monto' => 'El monto del pago debe ser mayor a cero.']);
            }
            if (empty($data['fkmetodo'])) {
                throw ValidationException::withMessages(['fkmetodo' => 'Seleccione un método de pago.']);
            }

            $evento = $inscripcion->evento;
            if (! $evento) {
                throw ValidationException::withMessages(['evento' => 'La inscripción no tiene un evento válido.']);
            }

            $venta = $inscripcion->venta;
            if (! $venta && $inscripcion->insc_estado_pago === 'completo') {
                throw ValidationException::withMessages(['monto' => 'La inscripción ya está pagada.']);
            }
            if ($venta && $venta->estado_venta === 'anulado') {
                throw ValidationException::withMessages(['monto' => 'La venta de esta inscripción está anulada.']);
            }

            $caja = $this->resolverCaja($userId);

            if (! $venta) {
                $montoPendiente = max(0, (float) $inscripcion->insc_monto);
                if ($montoPendiente <= 0) {
                    $inscripcion->update(['insc_estado_pago' => 'completo']);
                    throw ValidationException::withMessages(['monto' => 'La inscripción no tiene saldo pendiente.']);
                }
                $venta = $this->crearVentaEvento(
                    $evento,
                    $inscripcion,
                    $montoPendiente,
                    'pendiente',
                    null,
                    null,
                    $userId,
                    []
                );
                $inscripcion->update(['fkventa' => $venta->id_venta]);
            }

            $saldo = (float) $venta->saldo;
            if ($saldo <= 0) {
                $inscripcion->update(['insc_estado_pago' => 'completo']);
                throw ValidationException::withMessages(['monto' => 'La inscripción ya está pagada.']);
            }
            if ($monto > $saldo + 0.0001) {
                throw ValidationException::withMessages([
                    'monto' => 'El pago no puede exceder el saldo pendiente (S/ '.number_format($saldo, 2).').',
                ]);
            }

            return $this->paymentService->registrarAbono($venta->id_venta, [
                'monto' => $monto,
                'fkmetodo' => (int) $data['fkmetodo'],
                'fksede' => $venta->fksede,
                'fkcaja' => $caja->id_caja,
                'fkuser' => $userId,
                'fecha_abono' => $data['fecha_abono'] ?? now(),
                'num_comprobante' => $data['num_comprobante'] ?? null,
                'observacion' => $data['observacion'] ?? 'Pago de inscripción a evento: '.$evento->event_nombre,
            ]);
        });
    }

    public function eliminarInscripcion(EventoInscripcion $inscripcion): void
    {
        DB::transaction(function () use ($inscripcion) {
            $inscripcion = EventoInscripcion::with('venta')
                ->lockForUpdate()
                ->findOrFail($inscripcion->id_inscripcion);
            $venta = $inscripcion->venta;

            if ($venta && ($venta->abonos()->exists() || $venta->comisiones()->exists() || \App\Models\SolicitudCancelacion::where('fkventa', $venta->id_venta)->exists())) {
                throw ValidationException::withMessages([
                    'inscripcion' => 'No se puede eliminar una inscripción con pagos o solicitudes de cancelación. Se conserva su historial.',
                ]);
            }

            if ($venta) {
                $inscripcion->update(['fkventa' => null]);
            }

            $inscripcion->delete();

            if ($venta) {
                $venta->delete();
            }
        });
    }

    public function eliminarEvento(Evento $evento): void
    {
        DB::transaction(function () use ($evento) {
            $evento = Evento::lockForUpdate()->findOrFail($evento->id_evento);
            $inscripciones = $evento->inscripciones()->with('venta')->get();

            foreach ($inscripciones as $inscripcion) {
                $venta = $inscripcion->venta;
                if ($venta && ($venta->abonos()->exists() || $venta->comisiones()->exists() || \App\Models\SolicitudCancelacion::where('fkventa', $venta->id_venta)->exists())) {
                    throw ValidationException::withMessages([
                        'evento' => 'No se puede eliminar el evento porque tiene inscripciones con pagos o solicitudes de cancelación.',
                    ]);
                }
            }

            $ventaIds = $inscripciones->pluck('venta')
                ->filter()
                ->pluck('id_venta')
                ->unique()
                ->values();

            if ($ventaIds->isNotEmpty()) {
                $evento->inscripciones()->update(['fkventa' => null]);
            }

            $evento->delete();

            if ($ventaIds->isNotEmpty()) {
                Venta::whereIn('id_venta', $ventaIds)->delete();
            }
        });
    }

    private function crearVentaEvento(
        Evento $evento,
        EventoInscripcion $inscripcion,
        float $monto,
        string $estadoPago,
        ?int $metodoId,
        ?Caja $caja,
        int $userId,
        array $data
    ): Venta {
        $usuario = User::find($userId);
        $sedeId = $evento->fksede
            ?? $usuario?->fksede
            ?? Sede::orderBy('id_sede')->value('id_sede');

        if (! $sedeId) {
            throw ValidationException::withMessages(['fksede' => 'No hay una sede disponible para registrar la venta del evento.']);
        }

        $esCompleto = $estadoPago === 'completo';
        $fechaAcordada = null;

        if (! $esCompleto) {
            $fechaEvento = $evento->event_fecha ? $evento->event_fecha->copy()->startOfDay() : today();
            $fechaAcordada = $fechaEvento->greaterThan(today())
                ? $fechaEvento->toDateString()
                : today()->toDateString();
        }

        $observacion = 'Inscripción a evento: '.$evento->event_nombre;
        if (! $inscripcion->fkalum && $inscripcion->insc_nombre) {
            $observacion .= ' ('.$inscripcion->insc_nombre.')';
        }

        $venta = Venta::create([
            'fkalum' => $inscripcion->fkalum,
            'fkusers' => $userId,
            'fksede' => $sedeId,
            'fkcaja' => $esCompleto ? $caja?->id_caja : null,
            'fkmetodo' => $esCompleto ? $metodoId : null,
            'tipo_venta' => 'evento',
            'estado_venta' => 'completado',
            'estado_pago' => $esCompleto ? 'pagado' : 'pendiente',
            'venta_total' => $monto,
            'venta_descuento' => 0,
            'monto_pagado' => $esCompleto ? $monto : 0,
            'saldo' => $esCompleto ? 0 : $monto,
            'fecha_acordada' => $fechaAcordada,
            'pagada_at' => $esCompleto ? now() : null,
            'venta_fecha' => today(),
            'observacion' => $observacion,
        ]);

        if ($esCompleto) {
            $this->paymentService->registrarCobroInicial($venta, [[
                'monto' => $monto,
                'fkmetodo' => (int) $metodoId,
            ]], [
                'num_comprobante' => $data['num_comprobante'] ?? null,
            ]);
        } else {
            Cuota::create([
                'fkventa' => $venta->id_venta,
                'numero_cuota' => 1,
                'monto' => $monto,
                'monto_pagado' => 0,
                'saldo' => $monto,
                'fecha_acordada' => $fechaAcordada,
                'estado' => 'pendiente',
            ]);
        }

        $this->auditService->registrarCreacion('eventos', 'Venta', $venta->id_venta, $venta->toArray(), $userId);

        return $venta;
    }

    private function resolverCaja(?int $userId, ?Caja $cajaOperativa = null): Caja
    {
        if ($cajaOperativa) {
            $caja = Caja::find($cajaOperativa->id_caja);
            if ($caja && $caja->estado === 'abierta') {
                return $caja;
            }
        }

        if (! $userId) {
            throw ValidationException::withMessages(['caja' => 'Debes iniciar sesión para registrar cobros.']);
        }

        $caja = $this->cashClosingService->cajaOperativaDe($userId);
        if (! $caja) {
            throw ValidationException::withMessages([
                'caja' => 'Debes aperturar tu caja antes de registrar el cobro de una inscripción.',
            ]);
        }

        return $caja;
    }
}
