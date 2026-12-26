@extends('layouts.app')

@section('page-module', 'reportes')
@section('page-title', 'Reporte de Eventos')
@section('page-subtitle', 'Pagados vs asistieron por fecha')

@section('content')
<div class="w-full space-y-5" x-data="{
    showListaModal: false,
    listaEvento: null,
    previewUrl: '',
    previewLoading: false,
    abrirLista(evento) {
        this.listaEvento = evento;
        this.previewLoading = true;
        this.previewUrl = '';
        this.showListaModal = true;
        this.$nextTick(() => { this.previewUrl = evento.previewUrl; });
    },
    cerrarLista() {
        this.showListaModal = false;
        this.previewUrl = '';
        this.previewLoading = false;
    }
}">
    <div class="flex flex-wrap justify-between gap-3">
        <a href="{{ route('reportes.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
            <i class="fas fa-arrow-left mr-2"></i> Volver
        </a>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reportes.eventos', array_merge(request()->except(['page', 'parcial', 'preview_id']), ['export' => 'excel'])) }}" data-no-loader data-reporte-export="excel" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                <i class="fas fa-file-excel mr-2"></i> Exportar Excel
            </a>
            <a href="{{ route('reportes.eventos', array_merge(request()->except(['page', 'parcial', 'preview_id']), ['export' => 'pdf'])) }}" data-no-loader data-reporte-export="pdf" class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                <i class="fas fa-file-pdf mr-2"></i> Exportar PDF
            </a>
        </div>
    </div>

    <form method="GET" action="{{ route('reportes.eventos') }}" data-reporte-form class="bg-white rounded-lg shadow-sm p-4">
        <div class="grid sm:grid-cols-4 gap-3">
            <input type="date" name="fecha_inicio" value="{{ $fechaInicio }}" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent" placeholder="Desde">
            <input type="date" name="fecha_fin" value="{{ $fechaFin }}" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent" placeholder="Hasta">
            <select name="sede" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                <option value="">Todas las sedes</option>
                @foreach($sedes as $sede)
                    <option value="{{ $sede->id_sede }}" @selected(request('sede') == $sede->id_sede)>{{ $sede->sede_nombre }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition disabled:opacity-50">
                <i class="fas fa-filter mr-2"></i> Filtrar
            </button>
        </div>
    </form>

    @include('reportes.partials.eventos', ['eventos' => $eventos, 'totales' => $totales])

    @can('eventos.ver')
    <x-modal-form show="showListaModal" title="Lista de asistencia" subtitle="Revisa antes de imprimir" icon='<i class="fas fa-file-pdf text-white"></i>' size="full" headerColor="pink" class="modal-preview-documento">
        <div class="flex h-full min-h-0 flex-col gap-3">
            <div class="text-sm text-gray-600" x-show="listaEvento">
                <b x-text="listaEvento?.nombre"></b> · <span x-text="listaEvento?.fecha"></span>
            </div>
            <div class="relative min-h-0 flex-1">
                <template x-if="previewUrl">
                    <iframe :src="previewUrl" @load="previewLoading = false" class="absolute inset-0 h-full w-full border border-gray-200 rounded-lg"></iframe>
                </template>
                <div x-show="previewLoading" class="absolute inset-0 flex items-center justify-center rounded-lg border border-gray-200 bg-white">
                    <p class="text-sm font-medium text-gray-600">Cargando vista previa del documento...</p>
                </div>
            </div>
            <div class="flex flex-shrink-0 flex-wrap justify-end gap-2">
                <button type="button" @click="cerrarLista()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">Cerrar</button>
                <a :href="listaEvento?.downloadUrl" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                    <i class="fas fa-download mr-2"></i> Descargar PDF
                </a>
                <a :href="listaEvento?.previewUrl" target="_blank" rel="noopener" class="inline-flex items-center px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition">
                    <i class="fas fa-print mr-2"></i> Imprimir
                </a>
            </div>
        </div>
    </x-modal-form>
    @endcan
</div>
@endsection
