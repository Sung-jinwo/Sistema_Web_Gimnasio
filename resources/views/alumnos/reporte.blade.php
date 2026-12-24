@extends('layouts.app')
@section('title', 'Reporte de alumnos - SIGG')
@section('page-title', 'Reporte de alumnos')
@section('page-subtitle', 'Vista previa y descarga')
@section('content')
@php
    $prioritarios = array_slice(array_values(array_intersect(
        ['Nombres', 'Apellidos', 'Vencimiento', 'Plan', 'Fecha de registro', 'DNI'],
        $encabezados
    )) ?: $encabezados, 0, 3);
@endphp
<div class="w-full space-y-3" x-data="{ showReporteModal: {{ $errors->any() ? 'true' : 'false' }} }">
    <div class="bg-white rounded-lg shadow-sm p-3 sm:p-4">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <button type="button" @click="showReporteModal = true" class="inline-flex min-h-[44px] items-center px-3 py-2 text-pink-700 rounded-lg border border-pink-200 hover:bg-pink-50 text-sm font-semibold"><i class="fas fa-sliders mr-2" aria-hidden="true"></i>Editar filtros y columnas</button>
            <a href="{{ route('alumnos.index') }}" class="inline-flex min-h-[44px] items-center px-3 py-2 text-gray-600 rounded-lg hover:bg-gray-50 text-sm"><i class="fas fa-arrow-left mr-2" aria-hidden="true"></i>Alumnos</a>
        </div>
        <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-3 mt-3">
            <div class="text-sm text-gray-700 space-y-1">
                <p class="font-semibold">{{ $tituloReporte }}</p>
                <p><span class="font-semibold">Periodo:</span> {{ $periodoTexto }}</p>
                <p><span class="font-semibold">Resultados:</span> {{ $registros->total() }}</p>
            </div>
            <form method="GET" action="{{ route('reportes.preview.download', $preview) }}" class="flex flex-wrap items-end gap-2">
                <div><label for="formato_alumnos" class="block text-xs font-medium text-gray-600 mb-1">Formato</label>
                <select id="formato_alumnos" name="formato" required class="min-h-[44px] border border-gray-300 rounded-lg px-3 text-sm"><option value="">Selecciona</option><option value="excel">Excel (.xlsx)</option><option value="pdf">PDF</option></select></div>
                <button class="min-h-[44px] px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 text-sm font-semibold"><i class="fas fa-download mr-2" aria-hidden="true"></i>Descargar</button>
            </form>
        </div>
    </div>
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
    @include('alumnos.reporte-filtros')
</div>
@endsection
