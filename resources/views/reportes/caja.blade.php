@extends('layouts.app')

@section('page-module', 'reportes')
@section('page-title', 'Reporte de Caja')
@section('page-subtitle', 'Cierres de caja y diferencias')

@section('content')
<div class="container mx-auto px-4 py-6">
    <div class="flex flex-wrap justify-between gap-3 mb-6">
        <a href="{{ route('reportes.index') }}" class="inline-flex items-center px-4 py-2 bg-gray-200 text-gray-700 rounded-lg hover:bg-gray-300 transition">
            <i class="fas fa-arrow-left mr-2"></i> Volver
        </a>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('reportes.caja', array_merge(request()->except(['page', 'parcial', 'preview_id']), ['export' => 'excel'])) }}" data-no-loader data-reporte-export="excel" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                <i class="fas fa-file-excel mr-2"></i> Exportar Excel
            </a>
            <a href="{{ route('reportes.caja', array_merge(request()->except(['page', 'parcial', 'preview_id']), ['export' => 'pdf'])) }}" data-no-loader data-reporte-export="pdf" class="inline-flex items-center px-4 py-2 bg-red-600 text-white rounded-lg hover:bg-red-700 transition">
                <i class="fas fa-file-pdf mr-2"></i> Exportar PDF
            </a>
        </div>
    </div>

    {{-- Filtros --}}
    <div class="bg-white rounded-lg shadow-sm p-6 mb-6">
        <form method="GET" action="{{ route('reportes.caja') }}" data-reporte-form class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Fecha Inicio</label>
                <input type="date" name="fecha_inicio" value="{{ $fechaInicio ?? '' }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Fecha Fin</label>
                <input type="date" name="fecha_fin" value="{{ $fechaFin ?? '' }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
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
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Empleado</label>
                <select name="empleado" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    <option value="">Todos</option>
                    @foreach($empleados as $empleado)
                        <option value="{{ $empleado->id }}" {{ request('empleado') == $empleado->id ? 'selected' : '' }}>{{ $empleado->name }}</option>
                    @endforeach
                </select>
            </div>
            @else
                <input type="hidden" name="sede" value="{{ auth()->user()->fksede }}">
                <div></div>
                <div></div>
            @endif
            <div class="flex items-end">
                <button type="submit" class="w-full px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition disabled:opacity-50">
                    <i class="fas fa-filter mr-2"></i> Filtrar
                </button>
            </div>
        </form>
        <div class="flex flex-wrap gap-2 mt-3">
            <a href="{{ route('reportes.caja', array_merge(request()->only(['sede', 'empleado']), ['fecha_inicio' => today()->format('Y-m-d'), 'fecha_fin' => today()->format('Y-m-d')])) }}" class="px-3 py-1.5 text-sm rounded-lg border bg-white text-gray-700 hover:bg-gray-50">Hoy</a>
            <a href="{{ route('reportes.caja', array_merge(request()->only(['sede', 'empleado']), ['fecha_inicio' => today()->subDay()->format('Y-m-d'), 'fecha_fin' => today()->subDay()->format('Y-m-d')])) }}" class="px-3 py-1.5 text-sm rounded-lg border bg-white text-gray-700 hover:bg-gray-50">Ayer</a>
            <a href="{{ route('reportes.caja', array_merge(request()->only(['sede', 'empleado']), ['todos' => 1])) }}" class="px-3 py-1.5 text-sm rounded-lg border bg-white text-gray-700 hover:bg-gray-50">Todos</a>
        </div>
    </div>

    @include('reportes.partials.caja', ['data' => $data])
</div>
@endsection
