<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\CategoriaGasto;
use App\Models\Evento;
use App\Models\Sede;
use App\Models\User;
use App\Services\CashClosingService;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    protected ReportService $reportService;

    protected CashClosingService $cashClosingService;

    public function __construct(ReportService $reportService, CashClosingService $cashClosingService)
    {
        $this->reportService = $reportService;
        $this->cashClosingService = $cashClosingService;
    }

    public function index(Request $request)
    {
        $this->authorizeReporte();

        $tipos = ['ventas' => 'Ventas', 'membresias' => 'Membresías', 'productos' => 'Productos', 'comisiones' => 'Comisiones', 'gastos' => 'Gastos', 'caja' => 'Caja', 'eventos' => 'Eventos', 'vencimientos' => 'Vencimientos'];
        $request->validate(['tipo' => 'nullable|in:'.implode(',', array_keys($tipos)), 'cargar' => 'nullable|in:1', 'columnas' => 'sometimes|array', 'columnas.*' => 'integer']);
        $tipo = $request->input('tipo');
        $campos = [];
        $headings = $rows = [];
        $preview = null;
        $opcionesEstado = match ($tipo) {
            'membresias' => ['activa' => 'Activa', 'por_vencer' => 'Por vencer', 'vencida' => 'Vencida'],
            'gastos' => ['pendiente' => 'Pendiente', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado'],
            'vencimientos' => ['por_vencer' => 'Por vencer', 'vencido' => 'Vencido'],
            default => [],
        };
        if ($tipo) {
            [$campos] = $this->datosExportacion($tipo, array_fill_keys([...array_keys($tipos), 'cajas'], []));
        }
        if ($request->boolean('cargar')) {
            $request->validate([
                'tipo' => 'required|in:'.implode(',', array_keys($tipos)),
                'columnas' => 'required|array|min:1',
                'columnas.*' => 'required|integer|distinct|in:'.implode(',', array_keys($campos)),
                'fecha_inicio' => 'nullable|date_format:Y-m-d',
                'fecha_fin' => 'nullable|date_format:Y-m-d'.($request->filled('fecha_inicio') ? '|after_or_equal:fecha_inicio' : ''),
                'sede' => 'nullable|integer|exists:sedes,id_sede',
                'empleado' => 'nullable|integer|exists:users,id',
                'categoria' => 'nullable|integer|exists:'.($tipo === 'gastos' ? 'categorias_gasto' : 'categorias').',id_categoria',
                'estado' => 'nullable|in:'.implode(',', array_keys($opcionesEstado)),
                'mes' => 'nullable|integer|between:1,12',
                'anio' => 'nullable|integer|between:2000,2100',
                'tipo_venta' => 'nullable|in:producto,membresia,rapida,evento',
            ], ['columnas.required' => 'Selecciona al menos una columna.', 'columnas.*.in' => 'La columna no pertenece al reporte seleccionado.']);
            // Reutiliza los filtros y cálculos de cada reporte, nunca el export solicitado por URL.
            $consulta = Request::create('/', 'GET', $request->except(['export', 'columnas', 'tipo', 'cargar']));
            $vista = $this->{$tipo}($consulta)->getData();
            [$todosHeadings, $todasRows] = $this->datosExportacion($tipo, $tipo === 'eventos' ? ['eventos' => $vista['eventos']] : $vista['data']);
            $indices = array_map('intval', $request->input('columnas'));
            $headings = array_map(fn ($i) => $todosHeadings[$i], $indices);
            $rows = array_map(fn ($row) => array_map(fn ($i) => $row[$i], $indices), $todasRows);
            $preview = app(\App\Services\ReportPreviewService::class)->store($tipos[$tipo], $headings, $rows);
        }
        $sedes = $this->obtenerSedes();
        $empleados = $this->obtenerEmpleados();
        $categorias = $tipo === 'gastos' ? CategoriaGasto::orderBy('cat_nombre')->get() : Categoria::where('cat_estado', true)->orderBy('cat_nombre')->get();

        return view('reportes.constructor', compact('tipos', 'tipo', 'campos', 'headings', 'rows', 'preview', 'sedes', 'empleados', 'categorias', 'opcionesEstado'));
    }

    public function ventas(Request $request)
    {
        $this->authorizeReporte();

        $filtros = $request->only(['fecha_inicio', 'fecha_fin', 'sede', 'empleado', 'tipo_venta']);
        $sedeId = $this->filtrarSede($request->input('sede'));

        $data = $this->reportService->reporteVentas(
            $request->input('fecha_inicio'),
            $request->input('fecha_fin'),
            $sedeId,
            $request->input('empleado'),
            $request->input('tipo_venta')
        );

        $sedes = $this->obtenerSedes();
        $empleados = $this->obtenerEmpleados($sedeId);

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('ventas', $data, $filtros);
        }

        if ($request->input('export') === 'pdf') {
            return $this->exportarPdf('ventas', $data, $filtros);
        }

        return view('reportes.ventas', compact('data', 'sedes', 'empleados', 'filtros'));
    }

    public function membresias(Request $request)
    {
        $this->authorizeReporte();

        $sedeId = $this->filtrarSede($request->input('sede'));

        $data = $this->reportService->reporteMembresias(
            $request->input('estado'),
            $sedeId
        );

        $sedes = $this->obtenerSedes();

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('membresias', $data, []);
        }

        return view('reportes.membresias', compact('data', 'sedes'));
    }

    public function productos(Request $request)
    {
        $this->authorizeReporte();

        $sedeId = $this->filtrarSede($request->input('sede'));

        $data = $this->reportService->reporteProductos(
            $sedeId,
            $request->input('categoria')
        );

        $sedes = $this->obtenerSedes();
        $categorias = Categoria::where('cat_estado', true)->select('id_categoria', 'cat_nombre')->distinct()->orderBy('cat_nombre')->get();

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('productos', $data, []);
        }

        return view('reportes.productos', compact('data', 'sedes', 'categorias'));
    }

    public function comisiones(Request $request)
    {
        $this->authorizeReporte();

        $data = $this->reportService->reporteComisiones(
            $request->input('fecha_inicio'),
            $request->input('fecha_fin'),
            $request->input('empleado')
        );

        $empleados = $this->obtenerEmpleados();

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('comisiones', $data, []);
        }

        return view('reportes.comisiones', compact('data', 'empleados'));
    }

    public function gastos(Request $request)
    {
        $this->authorizeReporte();

        $sedeId = $this->filtrarSede($request->input('sede'));

        $data = $this->reportService->reporteGastos(
            $request->input('fecha_inicio'),
            $request->input('fecha_fin'),
            $sedeId,
            $request->input('categoria'),
            $request->input('estado')
        );

        $sedes = $this->obtenerSedes();
        $categorias = CategoriaGasto::select('id_categoria', 'cat_nombre')->distinct()->orderBy('cat_nombre')->get();

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('gastos', $data, []);
        }

        return view('reportes.gastos', compact('data', 'sedes', 'categorias'));
    }

    public function caja(Request $request)
    {
        $this->authorizeReporte();

        // Marcamos cajas vencidas antes de consultar el reporte.
        $this->cashClosingService->marcarVencidas();

        $sedeId = $this->filtrarSede($request->input('sede'));

        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin = $request->input('fecha_fin');

        // Por defecto mostramos el día actual para evitar que montos de días
        // anteriores sigan apareciendo sin filtro. Se puede ver todo con
        // el parámetro "todos=1".
        if (! $request->boolean('todos') && ($fechaInicio === null || $fechaInicio === '') && ($fechaFin === null || $fechaFin === '')) {
            $fechaInicio = today()->format('Y-m-d');
            $fechaFin = today()->format('Y-m-d');
        }

        $data = $this->reportService->reporteCaja(
            $fechaInicio ?: null,
            $fechaFin ?: null,
            $sedeId,
            $request->input('empleado')
        );

        $sedes = $this->obtenerSedes();
        $empleados = $this->obtenerEmpleados($sedeId);

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('caja', $data, []);
        }

        return view('reportes.caja', compact('data', 'sedes', 'empleados', 'fechaInicio', 'fechaFin'));
    }

    public function vencimientos(Request $request)
    {
        $this->authorizeReporte();

        $sedeId = $this->filtrarSede($request->input('sede'));

        $data = $this->reportService->reporteVencimientos(
            $request->input('mes'),
            $request->input('anio'),
            $sedeId,
            $request->input('estado')
        );

        $sedes = $this->obtenerSedes();

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('vencimientos', $data, []);
        }

        return view('reportes.vencimientos', compact('data', 'sedes'));
    }

    public function eventos(Request $request)
    {
        $this->authorizeReporte();

        $sedeId = $this->filtrarSede($request->input('sede'));
        $fechaInicio = $request->input('fecha_inicio');
        $fechaFin = $request->input('fecha_fin');

        $query = Evento::with([
            'sede',
            'inscripciones.venta' => fn ($q) => $q->withSum('abonos as abonos_total', 'monto'),
        ])
            ->withCount(['inscripciones as pagados_count' => fn ($q) => $q->where('insc_estado_pago', 'completo'),
                'inscripciones as asistieron_count' => fn ($q) => $q->where('insc_asistio', true),
                'inscripciones as inscritos_count'])
            ->orderByDesc('event_fecha');

        if ($sedeId) {
            $query->where('fksede', $sedeId);
        }
        if ($fechaInicio) {
            $query->whereDate('event_fecha', '>=', $fechaInicio);
        }
        if ($fechaFin) {
            $query->whereDate('event_fecha', '<=', $fechaFin);
        }

        $eventos = $query->get();

        $eventos->each(function (Evento $evento) {
            $evento->setAttribute('recaudado', $evento->inscripciones->sum(function ($inscripcion) {
                if ($inscripcion->venta) {
                    return (float) ($inscripcion->venta->abonos_total ?? 0);
                }

                // Inscripciones históricas pagadas antes de integrarse con ventas.
                return $inscripcion->insc_estado_pago === 'completo'
                    ? (float) $inscripcion->insc_monto
                    : 0.0;
            }));
        });

        $totales = [
            'eventos' => $eventos->count(),
            'inscritos' => $eventos->sum('inscritos_count'),
            'pagados' => $eventos->sum('pagados_count'),
            'asistieron' => $eventos->sum('asistieron_count'),
            'recaudado' => $eventos->sum('recaudado'),
        ];

        $sedes = $this->obtenerSedes();

        return view('reportes.eventos', compact('eventos', 'sedes', 'totales', 'fechaInicio', 'fechaFin'));
    }

    protected function authorizeReporte(): void
    {
        $user = auth()->user();
        if (! $user->hasRole('Administrador')) {
            abort(403, 'No tienes permiso para acceder a los reportes.');
        }
    }

    protected function filtrarSede(?int $sedeId): ?int
    {
        if (auth()->user()->hasRole('Administrador')) {
            return $sedeId;
        }

        return auth()->user()->fksede;
    }

    protected function obtenerSedes()
    {
        if (auth()->user()->hasRole('Administrador')) {
            return Sede::where('sede_estado', true)->select('id_sede', 'sede_nombre')->distinct()->orderBy('sede_nombre')->get();
        }

        return Sede::where('id_sede', auth()->user()->fksede)->get();
    }

    protected function obtenerEmpleados(?int $sedeId = null)
    {
        $query = User::where('estado', true);

        if ($sedeId) {
            $query->where('fksede', $sedeId);
        } elseif (! auth()->user()->hasRole('Administrador')) {
            $query->where('fksede', auth()->user()->fksede);
        }

        return $query->select('id', 'name', 'fksede')->distinct()->orderBy('name')->get();
    }

    protected function exportarExcel(string $tipo, array $data, array $filtros)
    {
        [$headings, $rows] = $this->datosExportacion($tipo, $data);

        $export = new \App\Exports\ArrayReportExport($headings, $rows);
        $filename = $tipo.'_'.date('Y-m-d').'.xlsx';

        return \Maatwebsite\Excel\Facades\Excel::download($export, $filename);
    }

    protected function datosExportacion(string $tipo, array $data): array
    {
        return match ($tipo) {
            'ventas' => $this->exportarVentas($data),
            'caja' => $this->exportarCaja($data),
            'gastos' => $this->exportarGastos($data),
            'comisiones' => $this->exportarComisiones($data),
            'productos' => $this->exportarProductos($data),
            'membresias' => $this->exportarMembresias($data),
            'vencimientos' => $this->exportarVencimientos($data),
            'eventos' => $this->exportarEventos($data),
            default => [[], []],
        };
    }

    protected function exportarVentas(array $data): array
    {
        $headings = ['ID', 'Fecha', 'Tipo', 'Alumno', 'Producto/Membresia', 'Total', 'Pagado', 'Saldo', 'Metodo', 'Empleado', 'Sede'];
        $rows = [];
        foreach ($data['ventas'] as $v) {
            $rows[] = [
                $v->id_venta,
                $v->created_at?->format('d/m/Y H:i'),
                $v->tipo_venta,
                $v->cliente_nombre,
                $v->tipo_venta === 'evento'
                    ? $v->concepto_descripcion
                    : ($v->producto->prod_nombre ?? $v->membresiaAlumno?->membresia?->mem_nombre ?? '-'),
                (float) $v->venta_total,
                (float) $v->monto_pagado,
                (float) $v->saldo,
                $v->metodo->metod_nombre ?? '-',
                $v->user->name ?? '-',
                $v->sede->sede_nombre ?? '-',
            ];
        }

        return [$headings, $rows];
    }

    protected function exportarCaja(array $data): array
    {
        $headings = ['Empleado', 'Sede', 'Apertura', 'Cierre', 'Inicial', 'Esperado', 'Entregado', 'Diferencia', 'Estado'];
        $rows = [];
        foreach ($data['cajas'] as $c) {
            $rows[] = [
                $c->usuario->name ?? '-',
                $c->sede->sede_nombre ?? '-',
                $c->fecha_apertura?->format('d/m/Y H:i'),
                $c->fecha_cierre?->format('d/m/Y H:i') ?? '-',
                (float) $c->monto_inicial,
                (float) ($c->total_ingresos_esperado ?? 0),
                (float) ($c->monto_entregado ?? 0),
                (float) ($c->diferencia ?? 0),
                $c->estado,
            ];
        }

        return [$headings, $rows];
    }

    protected function exportarGastos(array $data): array
    {
        $headings = ['Fecha', 'Concepto', 'Monto', 'Estado', 'Categoria', 'Sede', 'Registrado por'];
        $rows = [];
        foreach ($data['gastos'] as $g) {
            $rows[] = [
                $g->gas_fecha ? \Carbon\Carbon::parse($g->gas_fecha)->format('d/m/Y') : '-',
                $g->gas_concepto,
                (float) $g->gas_monto,
                $g->estado,
                $g->categoria->cat_nombre ?? '-',
                $g->sede->sede_nombre ?? '-',
                $g->user->name ?? '-',
            ];
        }

        return [$headings, $rows];
    }

    protected function exportarComisiones(array $data): array
    {
        $headings = ['Beneficiario', 'Tipo', 'Base', 'Penalizacion', 'Final', 'Estado'];
        $rows = [];
        foreach ($data['comisiones'] as $c) {
            $rows[] = [
                $c->usuario->name ?? '-',
                $c->tipo ?? '-',
                (float) $c->comision_base,
                (float) $c->penalizacion,
                (float) $c->comision_final,
                $c->estado,
            ];
        }

        return [$headings, $rows];
    }

    protected function exportarProductos(array $data): array
    {
        $headings = ['Codigo', 'Nombre', 'Precio', 'Stock', 'Minimo', 'Categoria', 'Estado'];
        $rows = [];
        foreach ($data['productos'] as $p) {
            $rows[] = [
                $p->prod_codigo,
                $p->prod_nombre,
                (float) $p->prod_precio,
                (int) $p->stock_mostrar,
                (int) $p->prod_stock_minimo,
                $p->categoria->cat_nombre ?? '-',
                $p->prod_estado ? 'Activo' : 'Inactivo',
            ];
        }

        return [$headings, $rows];
    }

    protected function exportarMembresias(array $data): array
    {
        $headings = ['Alumno', 'Membresia', 'Inicio', 'Fin', 'Precio vendido', 'Estado'];
        $rows = [];
        foreach ($data['membresias'] as $m) {
            $rows[] = [
                $m->alumno->nombreCompleto ?? '-',
                $m->membresia->mem_nombre ?? '-',
                $m->fecha_inicio ? \Carbon\Carbon::parse($m->fecha_inicio)->format('d/m/Y') : '-',
                $m->fecha_fin ? \Carbon\Carbon::parse($m->fecha_fin)->format('d/m/Y') : '-',
                (float) $m->precio_vendido,
                $m->estado,
            ];
        }

        return [$headings, $rows];
    }

    protected function exportarVencimientos(array $data): array
    {
        $headings = ['Alumno', 'Membresia', 'Vencimiento', 'Estado'];
        $rows = [];
        foreach ($data['vencimientos'] as $v) {
            $rows[] = [
                $v->alumno->nombreCompleto ?? '-',
                $v->membresia->mem_nombre ?? '-',
                $v->fecha_fin ? \Carbon\Carbon::parse($v->fecha_fin)->format('d/m/Y') : '-',
                $v->estado,
            ];
        }

        return [$headings, $rows];
    }

    protected function exportarEventos(array $data): array
    {
        $headings = ['Evento', 'Fecha', 'Inscritos', 'Pagados', 'Asistieron', 'Recaudado'];
        $rows = [];
        foreach ($data['eventos'] ?? [] as $e) {
            $rows[] = [
                $e->event_nombre ?? '-',
                $e->event_fecha?->format('d/m/Y'),
                (int) ($e->inscritos_count ?? 0),
                (int) ($e->pagados_count ?? 0),
                (int) ($e->asistieron_count ?? 0),
                (float) ($e->recaudado ?? 0),
            ];
        }

        return [$headings, $rows];
    }

    protected function exportarPdf(string $tipo, array $data, array $filtros)
    {
        $viewName = 'reportes.pdf.'.$tipo;

        if (! view()->exists($viewName)) {
            abort(404, 'Vista PDF no disponible para este reporte.');
        }

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView($viewName, compact('data', 'filtros'));
        $filename = $tipo.'_'.date('Y-m-d').'.pdf';

        return $pdf->download($filename);
    }
}
