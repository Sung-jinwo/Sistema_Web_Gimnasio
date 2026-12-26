<?php

namespace App\Http\Controllers;

use App\Models\Categoria;
use App\Models\CategoriaGasto;
use App\Models\Sede;
use App\Models\User;
use App\Services\CashClosingService;
use App\Services\ReportExportService;
use App\Services\ReportPreviewService;
use App\Services\ReportService;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    protected ReportService $reportService;

    protected CashClosingService $cashClosingService;

    protected ReportExportService $exportService;

    protected ReportPreviewService $previewService;

    public function __construct(
        ReportService $reportService,
        CashClosingService $cashClosingService,
        ReportExportService $exportService,
        ReportPreviewService $previewService
    ) {
        $this->reportService = $reportService;
        $this->cashClosingService = $cashClosingService;
        $this->exportService = $exportService;
        $this->previewService = $previewService;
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
        $totalRegistros = 0;
        $previewPaginator = null;
        $opcionesEstado = match ($tipo) {
            'membresias' => ['activa' => 'Activa', 'por_vencer' => 'Por vencer', 'vencida' => 'Vencida'],
            'gastos' => ['pendiente' => 'Pendiente', 'aprobado' => 'Aprobado', 'rechazado' => 'Rechazado'],
            'vencimientos' => ['por_vencer' => 'Por vencer', 'vencido' => 'Vencido'],
            default => [],
        };
        if ($tipo) {
            $campos = $this->exportService->headings($tipo);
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

            $parametros = $this->parametrosReporte($request, $tipo);
            $indices = array_map('intval', $request->input('columnas'));
            $contexto = ['tipo' => $tipo, 'parametros' => $parametros, 'indices' => $indices];
            $previewId = (string) $request->input('preview_id', '');
            $snapshot = $previewId !== '' ? $this->previewService->requerir($previewId, 'reportes') : null;
            if ($snapshot && ($snapshot['contexto'] ?? []) == $contexto) {
                $preview = $previewId;
                $headings = $snapshot['headings'];
            } else {
                $headings = array_map(fn ($i) => $campos[$i], $indices);
                $filas = function () use ($tipo, $parametros, $indices) {
                    foreach ($this->exportService->filas($tipo, $parametros) as $fila) {
                        $fila = array_values($fila);
                        yield array_map(fn ($i) => $fila[$i] ?? null, $indices);
                    }
                };
                $preview = \Illuminate\Support\Facades\DB::transaction(fn () => $this->previewService->store($tipos[$tipo], $headings, $filas(), 'reportes', $contexto)
                );
            }
            $previewPaginator = $this->previewService->pagina($preview, $request->query(), $request->url());
            $rows = $previewPaginator->items();
            $totalRegistros = $previewPaginator->total();
            if ($this->esParcial($request)) {
                return view('reportes.partials.constructor', compact('preview', 'headings', 'rows', 'totalRegistros', 'previewPaginator'));
            }
        }
        $sedes = $this->obtenerSedes();
        $empleados = $this->obtenerEmpleados();
        $categorias = $tipo === 'gastos' ? CategoriaGasto::orderBy('cat_nombre')->get() : Categoria::where('cat_estado', true)->orderBy('cat_nombre')->get();

        return $this->renderizarVista('reportes.constructor', compact('tipos', 'tipo', 'campos', 'headings', 'rows', 'preview', 'totalRegistros', 'previewPaginator', 'sedes', 'empleados', 'categorias', 'opcionesEstado'));
    }

    public function ventas(Request $request)
    {
        $this->authorizeReporte();

        $parametros = $this->parametrosReporte($request, 'ventas');
        $filtros = $request->only(['fecha_inicio', 'fecha_fin', 'sede', 'empleado', 'tipo_venta']);

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('ventas', $parametros);
        }
        if ($request->input('export') === 'pdf') {
            return $this->exportarPdf('ventas', $parametros);
        }

        $data = $this->reportService->reporteVentas(
            $parametros['fecha_inicio'],
            $parametros['fecha_fin'],
            $parametros['sede'],
            $parametros['empleado'],
            $parametros['tipo_venta'],
            ReportService::POR_PAGINA
        );

        if ($this->esParcial($request)) {
            return view('reportes.partials.ventas', compact('data'));
        }

        $sedes = $this->obtenerSedes();
        $empleados = $this->obtenerEmpleados($parametros['sede']);

        return $this->renderizarVista('reportes.ventas', compact('data', 'sedes', 'empleados', 'filtros'));
    }

    public function membresias(Request $request)
    {
        $this->authorizeReporte();

        $parametros = $this->parametrosReporte($request, 'membresias');

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('membresias', $parametros);
        }
        if ($request->input('export') === 'pdf') {
            return $this->exportarPdf('membresias', $parametros);
        }

        $data = $this->reportService->reporteMembresias(
            $parametros['estado'],
            $parametros['sede'],
            ReportService::POR_PAGINA
        );

        if ($this->esParcial($request)) {
            return view('reportes.partials.membresias', compact('data'));
        }

        $sedes = $this->obtenerSedes();

        return $this->renderizarVista('reportes.membresias', compact('data', 'sedes'));
    }

    public function productos(Request $request)
    {
        $this->authorizeReporte();

        $parametros = $this->parametrosReporte($request, 'productos');

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('productos', $parametros);
        }
        if ($request->input('export') === 'pdf') {
            return $this->exportarPdf('productos', $parametros);
        }

        $data = $this->reportService->reporteProductos(
            $parametros['sede'],
            $parametros['categoria'],
            ReportService::POR_PAGINA
        );

        if ($this->esParcial($request)) {
            return view('reportes.partials.productos', compact('data'));
        }

        $sedes = $this->obtenerSedes();
        $categorias = Categoria::where('cat_estado', true)->select('id_categoria', 'cat_nombre')->distinct()->orderBy('cat_nombre')->get();

        return $this->renderizarVista('reportes.productos', compact('data', 'sedes', 'categorias'));
    }

    public function comisiones(Request $request)
    {
        $this->authorizeReporte();

        $parametros = $this->parametrosReporte($request, 'comisiones');

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('comisiones', $parametros);
        }
        if ($request->input('export') === 'pdf') {
            return $this->exportarPdf('comisiones', $parametros);
        }

        $data = $this->reportService->reporteComisiones(
            $parametros['fecha_inicio'],
            $parametros['fecha_fin'],
            $parametros['empleado'],
            ReportService::POR_PAGINA
        );

        if ($this->esParcial($request)) {
            return view('reportes.partials.comisiones', compact('data'));
        }

        $empleados = $this->obtenerEmpleados();

        return $this->renderizarVista('reportes.comisiones', compact('data', 'empleados'));
    }

    public function gastos(Request $request)
    {
        $this->authorizeReporte();

        $parametros = $this->parametrosReporte($request, 'gastos');

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('gastos', $parametros);
        }
        if ($request->input('export') === 'pdf') {
            return $this->exportarPdf('gastos', $parametros);
        }

        $data = $this->reportService->reporteGastos(
            $parametros['fecha_inicio'],
            $parametros['fecha_fin'],
            $parametros['sede'],
            $parametros['categoria'],
            $parametros['estado'],
            ReportService::POR_PAGINA
        );

        if ($this->esParcial($request)) {
            return view('reportes.partials.gastos', compact('data'));
        }

        $sedes = $this->obtenerSedes();
        $categorias = CategoriaGasto::select('id_categoria', 'cat_nombre')->distinct()->orderBy('cat_nombre')->get();

        return $this->renderizarVista('reportes.gastos', compact('data', 'sedes', 'categorias'));
    }

    public function caja(Request $request)
    {
        $this->authorizeReporte();

        // Marcamos cajas vencidas antes de consultar el reporte.
        $this->cashClosingService->marcarVencidas();

        $parametros = $this->parametrosReporte($request, 'caja');
        $fechaInicio = $parametros['fecha_inicio'];
        $fechaFin = $parametros['fecha_fin'];

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('caja', $parametros);
        }
        if ($request->input('export') === 'pdf') {
            return $this->exportarPdf('caja', $parametros);
        }

        $data = $this->reportService->reporteCaja(
            $fechaInicio,
            $fechaFin,
            $parametros['sede'],
            $parametros['empleado'],
            ReportService::POR_PAGINA
        );

        if ($this->esParcial($request)) {
            return view('reportes.partials.caja', compact('data'));
        }

        $sedes = $this->obtenerSedes();
        $empleados = $this->obtenerEmpleados($parametros['sede']);

        return $this->renderizarVista('reportes.caja', compact('data', 'sedes', 'empleados', 'fechaInicio', 'fechaFin'));
    }

    public function vencimientos(Request $request)
    {
        $this->authorizeReporte();

        $parametros = $this->parametrosReporte($request, 'vencimientos');

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('vencimientos', $parametros);
        }
        if ($request->input('export') === 'pdf') {
            return $this->exportarPdf('vencimientos', $parametros);
        }

        $data = $this->reportService->reporteVencimientos(
            $parametros['mes'],
            $parametros['anio'],
            $parametros['sede'],
            $parametros['estado'],
            ReportService::POR_PAGINA
        );

        if ($this->esParcial($request)) {
            return view('reportes.partials.vencimientos', compact('data'));
        }

        $sedes = $this->obtenerSedes();

        return $this->renderizarVista('reportes.vencimientos', compact('data', 'sedes'));
    }

    public function eventos(Request $request)
    {
        $this->authorizeReporte();

        $parametros = $this->parametrosReporte($request, 'eventos');
        $fechaInicio = $parametros['fecha_inicio'];
        $fechaFin = $parametros['fecha_fin'];

        if ($request->input('export') === 'excel') {
            return $this->exportarExcel('eventos', $parametros);
        }
        if ($request->input('export') === 'pdf') {
            return $this->exportarPdf('eventos', $parametros);
        }

        $data = $this->reportService->reporteEventos(
            $parametros['sede'],
            $fechaInicio,
            $fechaFin,
            ReportService::POR_PAGINA
        );
        $eventos = $data['eventos'];
        $totales = $data['totales'];

        if ($this->esParcial($request)) {
            return view('reportes.partials.eventos', compact('eventos', 'totales'));
        }

        $sedes = $this->obtenerSedes();

        return $this->renderizarVista('reportes.eventos', compact('eventos', 'sedes', 'totales', 'fechaInicio', 'fechaFin'));
    }

    protected function parametrosReporte(Request $request, string $tipo): array
    {
        $sedeParam = $request->filled('sede') ? (int) $request->input('sede') : null;
        $sedeId = $this->filtrarSede($sedeParam);
        $fechaInicio = $request->input('fecha_inicio') ?: null;
        $fechaFin = $request->input('fecha_fin') ?: null;
        $empleado = $request->filled('empleado') ? (int) $request->input('empleado') : null;
        $categoria = $request->filled('categoria') ? (int) $request->input('categoria') : null;
        $estado = $request->input('estado') ?: null;

        if ($tipo === 'caja' && ! $request->boolean('todos') && ! $fechaInicio && ! $fechaFin) {
            $fechaInicio = today()->format('Y-m-d');
            $fechaFin = today()->format('Y-m-d');
        }

        return match ($tipo) {
            'ventas' => [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'sede' => $sedeId,
                'empleado' => $empleado,
                'tipo_venta' => $request->input('tipo_venta') ?: null,
            ],
            'membresias' => ['estado' => $estado, 'sede' => $sedeId],
            'productos' => ['sede' => $sedeId, 'categoria' => $categoria],
            'comisiones' => ['fecha_inicio' => $fechaInicio, 'fecha_fin' => $fechaFin, 'empleado' => $empleado],
            'gastos' => [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'sede' => $sedeId,
                'categoria' => $categoria,
                'estado' => $estado,
            ],
            'caja' => [
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'sede' => $sedeId,
                'empleado' => $empleado,
            ],
            'vencimientos' => [
                'mes' => $request->filled('mes') ? (int) $request->input('mes') : null,
                'anio' => $request->filled('anio') ? (int) $request->input('anio') : null,
                'sede' => $sedeId,
                'estado' => $estado,
            ],
            'eventos' => ['sede' => $sedeId, 'fecha_inicio' => $fechaInicio, 'fecha_fin' => $fechaFin],
            default => [],
        };
    }

    protected function esParcial(Request $request): bool
    {
        return $request->boolean('parcial') && $request->ajax();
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

    protected function exportarExcel(string $tipo, array $parametros)
    {
        $filas = fn () => $this->exportService->filas($tipo, $parametros);
        $filename = $tipo.'_'.date('Y-m-d').'.xlsx';

        return app(\App\Services\StreamingXlsxService::class)->download($this->exportService->headings($tipo), $filas(), $filename);
    }

    protected function rechazarPdf()
    {
        return redirect()->back()->with(
            'error',
            'El PDF admite hasta '.ReportExportService::PDF_MAX_FILAS.' filas. Usa la exportación en Excel para el reporte completo.'
        );
    }

    protected function exportarPdf(string $tipo, array $parametros)
    {
        $total = $this->exportService->contar($tipo, $parametros);
        if ($total > ReportExportService::PDF_MAX_FILAS) {
            return $this->rechazarPdf();
        }

        $headings = $this->exportService->headings($tipo);
        $rows = [];
        foreach ($this->exportService->filas($tipo, $parametros) as $fila) {
            $rows[] = array_values($fila);
        }
        $titulos = [
            'ventas' => 'Reporte de Ventas',
            'membresias' => 'Reporte de Membresías',
            'productos' => 'Reporte de Productos',
            'comisiones' => 'Reporte de Comisiones',
            'gastos' => 'Reporte de Gastos',
            'caja' => 'Reporte de Caja',
            'vencimientos' => 'Reporte de Vencimientos',
            'eventos' => 'Reporte de Eventos',
        ];

        $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('reportes.pdf.tabla', [
            'title' => $titulos[$tipo] ?? 'Reporte',
            'headings' => $headings,
            'rows' => $rows,
        ])->setPaper('a4', count($headings) > 5 ? 'landscape' : 'portrait');
        $filename = $tipo.'_'.date('Y-m-d').'.pdf';

        return $pdf->download($filename);
    }
}
