<div class="relative sigg-reporte-resultados space-y-6" data-reporte-resultados>
    {{-- Resumen --}}
    <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="text-sm text-gray-500">Total Productos</p>
            <p class="text-3xl font-bold text-green-600">{{ $data['cantidad'] }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="text-sm text-gray-500">Total Stock</p>
            <p class="text-3xl font-bold text-blue-600">{{ $data['total_stock'] }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="text-sm text-gray-500">Valor Total</p>
            <p class="text-3xl font-bold text-purple-600">S/ {{ number_format($data['valor_total'], 2) }}</p>
        </div>
    </div>

    @if($data['stock_critico'] > 0)
    <div class="bg-red-50 border-l-4 border-red-500 p-4">
        <div class="flex items-center">
            <i class="fas fa-exclamation-triangle text-red-500 mr-3"></i>
            <p class="text-red-700"><strong>{{ $data['stock_critico'] }}</strong> producto(s) con stock crítico (por debajo del mínimo)</p>
        </div>
    </div>
    @endif

    {{-- Tabla --}}
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table data-card="compacta" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Código</th>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Producto</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Categoría</th>
                        <th data-card-prioritario class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Precio</th>
                        <th data-card-prioritario class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Stock</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Mínimo</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sede</th>
                        <th data-card-prioritario class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Estado</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($data['productos'] as $producto)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $producto->prod_codigo ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $producto->prod_nombre }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $producto->categoria->cat_nombre ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-900 text-right">S/ {{ number_format($producto->prod_precio, 2) }}</td>
                        <td class="px-4 py-3 text-sm font-semibold text-gray-900 text-right">{{ $producto->stock_mostrar }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500 text-right">{{ $producto->prod_stock_minimo }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $data['sede_mostrar'] ?? 'Todas' }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($producto->stock_mostrar <= 0)
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Sin Stock</span>
                            @elseif($producto->stock_mostrar <= $producto->prod_stock_minimo)
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Stock Crítico</span>
                            @else
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Disponible</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-gray-500">No se encontraron productos.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['productos']->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">{{ $data['productos']->links() }}</div>
        @endif
    </div>
</div>
