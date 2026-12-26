<div class="relative sigg-reporte-resultados space-y-6" data-reporte-resultados>
    {{-- Resumen --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="text-sm text-gray-500">Total Gastos</p>
            <p class="text-3xl font-bold text-red-600">S/ {{ number_format($data['total'], 2) }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="text-sm text-gray-500">Cantidad</p>
            <p class="text-3xl font-bold text-gray-900">{{ $data['cantidad'] }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="text-sm text-gray-500">Promedio</p>
            <p class="text-3xl font-bold text-orange-600">S/ {{ number_format($data['cantidad'] > 0 ? $data['total'] / $data['cantidad'] : 0, 2) }}</p>
        </div>
    </div>

    {{-- Resumen por Categoría --}}
    @if($data['por_categoria']->count() > 0)
    <div class="bg-white rounded-lg shadow-sm p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Resumen por Categoría</h3>
        <div class="overflow-x-auto">
            <table data-card="compacta" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Categoría</th>
                        <th data-card-prioritario class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Total</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($data['por_categoria'] as $categoria => $total)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $categoria }}</td>
                        <td class="px-4 py-3 text-sm text-red-600 text-right">S/ {{ number_format($total, 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Tabla de Gastos --}}
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table data-card="compacta" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Concepto</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Categoría</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Usuario</th>
                        <th data-card-prioritario class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Monto</th>
                        <th data-card-prioritario class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Estado</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($data['gastos'] as $gasto)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm text-gray-500">{{ \Carbon\Carbon::parse($gasto->gas_fecha)->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $gasto->gas_concepto }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $gasto->categoria->cat_nombre ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $gasto->user->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm font-semibold text-red-600 text-right">S/ {{ number_format($gasto->gas_monto, 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($gasto->estado === 'pendiente')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pendiente</span>
                            @elseif($gasto->estado === 'aprobado')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Aprobado</span>
                            @else
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Rechazado</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="6" class="px-4 py-8 text-center text-gray-500">No se encontraron gastos.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['gastos']->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">{{ $data['gastos']->links() }}</div>
        @endif
    </div>
</div>
