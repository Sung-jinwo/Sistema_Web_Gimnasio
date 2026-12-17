@extends('layouts.app')

@section('page-title', 'Reporte de Eventos')
@section('page-subtitle', 'Pagados vs asistieron por fecha')

@section('content')
<div class="w-full space-y-5">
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
                        <td class="px-4 py-3 text-center text-sm font-semibold text-pink-600">S/ {{ number_format($evento->inscripciones->where('insc_estado_pago','completo')->sum('insc_monto'), 2) }}</td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">No hay eventos en el rango.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection