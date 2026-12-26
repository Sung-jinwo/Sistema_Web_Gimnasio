@extends('layouts.app')

@section('page-module', 'reportes')
@section('page-title', 'Reporte de Membresías')
@section('page-subtitle', 'Estado de membresías de alumnos')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="flex flex-wrap justify-between gap-3 mb-6">
        <a href="{{ route('reportes.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
            <i class="fas fa-arrow-left mr-2"></i> Volver
        </a>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reportes.membresias', array_merge(request()->except(['page', 'parcial', 'preview_id']), ['export' => 'excel'])) }}" data-no-loader data-reporte-export="excel" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                <i class="fas fa-file-excel mr-2"></i> Exportar Excel
            </a>
            <a href="{{ route('reportes.membresias', array_merge(request()->except(['page', 'parcial', 'preview_id']), ['export' => 'pdf'])) }}" data-no-loader data-reporte-export="pdf" class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                <i class="fas fa-file-pdf mr-2"></i> Exportar PDF
            </a>
        </div>
    </div>

    {{-- Filtros --}}
    <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
        <form method="GET" action="{{ route('reportes.membresias') }}" data-reporte-form class="grid grid-cols-1 md:grid-cols-3 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Estado</label>
                <select name="estado" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    <option value="">Todos</option>
                    <option value="activa" {{ request('estado') === 'activa' ? 'selected' : '' }}>Activas</option>
                    <option value="por_vencer" {{ request('estado') === 'por_vencer' ? 'selected' : '' }}>Por Vencer (5 días)</option>
                    <option value="vencida" {{ request('estado') === 'vencida' ? 'selected' : '' }}>Vencidas</option>
                </select>
            </div>
            @if(auth()->user()->hasRole('Administrador'))
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Sede</label>
                <select name="sede" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    <option value="">Todas</option>
                    @foreach($sedes as $sede)
                        <option value="{{ $sede->id_sede }}" {{ request('sede') == $sede->id_sede ? 'selected' : '' }}>{{ $sede->sede_nombre }}</option>
                    @endforeach
                </select>
            </div>
            @else
                <input type="hidden" name="sede" value="{{ auth()->user()->fksede }}">
            @endif
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition disabled:opacity-50">
                    <i class="fas fa-filter mr-2"></i> Filtrar
                </button>
            </div>
        </form>
    </div>

    @include('reportes.partials.membresias', ['data' => $data])
</div>
@endsection
