<?php

namespace App\Http\Controllers;

use App\Models\Caja;
use App\Models\Comision;
use App\Models\Gasto;
use App\Models\User;
use App\Services\AuditService;
use App\Services\CashClosingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CajaController extends Controller
{
    protected CashClosingService $cashClosingService;

    public function __construct(CashClosingService $cashClosingService, private readonly AuditService $auditService)
    {
        $this->cashClosingService = $cashClosingService;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Caja::class);

        $esAdmin = auth()->user()->hasRole('Administrador');
        $this->cashClosingService->marcarVencidas($esAdmin ? null : auth()->id());
        $cajaPropiaAbierta = $this->cashClosingService->cajaOperativaDe(auth()->id());
        $bloqueoApertura = $this->cashClosingService->impedimentoAperturaDe(auth()->id());
        $cajasPendientesCierre = Caja::with(['usuario', 'sede'])
            ->where('estado', 'pendiente_cierre')
            ->when(! $esAdmin, fn ($query) => $query->where('fkuser', auth()->id()))
            ->orderBy('fecha_operativa')
            ->orderBy('fecha_apertura')
            ->get();
        $pendientesCierre = $cajasPendientesCierre->count();
        $cajasAbiertasHoy = Caja::whereDate('fecha_operativa', \App\Services\CashClosingService::fechaOperativaActual())
            ->where('estado', 'abierta')
            ->when(! $esAdmin, fn ($query) => $query->where('fkuser', auth()->id()))
            ->count();
        ['cajas' => $cajas, 'fechaOperativa' => $fechaOperativa, 'empleados' => $empleados] = $this->datosHistorial($request, $esAdmin);

        if ($request->expectsJson()) {
            return response()->json([
                'caja_propia_abierta' => $cajaPropiaAbierta,
                'bloqueo_apertura' => $bloqueoApertura,
                'pendientes_cierre' => $pendientesCierre,
                'cajas_pendientes_cierre' => $cajasPendientesCierre,
                'cajas_abiertas_hoy' => $cajasAbiertasHoy,
                'cajas' => $cajas,
                'fecha_operativa' => $fechaOperativa,
            ]);
        }

        return $this->renderizarVista('caja.index', compact(
            'cajaPropiaAbierta', 'bloqueoApertura', 'pendientesCierre', 'cajasPendientesCierre',
            'cajasAbiertasHoy', 'esAdmin', 'cajas', 'fechaOperativa', 'empleados'
        ));
    }

    public function historial(Request $request)
    {
        $this->authorize('viewAny', Caja::class);

        $esAdmin = auth()->user()->hasRole('Administrador');
        $this->cashClosingService->marcarVencidas($esAdmin ? null : auth()->id());
        $datos = $this->datosHistorial($request, $esAdmin);

        if ($request->expectsJson()) {
            return response()->json([
                'cajas' => $datos['cajas'],
                'fecha_operativa' => $datos['fechaOperativa'],
            ]);
        }

        return redirect()->route('caja.index', $request->only(['fecha', 'empleado']));
    }

    private function datosHistorial(Request $request, bool $esAdmin): array
    {
        $fechaOperativa = $request->filled('fecha')
            ? $request->date('fecha')->toDateString()
            : today()->toDateString();
        $query = Caja::with(['usuario', 'sede', 'revisadaPor'])
            ->withCount([
                'gastos as gastos_pendientes_count' => fn ($q) => $q->where('estado', 'pendiente'),
                'comisiones as comisiones_sin_resolver_count' => fn ($q) => $q->whereIn('estado', Comision::ESTADOS_BLOQUEAN_CIERRE),
            ])
            ->whereDate('fecha_operativa', $fechaOperativa);

        if ($esAdmin && $request->filled('empleado')) {
            $query->where('fkuser', $request->integer('empleado'));
        } elseif (! $esAdmin) {
            $query->where('fkuser', auth()->id());
        }

        return [
            'cajas' => $query->orderByDesc('fecha_apertura')->paginate(15)->withQueryString(),
            'fechaOperativa' => $fechaOperativa,
            'empleados' => $esAdmin
                ? User::where('estado', true)
                    ->whereHas('roles', fn ($q) => $q->whereIn('name', ['Local', 'Redes']))
                    ->orderBy('name')
                    ->get(['id', 'name', 'fksede'])
                : collect(),
        ];
    }

    public function show(Caja $caja)
    {
        $this->authorize('view', $caja);

        $caja->load(['usuario', 'sede', 'revisadaPor']);
        $operaciones = $this->cashClosingService->obtenerOperaciones($caja);
        $ventas = $this->cashClosingService->calcularVentas($caja);
        $pagos = $this->cashClosingService->calcularPagos($caja);
        $gastos = $this->cashClosingService->calcularGastosAprobados($caja);
        $comisiones = $this->cashClosingService->calcularComisiones($caja);
        $montoEsperado = $caja->estado === 'cerrada'
            ? (float) $caja->total_ingresos_esperado
            : $this->cashClosingService->calcularMontoEsperado($caja);
        $gastosPendientes = Gasto::with(['categoria', 'metodo', 'user'])
            ->where('fkcaja', $caja->id_caja)
            ->where('estado', 'pendiente')
            ->orderBy('gas_fecha')
            ->get();
        $comisionesBloqueantes = $this->cashClosingService->comisionesBloqueantes($caja);
        $tienePendientes = $gastosPendientes->isNotEmpty() || $comisionesBloqueantes->isNotEmpty();

        return $this->renderizarVista('caja.show', compact(
            'caja', 'operaciones', 'ventas', 'pagos', 'gastos', 'comisiones',
            'montoEsperado', 'gastosPendientes', 'comisionesBloqueantes', 'tienePendientes'
        ));
    }

    public function apertura(Request $request)
    {
        $this->authorize('abrir', Caja::class);

        $request->validate([
            'monto_inicial' => 'required|numeric|min:0',
            'fksede' => auth()->user()->hasRole('Administrador') ? 'required|exists:sedes,id_sede' : 'nullable',
        ], [
            'monto_inicial.required' => 'El monto inicial es requerido.',
            'monto_inicial.numeric' => 'El monto inicial debe ser un número.',
            'monto_inicial.min' => 'El monto inicial no puede ser negativo.',
        ]);

        $sedeId = auth()->user()->hasRole('Administrador') ? $request->integer('fksede') : auth()->user()->fksede;
        try {
            $caja = DB::transaction(function () use ($request, $sedeId) {
                \App\Models\User::whereKey(auth()->id())->lockForUpdate()->firstOrFail();
                $impedimento = $this->cashClosingService->impedimentoAperturaDe(auth()->id());
                if ($impedimento) {
                    throw ValidationException::withMessages(['error' => $impedimento]);
                }

                return Caja::create([
                    'monto_inicial' => $request->monto_inicial,
                    'fkuser' => auth()->id(),
                    'fksede' => $sedeId,
                    'fecha_apertura' => now(),
                    'fecha_operativa' => \App\Services\CashClosingService::fechaOperativaActual(),
                    'estado' => 'abierta',
                ]);
            });
        } catch (ValidationException $e) {
            if ($request->expectsJson()) {
                return response()->json(['error' => $e->validator->errors()->first()], 422);
            }

            throw $e;
        }
        $this->auditService->registrarCreacion('caja', 'Caja', $caja->id_caja, $caja->toArray());

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Caja aperturada exitosamente.',
                'caja' => $caja,
            ], 201);
        }

        return redirect()->route('caja.index')
            ->with('success', 'Caja aperturada exitosamente.');
    }

    public function cierre(Request $request, $id)
    {
        $caja = Caja::findOrFail($id);
        $this->authorize('cerrar', $caja);

        $datos = $request->validate([
            'monto_entregado' => 'required|numeric|min:0',
            'observacion' => 'nullable|string|max:1000',
        ], [
            'monto_entregado.required' => 'Debes registrar el monto total entregado por el empleado.',
            'monto_entregado.numeric' => 'El monto entregado debe ser numérico.',
            'monto_entregado.min' => 'El monto entregado no puede ser negativo.',
        ]);

        $caja = $this->cashClosingService->cerrarCaja(
            $caja,
            (float) $datos['monto_entregado'],
            auth()->id(),
            $datos['observacion'] ?? null,
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Caja cerrada y entrega verificada.',
                'caja' => $caja,
            ]);
        }

        return redirect()->route('caja.show', $caja)
            ->with('success', 'Caja cerrada y entrega verificada.');
    }

    public function aprobar(Request $request, $id)
    {
        $caja = Caja::findOrFail($id);
        $this->authorize('aprobar', $caja);
        $datos = $request->validate(['observacion_revision' => 'nullable|string|max:1000']);
        $this->cashClosingService->aprobarCierre($caja, auth()->id(), $datos['observacion_revision'] ?? null);

        return redirect()->route('caja.show', $caja)
            ->with('success', 'Cierre de caja aprobado.');
    }

    public function observar(Request $request, $id)
    {
        $caja = Caja::findOrFail($id);
        $this->authorize('observar', $caja);
        $datos = $request->validate([
            'observacion_revision' => 'required|string|max:1000',
        ], ['observacion_revision.required' => 'Debes indicar el motivo de la observación.']);
        $this->cashClosingService->observarCierre($caja, auth()->id(), $datos['observacion_revision']);

        return redirect()->route('caja.show', $caja)
            ->with('warning', 'El cierre fue observado y debe corregirse.');
    }

    public function pdf($id)
    {
        $caja = Caja::findOrFail($id);
        $this->authorize('verPdf', $caja);

        $pdf = $this->cashClosingService->generarPdf($caja);

        return $pdf->download('cierre_caja_'.$caja->id_caja.'_'.date('Y-m-d').'.pdf');
    }

    public function anular(Request $request, $id)
    {
        $caja = Caja::findOrFail($id);
        $this->authorize('anular', $caja);
        $anteriores = $caja->toArray();

        $caja->update([
            'estado' => 'anulada',
            'observacion' => $request->input('observacion', 'Caja anulada por administrador.'),
        ]);
        $this->auditService->registrarEliminacion('caja', 'Caja', $caja->id_caja, $anteriores);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Caja anulada exitosamente.',
                'caja' => $caja,
            ]);
        }

        return redirect()->route('caja.index')
            ->with('success', 'Caja anulada exitosamente.');
    }
}
