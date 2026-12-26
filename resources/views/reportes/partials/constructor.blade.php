@if($preview)
    <x-report-preview :preview="$preview" :headings="$headings" :rows="$rows" :total="$totalRegistros ?? count($rows)" :paginator="$previewPaginator ?? null" />
@else
    <div data-reporte-resultados class="relative bg-white rounded-lg p-6 text-center text-gray-500 text-sm">Elige un reporte y sus columnas para mostrar la vista previa.</div>
@endif
