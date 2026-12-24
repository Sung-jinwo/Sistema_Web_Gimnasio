<?php

namespace App\Http\Controllers;

use App\Exports\ArrayReportExport;
use App\Models\Alumno;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class ReportPreviewController extends Controller
{
    public function download(Request $request, string $preview)
    {
        $request->validate(['formato' => 'required|in:pdf,excel']);
        $data = session('report_previews.'.$preview);
        abort_unless($data && $data['user'] === auth()->id(), 404);
        abort_if($data['expires'] < time(), 410, 'La vista previa expiró. Vuelve a cargar el reporte.');
        if ($data['source'] === 'alumnos') {
            $this->authorize('reportar', Alumno::class);
        } else {
            abort_unless(auth()->user()->hasRole('Administrador') && auth()->user()->can('reportes.ver'), 403);
        }
        if ($request->input('formato') === 'excel') {
            return Excel::download(new ArrayReportExport($data['headings'], $data['rows']), 'reporte_'.now()->format('Y-m-d').'.xlsx');
        }

        return Pdf::loadView('reportes.pdf.tabla', $data)
            ->setPaper('a4', count($data['headings']) > 5 ? 'landscape' : 'portrait')
            ->download('reporte_'.now()->format('Y-m-d').'.pdf');
    }
}
