<div class="relative sigg-reporte-resultados space-y-6" data-reporte-resultados>
    {{-- Resumen --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="text-sm text-gray-500">Total Cierres</p>
            <p class="text-3xl font-bold text-indigo-600">{{ $data['cantidad'] }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="text-sm text-gray-500">Diferencia Total</p>
            <p class="text-3xl font-bold {{ $data['total_diferencia'] >= 0 ? 'text-green-600' : 'text-red-600' }}">
                S/ {{ number_format($data['total_diferencia'], 2) }}
            </p>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="text-sm text-gray-500">Cierres con Diferencia</p>
            <p class="text-3xl font-bold text-orange-600">{{ $data['con_diferencia'] }}</p>
        </div>
    </div>

    {{-- Ingresos por método de pago --}}
    @if(!empty($data['por_metodo']) && count($data['por_metodo']))
    <div class="bg-white rounded-lg shadow-sm p-6">
        <h3 class="text-lg font-semibold text-gray-900 mb-3">Ingresos por método de pago</h3>
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-4 gap-4">
            @foreach($data['por_metodo'] as $metodo => $monto)
            <div class="bg-gray-50 rounded-lg p-4">
                <p class="text-sm text-gray-500">{{ $metodo }}</p>
                <p class="text-2xl font-bold text-pink-600">S/ {{ number_format($monto, 2) }}</p>
            </div>
            @endforeach
        </div>
    </div>
    @endif

    {{-- Tabla de Cierres --}}
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table data-card="compacta" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Empleado</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sede</th>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Apertura</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Cierre</th>
                        <th data-card-oculto class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Inicial</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Esperado</th>
                        <th data-card-oculto class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Entregado</th>
                        <th data-card-prioritario class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Diferencia</th>
                        <th data-card-prioritario class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Estado</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($data['cajas'] as $caja)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $caja->usuario->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $caja->sede->sede_nombre ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $caja->fecha_apertura->format('d/m/Y H:i') }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $caja->fecha_cierre ? $caja->fecha_cierre->format('d/m/Y H:i') : '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-900 text-right">S/ {{ number_format($caja->monto_inicial, 2) }}</td>
                        <td class="px-4 py-3 text-sm text-gray-900 text-right">S/ {{ number_format($caja->total_ingresos_esperado ?? 0, 2) }}</td>
                        <td class="px-4 py-3 text-sm text-gray-900 text-right">S/ {{ number_format($caja->monto_entregado ?? 0, 2) }}</td>
                        <td class="px-4 py-3 text-sm font-semibold text-right {{ ($caja->diferencia ?? 0) >= 0 ? 'text-green-600' : 'text-red-600' }}">
                            S/ {{ number_format($caja->diferencia ?? 0, 2) }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            @if($caja->estado === 'abierta')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Abierta</span>
                            @elseif($caja->estado === 'pendiente_cierre')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-amber-100 text-amber-800">Pendiente de cierre</span>
                            @elseif($caja->estado === 'pendiente_revision')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pendiente de revisión</span>
                            @elseif($caja->estado === 'observada')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Observada</span>
                            @elseif($caja->estado === 'cerrada')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">Cerrada</span>
                            @elseif($caja->estado === 'anulada')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">Anulada</span>
                            @else
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">{{ $caja->estado_formato }}</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="9" class="px-4 py-8 text-center text-gray-500">No se encontraron cierres de caja.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['cajas']->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">{{ $data['cajas']->links() }}</div>
        @endif
    </div>
</div>
