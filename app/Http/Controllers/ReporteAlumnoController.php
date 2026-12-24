<?php

namespace App\Http\Controllers;

use App\Exports\ReporteMensualExport;
use App\Models\Alumno;
use App\Models\Sede;
use App\Models\User;
use App\Services\ReporteMensualService;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReporteAlumnoController extends Controller
{
    public function __construct(private readonly ReporteMensualService $reportes) {}

    /**
     * Tabla previa del reporte mensual con exactamente las columnas pedidas.
     */
    public function index(Request $request)
    {
        $this->authorize('reportar', Alumno::class);

        $filtros = $this->reportes->validar($request->all());
        $tituloReporte = ReporteMensualService::ALCANCES[$filtros['alcance']];
        $periodoTexto = \Carbon\Carbon::parse($filtros['fecha_inicio'])->format('d/m/Y').' al '.\Carbon\Carbon::parse($filtros['fecha_fin'])->format('d/m/Y');
        $query = $this->reportes->construirQuery(auth()->user(), $filtros);
        $todos = $query->get()->map(fn ($m) => $this->reportes->mapearFila($m, $filtros['columnas']));
        $preview = app(\App\Services\ReportPreviewService::class)->store(
            $tituloReporte.' · '.$periodoTexto, $this->reportes->encabezados($filtros['columnas']),
            $todos->map(fn ($fila) => array_values($fila))->all(), 'alumnos'
        );
        $pagina = max(1, (int) $request->input('page', 1));
        $registros = new \Illuminate\Pagination\LengthAwarePaginator($todos->forPage($pagina, 15)->values(), $todos->count(), 15, $pagina, ['path' => $request->url(), 'query' => $request->query()]);

        return view('alumnos.reporte', [
            'registros' => $registros,
            'preview' => $preview,
            'tituloReporte' => $tituloReporte,
            'periodoTexto' => $periodoTexto,
            'filtros' => $filtros,
            'reporteColumnas' => ReporteMensualService::columnas(),
            'reporteAnios' => $this->reportes->aniosDisponibles(),
            'encabezados' => $this->reportes->encabezados($filtros['columnas']),
            'esAdmin' => auth()->user()->hasRole('Administrador'),
            'sedes' => auth()->user()->hasRole('Administrador')
                ? Sede::where('sede_estado', true)->orderBy('sede_nombre')->get(['id_sede', 'sede_nombre'])
                : collect(),
            'registradores' => auth()->user()->hasRole('Administrador')
                ? User::where('estado', true)->orderBy('name')->get(['id', 'name'])
                : collect(),
        ]);
    }

    /**
     * Exporta TODOS los resultados con los mismos filtros, orden y columnas.
     */
    public function exportar(Request $request)
    {
        $this->authorize('reportar', Alumno::class);

        $filtros = $this->reportes->validar($request->all());
        $filas = $this->reportes->construirQuery(auth()->user(), $filtros)
            ->get()
            ->map(fn ($m) => array_values($this->reportes->mapearFila($m, $filtros['columnas'])))
            ->all();

        $nombre = $filtros['periodo'] === 'mes'
            ? sprintf('reporte_mensual_alumnos_%04d-%02d.xlsx', $filtros['anio'], $filtros['mes'])
            : 'reporte_alumnos_'.$filtros['fecha_inicio'].'_'.$filtros['fecha_fin'].'.xlsx';

        return Excel::download(
            new ReporteMensualExport($filas, $this->reportes->encabezados($filtros['columnas'])),
            $nombre
        );
    }
}
