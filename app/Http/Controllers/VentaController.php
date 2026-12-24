<?php

namespace App\Http\Controllers;

use App\Http\Requests\VentaRequest;
use App\Models\Alumno;
use App\Models\Membresia;
use App\Models\MetodoPago;
use App\Models\Producto;
use App\Models\Sede;
use App\Models\Venta;
use App\Services\AuditService;
use App\Services\CashClosingService;
use App\Services\CommissionService;
use App\Services\InventoryReservationService;
use App\Services\SaleService;
use Illuminate\Http\Request;

class VentaController extends Controller
{
    protected SaleService $saleService;

    protected AuditService $auditService;

    public function __construct(
        SaleService $saleService,
        AuditService $auditService,
        private readonly CashClosingService $cashClosingService,
        private readonly InventoryReservationService $inventario,
        private readonly CommissionService $commissionService
    ) {
        $this->saleService = $saleService;
        $this->auditService = $auditService;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Venta::class);

        $query = Venta::with([
            'alumno',
            'user',
            'sede',
            'metodo',
            'producto',
            'eventoInscripcion.alumno',
            'eventoInscripcion.evento',
        ]);

        // Solo los usuarios con rol Local están asociados a una sede.
        if (auth()->user()->hasRole('Local') && auth()->user()->fksede) {
            $query->where('fksede', auth()->user()->fksede);
        }

        // Redes solo ve lo que él mismo registró.
        if (auth()->user()->hasRole('Redes')) {
            $query->where('fkusers', auth()->id());
        }

