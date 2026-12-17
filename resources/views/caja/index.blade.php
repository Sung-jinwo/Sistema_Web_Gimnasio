@extends('layouts.app')

@section('page-title', 'Caja por sede')
@section('page-subtitle', 'Apertura y estado operativo del día')

@section('content')
<div x-data="{ showAperturaModal: false }" class="w-full space-y-5">
    <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
        <div>
            <p class="text-sm font-medium text-gray-700">Día operativo</p>
            <p class="text-lg font-semibold text-gray-900 tabular-nums">{{ today()->format('d/m/Y') }}</p>
        </div>
    </div>

    @if($esAdmin)
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
            <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Abiertas hoy</p>
                <p class="mt-2 text-3xl font-bold text-gray-900 tabular-nums">{{ $cajasAbiertasHoy }}</p>
                <p class="mt-1 text-sm text-gray-500">Cajas individuales en operación.</p>
            </div>
            <div class="rounded-lg bg-white p-5 shadow-sm border border-gray-200">
                <p class="text-xs font-semibold uppercase tracking-wide text-gray-500">Pendientes de cierre</p>
                <p class="mt-2 text-3xl font-bold {{ $pendientesCierre > 0 ? 'text-amber-600' : 'text-gray-900' }} tabular-nums">{{ $pendientesCierre }}</p>
                <p class="mt-1 text-sm text-gray-500">Revisa cada entrega desde su detalle.</p>
            </div>
        </div>
        <div class="rounded-lg border border-blue-200 bg-blue-50 p-4 text-sm text-blue-900">
            <p class="font-semibold"><i class="fas fa-circle-info mr-2"></i>El cierre es administrativo</p>
            <p class="mt-1">Selecciona al empleado y la fecha en los filtros inferiores para revisar sus operaciones y cerrar su caja.</p>
        </div>
    @else
        @if($cajaPropiaAbierta)
            <section class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
                <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-center sm:justify-between">
                    <div class="flex items-start gap-4">
                        <div class="flex h-11 w-11 shrink-0 items-center justify-center rounded-lg bg-green-100 text-green-700"><i class="fas fa-cash-register"></i></div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-lg font-bold text-gray-900">Tu caja está abierta</h2>
                                <x-badge variant="success" size="sm">En operación</x-badge>
                            </div>
                            <p class="mt-1 text-sm text-gray-500">Apertura {{ $cajaPropiaAbierta->fecha_apertura->format('H:i') }} · {{ $cajaPropiaAbierta->sede?->sede_nombre ?? 'Operación multisede' }}</p>
                        </div>
                    </div>
                    <a href="{{ route('caja.show', $cajaPropiaAbierta) }}" class="inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg bg-pink-600 px-4 py-2 text-sm font-semibold text-white hover:bg-pink-700 focus:outline-none focus:ring-2 focus:ring-pink-500 focus:ring-offset-2 active:scale-[.97]">
                        Ver actividad <i class="fas fa-arrow-right"></i>
                    </a>
                </div>
                <div class="grid grid-cols-2 divide-x divide-gray-200 border-t border-gray-200 bg-gray-50">
                    <div class="p-4"><p class="text-xs font-medium text-gray-500">Monto inicial</p><p class="mt-1 text-xl font-bold text-gray-900 tabular-nums">S/ {{ number_format($cajaPropiaAbierta->monto_inicial, 2) }}</p></div>
                    <div class="p-4"><p class="text-xs font-medium text-gray-500">Fecha operativa</p><p class="mt-1 text-base font-semibold text-gray-900 tabular-nums">{{ $cajaPropiaAbierta->fecha_operativa?->format('d/m/Y') }}</p></div>
                </div>
            </section>
        @elseif(!$bloqueoApertura)
            <section class="rounded-lg bg-white p-6 shadow-sm border border-gray-200">
                <div class="max-w-xl">
                    <div class="flex h-12 w-12 items-center justify-center rounded-lg bg-pink-100 text-pink-700"><i class="fas fa-cash-register text-lg"></i></div>
                    <h2 class="mt-4 text-xl font-bold text-gray-900">Inicia tu jornada de caja</h2>
                    <p class="mt-2 text-sm leading-6 text-gray-500">La caja agrupará exclusivamente tus ventas, cobros, gastos y comisiones del día. Administración verificará la entrega al cierre.</p>
                    @can('abrir', App\Models\Caja::class)
                        <button type="button" @click="showAperturaModal = true" class="mt-5 inline-flex min-h-[44px] items-center justify-center gap-2 rounded-lg bg-pink-600 px-5 py-2 text-sm font-semibold text-white hover:bg-pink-700 focus:outline-none focus:ring-2 focus:ring-pink-500 focus:ring-offset-2 active:scale-[.97]"><i class="fas fa-lock-open"></i> Abrir mi caja</button>
                    @endcan
                </div>
            </section>
        @else
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900"><p class="font-semibold"><i class="fas fa-triangle-exclamation mr-2"></i>{{ $bloqueoApertura }}</p></div>
        @endif

        @if($pendientesCierre > 0)
            <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
                <p class="font-semibold">Tienes {{ $pendientesCierre }} caja(s) anterior(es) pendiente(s) de cierre administrativo.</p>
                <p class="mt-1">Administración revisará la entrega. Puedes consultar su estado en el historial inferior.</p>
            </div>
        @endif
    @endif

    @if($cajasPendientesCierre->isNotEmpty())
        <section class="overflow-hidden rounded-lg border border-amber-200 bg-white shadow-sm" aria-labelledby="titulo-cajas-pendientes">
            <div class="border-b border-amber-200 bg-amber-50 px-4 py-3">
                <h2 id="titulo-cajas-pendientes" class="font-bold text-amber-900">Cajas pendientes de cierre</h2>
                <p class="mt-1 text-sm text-amber-800">Estas son las cajas sin cerrar. Revisa la fecha operativa y abre el detalle para cerrar cada una.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full" data-card="compacta">
                    <thead class="border-b border-gray-200 bg-gray-50">
                        <tr>
                            <th data-card-prioritario class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Empleado</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Sede</th>
                            <th data-card-prioritario class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Fecha operativa</th>
                            <th class="px-4 py-3 text-left text-xs font-semibold uppercase tracking-wide text-gray-500">Apertura</th>
                            <th class="px-4 py-3 text-right text-xs font-semibold uppercase tracking-wide text-gray-500">Inicial</th>
                            <th class="px-4 py-3 text-center text-xs font-semibold uppercase tracking-wide text-gray-500">Acciones</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($cajasPendientesCierre as $cajaPendiente)
                            <tr class="hover:bg-amber-50/40">
                                <td class="px-4 py-3 text-sm font-semibold text-gray-900">{{ $cajaPendiente->usuario->name ?? '—' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600">{{ $cajaPendiente->sede?->sede_nombre ?? 'Multisede' }}</td>
                                <td class="px-4 py-3 text-sm font-semibold text-gray-900 tabular-nums">{{ $cajaPendiente->fecha_operativa?->format('d/m/Y') ?? '—' }}</td>
                                <td class="px-4 py-3 text-sm text-gray-600 tabular-nums">{{ $cajaPendiente->fecha_apertura?->format('H:i') ?? '—' }}</td>
                                <td class="px-4 py-3 text-right text-sm font-semibold text-gray-900 tabular-nums">S/ {{ number_format($cajaPendiente->monto_inicial, 2) }}</td>
                                <td class="px-4 py-3 text-center">
                                    <a href="{{ route('caja.show', $cajaPendiente) }}" class="inline-flex min-h-[40px] items-center justify-center gap-2 rounded-lg bg-amber-600 px-3 py-2 text-sm font-semibold text-white hover:bg-amber-700 focus:outline-none focus:ring-2 focus:ring-amber-500 focus:ring-offset-2">
                                        <i class="fas fa-lock"></i> Revisar cierre
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @include('caja._historial')

    @can('abrir', App\Models\Caja::class)
        <x-modal-form show="showAperturaModal" title="Abrir mi caja" subtitle="Registra el efectivo con el que inicias" icon='<i class="fas fa-cash-register text-white"></i>' size="sm" headerColor="pink">
            <form method="POST" action="{{ route('caja.apertura') }}" class="space-y-4">
                @csrf
                <div>
                    <label for="monto_inicial" class="mb-1 block text-sm font-medium text-gray-700">Monto inicial (S/) <span class="text-red-500">*</span></label>
                    <input type="number" step="0.01" id="monto_inicial" name="monto_inicial" value="{{ old('monto_inicial', 0) }}" required min="0" class="min-h-[44px] w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-transparent focus:ring-2 focus:ring-pink-500">
                </div>
                <div class="flex flex-col sm:flex-row gap-3 pt-4">
                    <button type="button" @click="showAperturaModal = false" class="flex-1 min-h-[44px] rounded-lg border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50">Cancelar</button>
                    <button type="submit" class="flex-1 min-h-[44px] rounded-lg bg-pink-600 px-4 py-2 font-semibold text-white hover:bg-pink-700 disabled:cursor-wait disabled:opacity-50">Abrir caja</button>
                </div>
            </form>
        </x-modal-form>
    @endcan
</div>
@endsection
