<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Services\ReportExportService;
use App\Services\ReportPreviewService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class ReportPreviewController extends Controller
{
    public function __construct(private readonly ReportPreviewService $previews) {}

    public function download(Request $request, string $preview)
    {
        $request->validate(['formato' => 'required|in:pdf,excel']);

        $data = $this->previews->obtener($preview);
        abort_unless($data && (int) ($data['user'] ?? 0) === (int) auth()->id(), 404);

        if (! $this->previews->vigente($data)) {
            $this->previews->olvidar($preview);
            abort(410, 'La vista previa expiró. Vuelve a cargar el reporte.');
        }

        if ($data['source'] === 'alumnos') {
            $this->authorize('reportar', Alumno::class);
        } else {
            abort_unless(auth()->user()->hasRole('Administrador') && auth()->user()->can('reportes.ver'), 403);
        }

        if ($request->input('formato') === 'excel') {
            return app(\App\Services\StreamingXlsxService::class)->download($data['headings'], $this->previews->filas($preview), 'reporte_'.now()->format('Y-m-d').'.xlsx');
        }

        if ($data['total'] > ReportExportService::PDF_MAX_FILAS) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'El PDF admite hasta '.ReportExportService::PDF_MAX_FILAS.' filas. Descarga el Excel para obtener todos los datos.'], 422);
            }

            return redirect()->back()->with(
                'error',
                'El PDF admite hasta '.ReportExportService::PDF_MAX_FILAS.' filas. Para el reporte completo usa la descarga en Excel.'
            );
        }

        $data['rows'] = iterator_to_array($this->previews->filas($preview), false);

        return Pdf::loadView('reportes.pdf.tabla', $data)
            ->setPaper('a4', count($data['headings']) > 5 ? 'landscape' : 'portrait')
            ->download('reporte_'.now()->format('Y-m-d').'.pdf');
    }
}