        if ($request->has('search') && $request->search) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->whereHas('alumno', function ($aq) use ($search) {
                    $aq->where('alum_nombre', 'like', '%'.$search.'%')
                        ->orWhere('alum_apellido', 'like', '%'.$search.'%')
                        ->orWhere('alum_numDoc', 'like', '%'.$search.'%');
                })->orWhereHas('eventoInscripcion', fn ($iq) => $iq->where('insc_nombre', 'like', '%'.$search.'%'));
            });
        }

        if ($request->has('tipo_venta') && $request->tipo_venta) {
            $query->where('tipo_venta', $request->tipo_venta);
        }

        if ($request->has('estado_venta') && $request->estado_venta) {
            $query->where('estado_venta', $request->estado_venta);
        }

        if ($request->has('estado_pago') && $request->estado_pago) {
            $query->where('estado_pago', $request->estado_pago);
        }

        $ventas = $query->orderByDesc('updated_at')->paginate(15);
        $cajaPropiaAbierta = $this->cashClosingService->cajaOperativaDe(auth()->id());
        $bloqueoCaja = $cajaPropiaAbierta ? null : $this->cashClosingService->impedimentoAperturaDe(auth()->id());
        $sedes = Sede::where('sede_estado', true)->orderBy('sede_nombre')->get(['id_sede', 'sede_nombre']);

        if ($request->expectsJson()) {
            return response()->json($ventas);
        }

        return view('ventas.index', compact('ventas', 'cajaPropiaAbierta', 'bloqueoCaja', 'sedes'));
    }

    public function store(VentaRequest $request)
    {
        $this->authorize('create', Venta::class);

        $caja = $this->cashClosingService->cajaOperativaDe(auth()->id());

        if (! $caja) {
            $mensaje = $this->cashClosingService->impedimentoAperturaDe(auth()->id())
                ?? 'Debes aperturar tu caja antes de registrar una venta.';

            if ($request->expectsJson()) {
                return response()->json(['success' => false, 'message' => $mensaje], 422);
            }

            return redirect()->back()->withErrors(['error' => $mensaje])->withInput();
        }

        $data = $request->validated();
        $data['fkusers'] = auth()->id();
        // La sede de inscripción se elige en la venta de membresía;
        // productos y rápida operan con stock de la sede del empleado.
        $data['fksede'] = ($data['tipo_venta'] === 'membresia' && ! empty($data['fksede']))
            ? (int) $data['fksede']
            : auth()->user()->fksede;
        $data['fkcaja'] = $caja->id_caja;

        try {
            $venta = null;

            switch ($data['tipo_venta']) {
                case 'producto':
                    $venta = $this->saleService->crearVentaProducto($data);
                    break;
                case 'membresia':
                    $venta = $this->saleService->crearVentaMembresia($data);
                    break;
                case 'rapida':
                    $venta = $this->saleService->crearVentaRapida($data);
                    break;
            }

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'Venta registrada exitosamente',
                    'venta' => $venta->load(['alumno', 'metodo', 'producto']),
                ], 201);
            }

            return redirect()->route('ventas.index')
                ->with('success', 'Venta registrada exitosamente');

        } catch (\Exception $e) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], 422);
            }

            return redirect()->back()
                ->withErrors(['error' => $e->getMessage()])
                ->withInput();
        }
    }

    public function destroy(Request $request, $id)
    {
        return $this->anular($request, $id);
    }

    public function anular(Request $request, $id)
    {
        $venta = Venta::with(['detalles.producto', 'comisiones'])->findOrFail($id);
        $this->authorize('delete', $venta);

        return redirect()->route('cancelaciones.index', ['venta' => $venta->id_venta])
            ->with('info', 'Solicita la cancelación para que el administrador la revise.');
    }

    public function datosVentaRapida()
    {
        $metodos = MetodoPago::all(['id_metod', 'metod_nombre']);

        return response()->json([
            'metodos' => $metodos,
        ]);
    }

    public function datosVentaProducto()
    {
        $metodos = MetodoPago::all(['id_metod', 'metod_nombre']);

        return response()->json([
            'metodos' => $metodos,
        ]);
    }

    public function datosVentaMembresia()
    {
        $metodos = MetodoPago::all(['id_metod', 'metod_nombre']);

        return response()->json([
            'metodos' => $metodos,
        ]);
    }

    public function buscarAlumnos(Request $request)
    {
        $q = trim((string) $request->input('q'));
        if (! preg_match('/^\d{3,20}$/', $q)) {
            return response()->json([]);
        }

        $query = Alumno::where('alum_estado', true);
        if (auth()->user()->hasRole('Local') && auth()->user()->fksede) {
            $query->where('fksede', auth()->user()->fksede);
        }
        $query->where('alum_numDoc', 'like', "%{$q}%");

        return response()->json($query->with('apoderado')->orderBy('alum_numDoc')->limit(10)->get([
            'id_alumno', 'alum_nombre', 'alum_apellido', 'alum_numDoc', 'alum_telefo', 'fecha_nac',
        ])->map(function ($alumno) {
            $datos = $alumno->only(['id_alumno', 'alum_nombre', 'alum_apellido', 'alum_numDoc', 'alum_telefo']);
            $datos['autorizacion_pendiente'] = ! app(\App\Services\GuardianService::class)->autorizado($alumno);

            return $datos;
        }));
    }

    public function buscarProductos(Request $request)
    {
        $q = trim((string) $request->input('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        $sedeId = (int) auth()->user()->fksede;

        $productos = Producto::where('productos.prod_estado', true)
            ->where('prod_nombre', 'like', "%{$q}%")
            ->join('producto_sede', function ($join) use ($sedeId) {
                $join->on('producto_sede.fkproducto', '=', 'productos.id_productos')
                    ->where('producto_sede.fksede', $sedeId)
                    ->where('producto_sede.estado', true);
            })
            ->orderBy('prod_nombre')
            ->limit(10)
            ->get(['productos.id_productos', 'prod_nombre', 'prod_precio', 'producto_sede.stock as prod_cantidad'])
            ->map(function (Producto $producto) {
                $producto->setAttribute('disponible', $producto->prod_cantidad > 0);

                return $producto;
            });

        return response()->json($productos);
    }

    public function buscarMembresias(Request $request)
    {
        $q = trim((string) $request->input('q'));
        if (mb_strlen($q) < 2) {
            return response()->json([]);
        }

        return response()->json(
            Membresia::where('estado', 'A')
                ->where('mem_nombre', 'like', "%{$q}%")
                ->orderBy('mem_nombre')
                ->limit(10)
                ->get([
                    'id_mem', 'mem_nombre', 'mem_precio', 'mem_duracion',
                    'modalidad', 'fecha_inicio_fija', 'fecha_fin_fija',
                ])
        );
    }
}
