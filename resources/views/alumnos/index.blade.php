@extends('layouts.app')
@section('page-module', 'alumnos')

@section('title','Alumnos - SIGG')
@section('page-title','Alumnos')
@section('page-subtitle','Registro y ficha integral de alumnos')
@section('content')
<div data-page-config="{{ json_encode(['alumnosUrl' => url('/alumnos'), 'ventasUrl' => url('/ventas')]) }}" id="alumnosRoot" x-data="{ showCreateModal: {{ $errors->any() ? 'true' : 'false' }}, showEditModal: false, showReporteModal: {{ request()->boolean('reporte') ? 'true' : 'false' }}, selectedAlumno: {}, editUrl: '', closeEditModal(){ this.showEditModal=false; this.selectedAlumno={} } }" class="w-full space-y-5">
    <div class="flex flex-col sm:flex-row justify-end items-start sm:items-center gap-4">
        @can('reportar', App\Models\Alumno::class)
        <button type="button" @click="showReporteModal = true" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
            <i class="fas fa-file-excel mr-2"></i> Reporte de alumnos
        </button>
        @endcan
        @can('create', App\Models\Alumno::class)
        <button type="button" @click="showCreateModal = true" class="inline-flex items-center px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition">
            <i class="fas fa-plus mr-2"></i> Nuevo Alumno
        </button>
        @endcan
    </div>

    <div class="bg-white rounded-lg shadow-sm p-4 mb-4">
        <form method="GET" action="{{ route('alumnos.index') }}" class="flex flex-col sm:flex-row gap-3 pt-4">
            <input type="text" name="search" value="{{ request('search') }}" placeholder="Buscar por nombre, DNI o código..." class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
            <select name="sede" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                <option value="">Todas las sedes</option>
                @foreach($sedes as $sede)
                    <option value="{{ $sede->id_sede }}" {{ request('sede') == $sede->id_sede ? 'selected' : '' }}>{{ $sede->sede_nombre }}</option>
                @endforeach
            </select>
            <select name="estado" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                <option value="">Todos los estados</option>
                <option value="1" {{ request('estado') === '1' ? 'selected' : '' }}>Activo</option>
                <option value="0" {{ request('estado') === '0' ? 'selected' : '' }}>Inactivo</option>
            </select>
            <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition">
                <i class="fas fa-search mr-2"></i> Buscar
            </button>
        </form>
    </div>

    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table data-card="compacta" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Código</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">DNI</th>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Alumno</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">Celular</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">Sede</th>
                        <th data-card-prioritario class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                    </tr>
                </thead>
                <tbody id="alumnosTableBody" class="bg-white divide-y divide-gray-200">
                    @forelse($alumnos as $alumno)
                    <tr data-alumno-id="{{ $alumno->id_alumno }}" class="hover:bg-gray-50">
                        <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">{{ $alumno->alum_codigo }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">{{ $alumno->alum_numDoc }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ $alumno->nombreCompleto }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 hidden md:table-cell">{{ $alumno->alum_telefo ?? '-' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 hidden lg:table-cell">{{ $alumno->sede->sede_nombre ?? '-' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-center">
                            @if($alumno->alum_estado)
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Activo</span>
                            @else
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Inactivo</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-center">
                            <div class="flex justify-center gap-2">
                                <a href="{{ route('alumnos.show', $alumno->id_alumno) }}" data-action="ver" class="btn-accion text-blue-600 hover:text-blue-900" title="Ver ficha">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @can('create', App\Models\Venta::class)
                                @if($alumno->requiereMembresia)
                                <a href="{{ route('ventas.index', ['dni' => $alumno->alum_numDoc, 'abrir' => 'membresia']) }}" data-action="vender" class="btn-accion text-pink-600 hover:text-pink-900" title="Vender membresía">
                                    <i class="fas fa-id-card"></i>
                                </a>
                                @endif
                                @endcan
                                @can('update', $alumno)
                                <button type="button" data-action="editar" onclick="editAlumno({{ $alumno->id_alumno }})" class="btn-accion text-green-600 hover:text-green-900" title="Editar">
                                    <i class="fas fa-pen-to-square"></i>
                                </button>
                                @endcan
                                @can('delete', $alumno)
                                <form action="{{ route('alumnos.destroy', $alumno->id_alumno) }}" method="POST" class="inline" onsubmit="return confirm('¿Está seguro de eliminar este alumno?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" data-action="eliminar" class="btn-accion text-red-600 hover:text-red-900" title="Eliminar">
                                        <i class="fas fa-trash-can"></i>
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr id="alumnosEmptyRow">
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">No se encontraron alumnos.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($alumnos->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">
            {{ $alumnos->links() }}
        </div>
        @endif
    </div>

    @include('alumnos.create')
    @include('alumnos.edit', ['updateRoute' => route('alumnos.update', ['alumno' => ':id'])])

    @can('reportar', App\Models\Alumno::class)
    @include('alumnos.reporte-filtros')
    @endcan
</div>


@endsection
