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

    public function index()
    {
        $this->authorizeReporte();

        return view('reportes.index');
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

        $query = Evento::with('sede')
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

        $totales = [
            'eventos' => $eventos->count(),
            'inscritos' => $eventos->sum('inscritos_count'),
            'pagados' => $eventos->sum('pagados_count'),
            'asistieron' => $eventos->sum('asistieron_count'),
            'recaudado' => $eventos->sum(fn ($e) => $e->inscripciones->where('insc_estado_pago', 'completo')->sum('insc_monto')),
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
                $v->alumno->nombreCompleto ?? 'Venta rapida',
                $v->producto->prod_nombre ?? $v->membresiaAlumno?->membresia?->mem_nombre ?? '-',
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
                $g->gas_fecha?->format('d/m/Y'),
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
                (int) $p->prod_stock,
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
                $m->fecha_inicio?->format('d/m/Y'),
                $m->fecha_fin?->format('d/m/Y'),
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
                $v->fecha_fin?->format('d/m/Y'),
                $v->estado,
            ];
        }
        return [$headings, $rows];
    }

    protected function exportarEventos(array $data): array
    {
        $headings = ['Evento', 'Fecha', 'Inscritos', 'Pagados', 'Asistieron'];
        $rows = [];
        foreach ($data['eventos'] ?? [] as $e) {
            $rows[] = [
                $e->nombre ?? '-',
                $e->fecha?->format('d/m/Y'),
                (int) ($e->inscritos ?? 0),
                (int) ($e->pagados ?? 0),
                (int) ($e->asistieron ?? 0),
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
