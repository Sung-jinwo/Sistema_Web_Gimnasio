<?php

namespace App\Services;

use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class ReportPreviewService
{
    public function store(string $title, array $headings, array $rows, string $source = 'reportes'): string
    {
        if (count($rows) > 5000) {
            throw ValidationException::withMessages(['reporte' => 'Hay más de 5000 filas. Reduce el periodo o aplica filtros para generar la vista previa.']);
        }
        $id = (string) Str::uuid();
        $snapshots = array_filter(session('report_previews', []), fn ($p) => $p['expires'] > time());
        $snapshots = array_slice($snapshots, -2, null, true);
        $snapshots[$id] = ['title' => $title, 'headings' => $headings, 'rows' => $rows, 'source' => $source, 'user' => auth()->id(), 'expires' => time() + 1800];
        session()->put('report_previews', $snapshots);

        return $id;
    }
}
