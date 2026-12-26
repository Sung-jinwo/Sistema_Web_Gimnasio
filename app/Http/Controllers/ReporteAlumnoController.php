<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Sede;
use App\Models\User;
use App\Services\ReporteMensualService;
use App\Services\ReportPreviewService;
use Illuminate\Http\Request;

class ReporteAlumnoController extends Controller
{
    public function __construct(
        private readonly ReporteMensualService $reportes,
        private readonly ReportPreviewService $previews
    ) {}

    /**
     * Tabla previa del reporte mensual con exactamente las columnas pedidas.
     */
    public function index(Request $request)
    {
        $this->authorize('reportar', Alumno::class);

        $usuario = auth()->user();
        $filtros = $this->reportes->validar($request->all());
        $tituloReporte = ReporteMensualService::ALCANCES[$filtros['alcance']];
        $periodoTexto = \Carbon\Carbon::parse($filtros['fecha_inicio'])->format('d/m/Y').' al '.\Carbon\Carbon::parse($filtros['fecha_fin'])->format('d/m/Y');
        $encabezados = $this->reportes->encabezados($filtros['columnas']);

        $id = (string) $request->input('preview_id', '');
        $snapshot = $id !== '' ? $this->previews->requerir($id, 'alumnos') : null;
        $contexto = ['filtros' => $filtros];
        if ($snapshot && ($snapshot['contexto'] ?? []) == $contexto) {
            $preview = $id;
            $encabezados = $snapshot['headings'];
        } else {
            $filas = function () use ($usuario, $filtros) {
                foreach ($this->reportes->construirQuery($usuario, $filtros)->lazy(500) as $m) {
                    yield $this->reportes->mapearFila($m, $filtros['columnas']);
                }
            };
            $preview = \Illuminate\Support\Facades\DB::transaction(fn () => $this->previews->store($tituloReporte.' · '.$periodoTexto, $encabezados, $filas(), 'alumnos', $contexto)
            );
        }
        $registros = $this->previews->pagina($preview, $request->query(), $request->url());
        $previewAviso = null;
        if ($this->esParcial($request)) {
            return view('alumnos.reporte-tabla', [
                'registros' => $registros,
                'encabezados' => $encabezados,
                'preview' => $preview,
                'previewAviso' => $previewAviso,
                'tituloReporte' => $tituloReporte,
                'periodoTexto' => $periodoTexto,
            ]);
        }

        return $this->renderizarVista('alumnos.reporte', [
            'registros' => $registros,
            'preview' => $preview,
            'previewAviso' => $previewAviso,
            'tituloReporte' => $tituloReporte,
            'periodoTexto' => $periodoTexto,
            'filtros' => $filtros,
            'reporteColumnas' => ReporteMensualService::columnas(),
            'reporteAnios' => $this->reportes->aniosDisponibles(),
            'encabezados' => $encabezados,
            'esAdmin' => $usuario->hasRole('Administrador'),
            'sedes' => $usuario->hasRole('Administrador')
                ? Sede::where('sede_estado', true)->orderBy('sede_nombre')->get(['id_sede', 'sede_nombre'])
                : collect(),
            'registradores' => $usuario->hasRole('Administrador')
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

        $usuario = auth()->user();
        $filtros = $this->reportes->validar($request->all());
        $columnas = $filtros['columnas'];
        $servicio = $this->reportes;
        $filas = function () use ($servicio, $usuario, $filtros, $columnas) {
            foreach ($servicio->construirQuery($usuario, $filtros)->lazy(500) as $m) {
                yield array_values($servicio->mapearFila($m, $columnas));
            }
        };

        $nombre = $filtros['periodo'] === 'mes'
            ? sprintf('reporte_mensual_alumnos_%04d-%02d.xlsx', $filtros['anio'], $filtros['mes'])
            : 'reporte_alumnos_'.$filtros['fecha_inicio'].'_'.$filtros['fecha_fin'].'.xlsx';

        return app(\App\Services\StreamingXlsxService::class)->download($this->reportes->encabezados($columnas), $filas(), $nombre);

    }

    private function esParcial(Request $request): bool
    {
        return $request->boolean('parcial') && $request->ajax();
    }
}
