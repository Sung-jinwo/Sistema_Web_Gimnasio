@extends('layouts.app')

@section('page-title', 'Detalle de caja')
@section('page-subtitle', 'Actividad individual del empleado')

@section('content')
<div x-data="{ showCierreModal: false }" class="w-full space-y-5">
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <a href="{{ route('caja.historial', ['fecha' => $caja->fecha_operativa?->format('Y-m-d'), 'empleado' => auth()->user()->hasRole('Administrador') ? $caja->fkuser : null]) }}" class="inline-flex min-h-[44px] items-center gap-2 self-start rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-pink-500 focus:ring-offset-2">
            <i class="fas fa-arrow-left text-pink-600"></i> Volver al historial
        </a>
        <div class="flex flex-wrap gap-2">
            @can('verPdf', $caja)
                @if($caja->estado === 'cerrada')
                    <a href="{{ route('caja.pdf', $caja) }}" target="_blank" class="inline-flex min-h-[44px] items-center gap-2 rounded-lg border border-gray-300 bg-white px-4 py-2 text-sm font-semibold text-gray-700 shadow-sm hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-pink-500 focus:ring-offset-2"><i class="fas fa-file-pdf text-red-600"></i> Descargar cierre</a>
                @endif
            @endcan
            @can('cerrar', $caja)
                <button type="button" @click="showCierreModal = true" @disabled($tienePendientes) class="inline-flex min-h-[44px] items-center gap-2 rounded-lg bg-pink-600 px-5 py-2 text-sm font-semibold text-white hover:bg-pink-700 focus:outline-none focus:ring-2 focus:ring-pink-500 focus:ring-offset-2 active:scale-[.97] disabled:cursor-not-allowed disabled:opacity-50">
                    <i class="fas fa-lock"></i> Cerrar caja
                </button>
            @endcan
        </div>
    </div>

    <section class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
        <div class="flex flex-col gap-4 p-5 sm:flex-row sm:items-start sm:justify-between">
            <div class="flex items-start gap-4">
                <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-lg bg-pink-100 text-lg text-pink-700"><i class="fas fa-user-tie"></i></div>
                <div>
                    <h2 class="text-xl font-bold text-gray-900">{{ $caja->usuario->name ?? 'Empleado' }}</h2>
                    <p class="mt-1 text-sm text-gray-500">{{ $caja->sede?->sede_nombre ?? 'Operación multisede' }} · jornada {{ $caja->fecha_operativa?->format('d/m/Y') }}</p>
                    <p class="mt-1 text-xs text-gray-400 tabular-nums">Apertura {{ $caja->fecha_apertura_formato }} @if($caja->fecha_cierre) · Cierre {{ $caja->fecha_cierre_formato }} @endif</p>
                </div>
            </div>
            @php($variant = match($caja->estado) { 'abierta' => 'success', 'cerrada' => 'info', 'pendiente_cierre', 'pendiente_revision', 'observada' => 'warning', default => 'default' })
            <x-badge :variant="$variant" size="lg">{{ $caja->estado_formato }}</x-badge>
        </div>
    </section>

    @if($tienePendientes && auth()->user()->hasRole('Administrador'))
        <div class="rounded-lg border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">
            <p class="font-semibold"><i class="fas fa-triangle-exclamation mr-2"></i>Hay operaciones por resolver</p>
            <p class="mt-1">Aprueba o rechaza los gastos y revisa las comisiones antes de cerrar esta caja.</p>
        </div>
    @endif

    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4">
        <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200"><p class="text-xs font-medium text-gray-500">Monto inicial</p><p class="mt-2 text-xl font-bold text-gray-900 tabular-nums">S/ {{ number_format($caja->monto_inicial, 2) }}</p></div>
        <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200"><p class="text-xs font-medium text-gray-500">Total esperado</p><p class="mt-2 text-xl font-bold text-gray-900 tabular-nums">S/ {{ number_format($montoEsperado, 2) }}</p></div>
        <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200"><p class="text-xs font-medium text-gray-500">Total entregado</p><p class="mt-2 text-xl font-bold text-gray-900 tabular-nums">{{ $caja->monto_entregado === null ? '—' : 'S/ '.number_format($caja->monto_entregado, 2) }}</p></div>
        <div class="rounded-lg bg-white p-4 shadow-sm border border-gray-200"><p class="text-xs font-medium text-gray-500">Diferencia total</p><p class="mt-2 text-xl font-bold {{ $caja->diferencia > 0 ? 'text-red-600' : ($caja->diferencia < 0 ? 'text-amber-600' : 'text-gray-900') }} tabular-nums">{{ $caja->diferencia === null ? '—' : 'S/ '.number_format($caja->diferencia, 2) }}</p></div>
    </div>

    @if($gastosPendientes->isNotEmpty() && auth()->user()->hasRole('Administrador'))
        <section class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
            <div class="border-b border-gray-200 px-4 py-3 flex items-center justify-between"><h3 class="font-bold text-gray-900">Gastos pendientes</h3><button type="button" onclick="document.querySelectorAll('form[action*=&quot;gastos.aprobar&quot;]').forEach(f=>f.submit())" class="text-sm font-semibold text-green-700 hover:underline">Aprobar todos</button></div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Concepto</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Método</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Monto</th><th class="px-4 py-3 text-center text-xs font-semibold uppercase text-gray-500">Acciones</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($gastosPendientes as $gastoPendiente)
                            <tr><td class="px-4 py-3 text-sm text-gray-900">{{ $gastoPendiente->gas_concepto }}</td><td class="px-4 py-3 text-sm text-gray-600">{{ $gastoPendiente->metodo?->metod_nombre ?? '—' }}</td><td class="px-4 py-3 text-right text-sm font-semibold tabular-nums">S/ {{ number_format($gastoPendiente->gas_monto, 2) }}</td><td class="px-4 py-3"><div class="flex justify-center gap-2"><form method="POST" action="{{ route('gastos.aprobar', $gastoPendiente) }}">@csrf<input type="hidden" name="redirect_to" value="{{ url()->current() }}"><button class="btn-accion text-green-600" title="Aprobar gasto"><i class="fas fa-check"></i></button></form><form method="POST" action="{{ route('gastos.rechazar', $gastoPendiente) }}">@csrf<input type="hidden" name="redirect_to" value="{{ url()->current() }}"><button class="btn-accion text-red-600" title="Rechazar gasto"><i class="fas fa-xmark"></i></button></form></div></td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    @if($comisionesBloqueantes->isNotEmpty() && auth()->user()->hasRole('Administrador'))
        <section class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
            <div class="border-b border-gray-200 px-4 py-3 flex items-center justify-between"><h3 class="font-bold text-gray-900">Comisiones por revisar</h3><form method="POST" action="{{ route('comisiones.aprobar-seleccion') }}" class="inline">@csrf @foreach($comisionesBloqueantes as $cb)<input type="hidden" name="comisiones[]" value="{{ $cb->id_comision }}">@endforeach<input type="hidden" name="redirect_to" value="{{ url()->current() }}"><button type="submit" class="text-sm font-semibold text-green-700 hover:underline">Aprobar todas</button></form></div>
            <div class="overflow-x-auto">
                <table class="w-full">
                    <thead class="bg-gray-50"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Beneficiario</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Venta</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Comisión</th><th class="px-4 py-3 text-center text-xs font-semibold uppercase text-gray-500">Acciones</th></tr></thead>
                    <tbody class="divide-y divide-gray-100">
                        @foreach($comisionesBloqueantes as $comisionPendiente)
                            <tr><td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $comisionPendiente->usuario?->name ?? '—' }}</td><td class="px-4 py-3 text-sm text-gray-600">#{{ $comisionPendiente->fkventa ?? '—' }}</td><td class="px-4 py-3 text-right text-sm font-semibold tabular-nums">S/ {{ number_format($comisionPendiente->comision_final, 2) }}</td><td class="px-4 py-3"><div class="flex flex-wrap justify-center gap-2"><form method="POST" action="{{ route('comisiones.aprobar', $comisionPendiente) }}">@csrf<input type="hidden" name="redirect_to" value="{{ url()->current() }}"><button class="inline-flex min-h-[40px] items-center gap-1 rounded-lg px-3 py-2 text-sm font-semibold text-green-700 hover:bg-green-50"><i class="fas fa-check"></i> Aprobar</button></form><form method="POST" action="{{ route('comisiones.observar', $comisionPendiente) }}" class="flex gap-2"><input type="hidden" name="redirect_to" value="{{ url()->current() }}"><input name="observacion" required aria-label="Motivo de observación" class="min-h-[40px] min-w-0 rounded-lg border border-gray-300 px-2 text-sm" placeholder="Motivo"><button class="inline-flex min-h-[40px] items-center gap-1 rounded-lg px-3 py-2 text-sm font-semibold text-red-700 hover:bg-red-50"><i class="fas fa-eye"></i> Observar</button></form></div></td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </section>
    @endif

    <div class="grid grid-cols-1 gap-5 xl:grid-cols-2">
        <section class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
            <div class="border-b border-gray-200 px-4 py-3"><h3 class="font-bold text-gray-900">Ventas</h3><p class="text-sm text-gray-500">{{ $ventas['cantidad'] }} operación(es) · S/ {{ number_format($ventas['total'], 2) }}</p></div>
            <div class="max-h-80 overflow-auto"><table class="w-full" data-responsive="off"><thead class="sticky top-0 bg-gray-50"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Alumno</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Tipo</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Total</th></tr></thead><tbody class="divide-y divide-gray-100">@forelse($ventas['ventas'] as $venta)<tr><td class="px-4 py-3 text-sm text-gray-900">{{ $venta->alumno?->alum_nombre }} {{ $venta->alumno?->alum_apellido }}</td><td class="px-4 py-3 text-sm text-gray-600">{{ ucfirst($venta->tipo_venta ?? 'venta') }}</td><td class="px-4 py-3 text-right text-sm font-semibold tabular-nums">S/ {{ number_format($venta->venta_total, 2) }}</td></tr>@empty<tr><td colspan="3" class="px-4 py-8 text-center text-sm text-gray-500">Sin ventas registradas.</td></tr>@endforelse</tbody></table></div>
        </section>

        <section class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
            <div class="border-b border-gray-200 px-4 py-3"><h3 class="font-bold text-gray-900">Cobros</h3><p class="text-sm text-gray-500">{{ $pagos['cantidad'] }} cobro(s) · S/ {{ number_format($pagos['total'], 2) }}</p></div>
            <div class="max-h-80 overflow-auto"><table class="w-full" data-responsive="off"><thead class="sticky top-0 bg-gray-50"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Concepto</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Método</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Monto</th></tr></thead><tbody class="divide-y divide-gray-100">@forelse($pagos['pagos'] as $pago)<tr><td class="px-4 py-3 text-sm text-gray-900">Venta #{{ $pago->fkventa }}</td><td class="px-4 py-3 text-sm text-gray-600">{{ $pago->metodo?->metod_nombre ?? '—' }}</td><td class="px-4 py-3 text-right text-sm font-semibold tabular-nums">S/ {{ number_format($pago->monto, 2) }}</td></tr>@empty<tr><td colspan="3" class="px-4 py-8 text-center text-sm text-gray-500">Sin cobros registrados.</td></tr>@endforelse</tbody></table></div>
        </section>

        <section class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
            <div class="border-b border-gray-200 px-4 py-3"><h3 class="font-bold text-gray-900">Gastos aprobados</h3><p class="text-sm text-gray-500">{{ $gastos['cantidad'] }} gasto(s) · S/ {{ number_format($gastos['total'], 2) }}</p></div>
            <div class="max-h-80 overflow-auto"><table class="w-full" data-responsive="off"><thead class="sticky top-0 bg-gray-50"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Concepto</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Método</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Monto</th></tr></thead><tbody class="divide-y divide-gray-100">@forelse($gastos['gastos'] as $gasto)<tr><td class="px-4 py-3 text-sm text-gray-900">{{ $gasto->gas_concepto }}</td><td class="px-4 py-3 text-sm text-gray-600">{{ $gasto->metodo?->metod_nombre ?? '—' }}</td><td class="px-4 py-3 text-right text-sm font-semibold tabular-nums">S/ {{ number_format($gasto->gas_monto, 2) }}</td></tr>@empty<tr><td colspan="3" class="px-4 py-8 text-center text-sm text-gray-500">Sin gastos aprobados.</td></tr>@endforelse</tbody></table></div>
        </section>

        <section class="overflow-hidden rounded-lg bg-white shadow-sm border border-gray-200">
            <div class="border-b border-gray-200 px-4 py-3"><h3 class="font-bold text-gray-900">Comisiones generadas</h3><p class="text-sm text-gray-500">{{ $comisiones['cantidad'] }} comisión(es) · S/ {{ number_format($comisiones['total_final'], 2) }}</p></div>
            <div class="max-h-80 overflow-auto"><table class="w-full" data-responsive="off"><thead class="sticky top-0 bg-gray-50"><tr><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Beneficiario</th><th class="px-4 py-3 text-left text-xs font-semibold uppercase text-gray-500">Estado</th><th class="px-4 py-3 text-right text-xs font-semibold uppercase text-gray-500">Final</th></tr></thead><tbody class="divide-y divide-gray-100">@forelse($comisiones['comisiones'] as $comision)<tr><td class="px-4 py-3 text-sm text-gray-900">{{ $comision->usuario?->name ?? $caja->usuario?->name }}</td><td class="px-4 py-3 text-sm text-gray-600">{{ $comision->estado_formato }}</td><td class="px-4 py-3 text-right text-sm font-semibold tabular-nums">S/ {{ number_format($comision->comision_final, 2) }}</td></tr>@empty<tr><td colspan="3" class="px-4 py-8 text-center text-sm text-gray-500">Sin comisiones generadas.</td></tr>@endforelse</tbody></table></div>
        </section>
    </div>

    @can('cerrar', $caja)
        <x-modal-form show="showCierreModal" title="Cerrar caja" subtitle="Verifica la entrega total del empleado" icon='<i class="fas fa-lock text-white"></i>' size="sm" headerColor="pink">
            <form method="POST" action="{{ route('caja.cierre', $caja) }}" class="space-y-4">
                @csrf
                <div class="rounded-lg bg-gray-50 p-4">
                    <p class="text-xs font-medium text-gray-500">Total esperado por el sistema</p>
                    <p class="mt-1 text-2xl font-bold text-gray-900 tabular-nums">S/ {{ number_format($montoEsperado, 2) }}</p>
                </div>
                <div><label for="monto_entregado" class="mb-1 block text-sm font-medium text-gray-700">Monto total entregado (S/) <span class="text-red-500">*</span></label><input type="number" step="0.01" min="0" required id="monto_entregado" name="monto_entregado" value="{{ old('monto_entregado') }}" class="min-h-[44px] w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-transparent focus:ring-2 focus:ring-pink-500"></div>
                <div><label for="observacion" class="mb-1 block text-sm font-medium text-gray-700">Observación</label><textarea id="observacion" name="observacion" maxlength="1000" rows="3" class="w-full rounded-lg border border-gray-300 px-3 py-2 focus:border-transparent focus:ring-2 focus:ring-pink-500">{{ old('observacion') }}</textarea></div>
                <div class="flex flex-col sm:flex-row gap-3 pt-4"><button type="button" @click="showCierreModal = false" class="flex-1 min-h-[44px] rounded-lg border border-gray-300 px-4 py-2 text-gray-700 hover:bg-gray-50">Cancelar</button><button type="submit" class="flex-1 min-h-[44px] rounded-lg bg-pink-600 px-4 py-2 font-semibold text-white hover:bg-pink-700 disabled:cursor-wait disabled:opacity-50">Confirmar cierre</button></div>
            </form>
        </x-modal-form>
    @endcan
</div>
@endsection
