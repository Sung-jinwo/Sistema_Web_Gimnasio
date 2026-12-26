@php
    $prioritarios = array_slice(array_values(array_intersect(
        ['Nombres', 'Apellidos', 'Vencimiento', 'Plan', 'Fecha de registro', 'DNI'],
        $encabezados
    )) ?: $encabezados, 0, 3);
@endphp
<div class="relative sigg-reporte-resultados space-y-3" data-reporte-resultados data-results-url="{{ request()->url().'?'.http_build_query(array_merge(request()->except(['parcial']), ['preview_id' => $preview])) }}">
    <div class="bg-white rounded-lg shadow-sm p-3 sm:p-4">
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3">
            <div class="text-sm text-gray-700 space-y-1">
                <p class="font-semibold">{{ $tituloReporte }}</p>
                <p><span class="font-semibold">Periodo:</span> {{ $periodoTexto }}</p>
                <p><span class="font-semibold">Resultados:</span> {{ $registros->total() }}</p>
            </div>
            @if($preview)
            <form method="GET" action="{{ route('reportes.preview.download', $preview) }}" data-no-loader data-reporte-descarga class="flex flex-wrap items-end gap-2">
                <div><label for="formato_alumnos" class="block text-xs font-medium text-gray-600 mb-1">Formato</label>
                <select id="formato_alumnos" name="formato" required class="min-h-[44px] border border-gray-300 rounded-lg px-3 text-sm"><option value="">Selecciona</option><option value="excel">Excel completo (.xlsx)</option><option value="pdf" @disabled($registros->total() > \App\Services\ReportExportService::PDF_MAX_FILAS)>PDF (hasta {{ \App\Services\ReportExportService::PDF_MAX_FILAS }} filas)</option></select></div>
                <button class="min-h-[44px] px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 text-sm font-semibold"><i class="fas fa-download mr-2" aria-hidden="true"></i>Descargar</button>
            </form>
            @else
            <a href="{{ route('alumnos.reporte.exportar', request()->except(['page', 'parcial', 'preview_id'])) }}" data-no-loader data-reporte-export="excel" class="inline-flex min-h-[44px] items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 text-sm font-semibold"><i class="fas fa-file-excel mr-2" aria-hidden="true"></i>Descargar Excel completo</a>
            @endif
        </div>
    </div>
    @if(! empty($previewAviso))
    <div role="alert" class="rounded-lg border border-amber-200 bg-amber-50 p-3 text-sm text-amber-800">
        <i class="fas fa-circle-info mr-2" aria-hidden="true"></i>{{ $previewAviso }}
    </div>
    @endif
    <section class="bg-white rounded-lg shadow-sm overflow-hidden" aria-label="Vista previa del reporte de alumnos">
        <div class="px-4 py-2 border-b border-gray-200 text-xs text-gray-500">La descarga incluye todas las páginas y las columnas elegidas.</div>
        <div class="md:overflow-auto md:max-h-[65vh]">
            <table data-card="compacta" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50 sticky top-0"><tr>@foreach($encabezados as $encabezado)<th @if(in_array($encabezado, $prioritarios, true)) data-card-prioritario @endif class="px-4 py-3 text-left text-xs font-semibold text-gray-600 whitespace-nowrap">{{ $encabezado }}</th>@endforeach</tr></thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($registros as $fila)<tr>@foreach($fila as $valor)<td class="px-4 py-3 whitespace-nowrap text-sm text-gray-700">{{ $valor }}</td>@endforeach</tr>
                    @empty<tr><td colspan="{{ count($encabezados) }}" class="px-4 py-8 text-center text-gray-500">No hay resultados para el periodo seleccionado.</td></tr>@endforelse
                </tbody>
            </table>
        </div>
        @if($registros->hasPages())<div class="px-4 py-3 border-t border-gray-200">{{ $registros->links() }}</div>@endif
    </section>
</div>
