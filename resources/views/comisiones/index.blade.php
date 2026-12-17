@extends('layouts.app')
@section('title', 'Comisiones - SIGG')
@section('page-title', 'Comisiones por empleado')
@section('page-subtitle', 'Revisa cada comisión, aprueba u observa, y liquida únicamente lo aprobado')
@section('content')
<div x-data="{ showDetalle: false, empleadoDetalle: null }" class="w-full space-y-5">
    <div class="grid md:grid-cols-3 gap-4">
        <article class="bg-white rounded-lg shadow-sm p-4">
            <p class="text-sm text-gray-500 mb-1">Base</p>
            <b class="text-2xl text-gray-900">S/ {{ number_format($resumen['total_base'], 2) }}</b>
        </article>
        <article class="bg-white rounded-lg shadow-sm p-4">
            <p class="text-sm text-gray-500 mb-1">Penalizaciones</p>
            <b class="text-2xl text-red-600">S/ {{ number_format($resumen['total_penalizaciones'], 2) }}</b>
        </article>
        <article class="bg-white rounded-lg shadow-sm p-4">
            <p class="text-sm text-gray-500 mb-1">Total final</p>
            <b class="text-2xl text-green-600">S/ {{ number_format($resumen['total_final'], 2) }}</b>
        </article>
    </div>

    <form method="GET" action="{{ route('comisiones.index') }}" class="bg-white rounded-lg shadow-sm p-4">
        <div class="grid sm:grid-cols-4 gap-3">
            <select name="empleado" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                <option value="">Todos los empleados</option>
                @foreach($empleados as $e)
                    <option value="{{ $e->id }}" @selected(request('empleado') == $e->id)>{{ $e->name }}</option>
                @endforeach
            </select>
            <select name="estado" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                <option value="">Todos los estados</option>
                @foreach(['esperando_pago' => 'Esperando pago', 'pendiente_revision' => 'Pendiente de revisión', 'aprobada' => 'Aprobada', 'observada' => 'Observada', 'liquidada' => 'Liquidada', 'anulada' => 'Anulada'] as $valor => $etiqueta)
                    <option value="{{ $valor }}" @selected(request('estado') == $valor)>{{ $etiqueta }}</option>
                @endforeach
            </select>
            <input type="date" name="fecha" value="{{ request('fecha') }}" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
            <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition">
                <i class="fas fa-filter mr-2"></i> Filtrar
            </button>
        </div>
    </form>

    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table data-card="compacta" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Empleado</th>
                        <th data-card-prioritario class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Comisiones</th>
                        <th data-card-oculto class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Base</th>
                        <th data-card-oculto class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Penalizaciones</th>
                        <th data-card-prioritario class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Final</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Detalle</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($gruposEmpleados as $grupo)
                    <tr data-empleado-id="{{ $grupo['fkuser'] }}" class="hover:bg-gray-50">
                        <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">{{ $grupo['usuario']->name ?? '-' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-center text-sm font-semibold text-gray-700">{{ $grupo['cantidad'] }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-center text-sm font-semibold text-gray-900">S/ {{ number_format($grupo['total_base'], 2) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-center text-sm font-semibold text-red-600">- S/ {{ number_format($grupo['total_penalizaciones'], 2) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-center text-sm font-bold text-green-600">S/ {{ number_format($grupo['total_final'], 2) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-center">
                            <button type="button"
                                @click="empleadoDetalle = {{ $grupo['fkuser'] }}; showDetalle = true"
                                class="inline-flex items-center gap-2 px-3 py-2 text-sm font-medium text-blue-700 bg-blue-50 rounded-lg hover:bg-blue-100 transition"
                                title="Ver comisiones">
                                <i class="fas fa-eye"></i>
                                <span>Detalle</span>
                            </button>
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">No hay comisiones registradas</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($gruposEmpleados->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">
            {{ $gruposEmpleados->links() }}
        </div>
        @endif
    </div>

    @if($gruposEmpleados->isNotEmpty())
        <x-modal-form show="showDetalle" title="Detalle de comisiones" subtitle="Comisiones incluidas en el filtro actual" size="5xl" header-color="pink">
            @foreach($gruposEmpleados as $grupo)
                <div data-empleado-detalle="{{ $grupo['fkuser'] }}" x-show="empleadoDetalle === {{ $grupo['fkuser'] }}" x-cloak>
                    <div class="mb-4 flex flex-col gap-1 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <p class="font-semibold text-gray-900">{{ $grupo['usuario']->name ?? '-' }}</p>
                            <p class="text-sm text-gray-500">{{ $grupo['cantidad'] }} comisión(es)</p>
                        </div>
                        <p class="text-sm font-semibold text-green-700">Total final: S/ {{ number_format($grupo['total_final'], 2) }}</p>
                    </div>

                    <div class="overflow-x-auto rounded-lg border border-gray-200">
                        <table class="min-w-full divide-y divide-gray-200" data-responsive="off">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Fecha</th>
                                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Venta / alumno</th>
                                    <th class="px-3 py-3 text-left text-xs font-medium uppercase tracking-wider text-gray-500">Tipo</th>
                                    <th class="px-3 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Base</th>
                                    <th class="px-3 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Penalización</th>
                                    <th class="px-3 py-3 text-right text-xs font-medium uppercase tracking-wider text-gray-500">Final</th>
                                    <th class="px-3 py-3 text-center text-xs font-medium uppercase tracking-wider text-gray-500">Estado</th>
                                    <th class="px-3 py-3 text-center text-xs font-medium uppercase tracking-wider text-gray-500">Ver</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-gray-200 bg-white">
                                @foreach($grupo['comisiones'] as $comision)
                                    <tr data-comision-id="{{ $comision->id_comision }}">
                                        <td class="px-3 py-3 whitespace-nowrap text-sm text-gray-600">{{ $comision->created_at->format('d/m/Y H:i') }}</td>
                                        <td class="px-3 py-3 text-sm text-gray-700">
                                            @if($comision->venta)
                                                <p class="font-medium text-gray-900">Venta #{{ $comision->venta->id_venta }}</p>
                                                <p class="text-xs text-gray-500">{{ $comision->venta->alumno->alum_nombre ?? 'Sin alumno' }}</p>
                                            @else
                                                <span class="text-gray-500">Sin venta asociada</span>
                                            @endif
                                        </td>
                                        <td class="px-3 py-3 whitespace-nowrap text-sm text-gray-600">{{ ucfirst($comision->tipo) }}</td>
                                        <td class="px-3 py-3 whitespace-nowrap text-right text-sm font-medium text-gray-900">S/ {{ number_format($comision->comision_base, 2) }}</td>
                                        <td class="px-3 py-3 whitespace-nowrap text-right text-sm font-medium text-red-600">- S/ {{ number_format($comision->penalizacion, 2) }}</td>
                                        <td class="px-3 py-3 whitespace-nowrap text-right text-sm font-bold text-green-600">S/ {{ number_format($comision->comision_final, 2) }}</td>
                                        <td class="px-3 py-3 whitespace-nowrap text-center"><x-badge-estado-comision :estado="$comision->estado" /></td>
                                        <td class="px-3 py-3 whitespace-nowrap text-center">
                                            <a href="{{ route('comisiones.show', $comision->id_comision) }}" class="btn-accion text-blue-600 hover:text-blue-900" title="Ver detalle individual">
                                                <i class="fas fa-eye"></i>
                                            </a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endforeach

            <x-slot name="footer">
                <div class="flex justify-end">
                    <button type="button" @click="showDetalle = false" class="px-4 py-2 text-sm font-medium text-gray-700 bg-white border border-gray-300 rounded-lg hover:bg-gray-50 transition">
                        Cerrar
                    </button>
                </div>
            </x-slot>
        </x-modal-form>
    @endif
</div>
@endsection
