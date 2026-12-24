@extends('layouts.app')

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
    <form method="GET" action="{{ route('reportes.eventos') }}" class="bg-white rounded-lg shadow-sm p-4">
        <div class="grid sm:grid-cols-4 gap-3">
            <input type="date" name="fecha_inicio" value="{{ $fechaInicio }}" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent" placeholder="Desde">
            <input type="date" name="fecha_fin" value="{{ $fechaFin }}" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent" placeholder="Hasta">
            <select name="sede" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                <option value="">Todas las sedes</option>
                @foreach($sedes as $sede)
                    <option value="{{ $sede->id_sede }}" @selected(request('sede') == $sede->id_sede)>{{ $sede->sede_nombre }}</option>
                @endforeach
            </select>
            <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition">
                <i class="fas fa-filter mr-2"></i> Filtrar
            </button>
        </div>
    </form>

    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-white rounded-lg shadow-sm p-4">
            <p class="text-sm text-gray-500 mb-1">Eventos</p>
            <b class="text-2xl text-gray-900">{{ $totales['eventos'] }}</b>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4">
            <p class="text-sm text-gray-500 mb-1">Inscritos</p>
            <b class="text-2xl text-gray-900">{{ $totales['inscritos'] }}</b>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4">
            <p class="text-sm text-gray-500 mb-1">Pagados</p>
            <b class="text-2xl text-green-600">{{ $totales['pagados'] }}</b>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4">
            <p class="text-sm text-gray-500 mb-1">Asistieron</p>
            <b class="text-2xl text-blue-600">{{ $totales['asistieron'] }}</b>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4">
            <p class="text-sm text-gray-500 mb-1">Recaudado</p>
            <b class="text-2xl text-pink-600">S/ {{ number_format($totales['recaudado'], 2) }}</b>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Evento</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Sede</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Precio</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Inscritos</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Pagados</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Asistieron</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Recaudado</th>
                        @can('eventos.ver')
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Lista</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($eventos as $evento)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm text-gray-900">{{ $evento->event_fecha->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $evento->event_nombre }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500 hidden md:table-cell">{{ $evento->sede->sede_nombre ?? '-' }}</td>
                        <td class="px-4 py-3 text-center text-sm font-semibold text-gray-900">S/ {{ number_format($evento->event_precio, 2) }}</td>
                        <td class="px-4 py-3 text-center text-sm">{{ $evento->inscritos_count }}</td>
                        <td class="px-4 py-3 text-center text-sm font-semibold text-green-600">{{ $evento->pagados_count }}</td>
                        <td class="px-4 py-3 text-center text-sm font-semibold text-blue-600">{{ $evento->asistieron_count }}</td>
                        <td class="px-4 py-3 text-center text-sm font-semibold text-pink-600">S/ {{ number_format($evento->recaudado, 2) }}</td>
                        @can('eventos.ver')
                        <td class="px-4 py-3 text-center">
                            <button type="button" @click="abrirLista({{ Js::from([
                                'nombre' => $evento->event_nombre,
                                'fecha' => $evento->event_fecha->format('d/m/Y'),
                                'previewUrl' => route('eventos.lista-pdf', ['evento' => $evento, 'preview' => 1]),
                                'downloadUrl' => route('eventos.lista-pdf', $evento),
                            ]) }})" class="inline-flex items-center px-3 py-1.5 bg-pink-600 text-white rounded-lg hover:bg-pink-700 text-xs font-medium">
                                <i class="fas fa-list-check mr-1"></i> Lista de asistencia
                            </button>
                        </td>
                        @endcan
                    </tr>
                    @empty
                    <tr><td colspan="{{ auth()->user()->can('eventos.ver') ? 9 : 8 }}" class="px-4 py-8 text-center text-gray-500">No hay eventos en el rango.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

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
