@props(['preview', 'headings', 'rows', 'total' => null, 'paginator' => null])
@php
    $totalRegistros = $total ?? count($rows);
    $prioritarios = array_slice(array_values(array_intersect(
        ['Alumno', 'Nombre', 'Beneficiario', 'Concepto', 'Evento', 'Empleado', 'Total', 'Monto', 'Final', 'Stock', 'Fin', 'Vencimiento', 'Entregado', 'Estado', 'Inscritos', 'Fecha'],
        $headings
    )) ?: $headings, 0, 3);
@endphp
<section class="relative bg-white rounded-lg shadow-sm overflow-hidden sigg-reporte-resultados" data-reporte-resultados data-results-url="{{ request()->url().'?'.http_build_query(array_merge(request()->except(['parcial']), ['preview_id' => $preview])) }}" aria-label="Vista previa del reporte">
    <div class="p-4 border-b border-gray-200 flex flex-col sm:flex-row sm:items-center justify-between gap-3">
        <div><h2 class="font-semibold text-gray-900">Vista previa</h2><p class="text-sm text-gray-500">{{ $totalRegistros }} registros. Se descargarán estas columnas y estos datos.</p></div>
        <form method="GET" action="{{ route('reportes.preview.download', $preview) }}" data-no-loader data-reporte-descarga class="flex flex-wrap items-end gap-2">
            <div><label for="formato_reporte" class="block text-xs font-medium text-gray-600 mb-1">Formato</label>
            <select id="formato_reporte" name="formato" required class="min-h-[44px] border border-gray-300 rounded-lg px-3 text-sm"><option value="">Selecciona</option><option value="excel">Excel completo (.xlsx)</option><option value="pdf" @disabled($totalRegistros > \App\Services\ReportExportService::PDF_MAX_FILAS)>PDF (hasta {{ \App\Services\ReportExportService::PDF_MAX_FILAS }} filas)</option></select></div>
            <button class="min-h-[44px] px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 text-sm font-semibold"><i class="fas fa-download mr-2" aria-hidden="true"></i>Descargar</button>
        </form>
    </div>
    @if($totalRegistros > \App\Services\ReportExportService::PDF_MAX_FILAS)<p class="px-4 py-2 text-sm text-amber-800 bg-amber-50">Para más de {{ \App\Services\ReportExportService::PDF_MAX_FILAS }} registros, descarga el Excel completo. La vista previa muestra 15 por página.</p>@endif
    <div class="md:overflow-auto md:max-h-[65vh]">
        <table data-card="compacta" class="min-w-full divide-y divide-gray-200 text-sm">
            <thead class="bg-gray-50 sticky top-0"><tr>@foreach($headings as $heading)<th @if(in_array($heading, $prioritarios, true)) data-card-prioritario @endif class="px-4 py-3 text-left font-semibold text-gray-600 whitespace-nowrap">{{ $heading }}</th>@endforeach</tr></thead>
            <tbody class="divide-y divide-gray-100">@forelse($rows as $row)<tr>@foreach($row as $value)<td class="px-4 py-3 text-gray-700 whitespace-nowrap">{{ $value }}</td>@endforeach</tr>@empty<tr><td class="px-4 py-8 text-center text-gray-500" colspan="{{ count($headings) }}">No hay resultados para estos filtros.</td></tr>@endforelse</tbody>
        </table>
    </div>
    @if($paginator && $paginator->hasPages())
    <div class="px-4 py-3 border-t border-gray-200">{{ $paginator->links() }}</div>
    @endif
</section>
