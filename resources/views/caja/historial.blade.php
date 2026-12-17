@extends('layouts.app')

@section('page-title', 'Historial de Cajas')
@section('page-subtitle', 'Consulta por empleado y fecha operativa')

@section('content')
<div class="w-full space-y-5">
    <div class="flex items-center justify-between gap-3">
        <a href="{{ route('caja.index') }}" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-pink-500 focus:ring-offset-2">
            <i class="fas fa-arrow-left text-pink-600"></i> Volver a Caja
        </a>
    </div>

    <form method="GET" action="{{ route('caja.historial') }}" class="rounded-lg bg-white p-4 shadow-sm border border-gray-200">
        <div class="grid grid-cols-1 {{ $esAdmin ? 'sm:grid-cols-2 lg:grid-cols-[minmax(0,1fr)_minmax(0,1.5fr)_auto]' : 'sm:grid-cols-[minmax(0,1fr)_auto]' }} gap-4 items-end">
            <div>
                <label for="fecha" class="mb-1 block text-sm font-medium text-gray-700">Fecha operativa</label>
                <input type="date" id="fecha" name="fecha" value="{{ $fechaOperativa }}" class="min-h-[44px] w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-transparent focus:ring-2 focus:ring-pink-500">
            </div>
            @if($esAdmin)
                <div>
                    <label for="empleado" class="mb-1 block text-sm font-medium text-gray-700">Empleado</label>
                    <select id="empleado" name="empleado" class="min-h-[44px] w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-transparent focus:ring-2 focus:ring-pink-500">
                        <option value="">Todos los empleados</option>
                        @foreach($empleados as $empleado)
                            <option value="{{ $empleado->id }}" @selected((string) request('empleado') === (string) $empleado->id)>{{ $empleado->name }}</option>
                        @endforeach
                    </select>
                </div>
            @endif
            <button type="submit" class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg bg-pink-600 px-5 py-2 text-sm font-semibold text-white hover:bg-pink-700 focus:outline-none focus:ring-2 focus:ring-pink-500 focus:ring-offset-2 active:scale-[.97]">
                <i class="fas fa-filter"></i> Ver cajas
            </button>
        </div>
    </form>

    <section class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
        <div class="flex flex-col gap-1 border-b border-gray-200 px-4 py-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <h2 class="text-lg font-bold text-gray-900">Jornada {{ \Carbon\Carbon::parse($fechaOperativa)->format('d/m/Y') }}</h2>
                <p class="text-sm text-gray-500">{{ $cajas->total() }} caja(s) encontrada(s)</p>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="w-full" data-card="compacta">
                <thead class="bg-gray-50 border-b border-gray-200">
                    <tr>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Empleado</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Sede</th>
                        <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Horario</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Inicial</th>
                        <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Entregado</th>
                        <th data-card-prioritario class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">Estado</th>
                        <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">Acciones</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-gray-100">
                    @forelse($cajas as $caja)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $caja->usuario->name ?? '—' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600">{{ $caja->sede?->sede_nombre ?? 'Multisede' }}</td>
                            <td class="px-4 py-3 text-sm text-gray-600 tabular-nums">
                                {{ $caja->fecha_apertura?->format('H:i') }}
                                @if($caja->fecha_cierre) · {{ $caja->fecha_cierre->format('H:i') }} @endif
                            </td>
                            <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900 tabular-nums">S/ {{ number_format($caja->monto_inicial, 2) }}</td>
                            <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900 tabular-nums">{{ $caja->monto_entregado === null ? '—' : 'S/ '.number_format($caja->monto_entregado, 2) }}</td>
                            <td class="px-4 py-3 text-center">
                                @php($variant = match($caja->estado) { 'abierta' => 'success', 'cerrada' => 'info', 'pendiente_cierre', 'pendiente_revision', 'observada' => 'warning', default => 'default' })
                                <x-badge :variant="$variant" size="sm">{{ $caja->estado_formato }}</x-badge>
                            </td>
                            <td class="px-4 py-3 text-center">
                                <a href="{{ route('caja.show', $caja) }}" class="btn-accion text-pink-600 hover:text-pink-800" title="Ver detalle de caja" aria-label="Ver detalle de la caja de {{ $caja->usuario->name ?? 'empleado' }}"><i class="fas fa-eye"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="px-4 py-10 text-center text-sm text-gray-500">No hay cajas para los filtros seleccionados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($cajas->hasPages())
            <div class="border-t border-gray-200 px-4 py-3">{{ $cajas->links() }}</div>
        @endif
    </section>
</div>
@endsection
