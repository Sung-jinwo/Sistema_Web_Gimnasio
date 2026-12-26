<div class="relative sigg-reporte-resultados space-y-6" data-reporte-resultados>
    {{-- Resumen --}}
    <div class="grid grid-cols-1 md:grid-cols-4 gap-6">
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="text-sm text-gray-500">Total Comisiones</p>
            <p class="text-3xl font-bold text-gray-900">{{ $data['cantidad'] }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="text-sm text-gray-500">Comisión Base</p>
            <p class="text-3xl font-bold text-blue-600">S/ {{ number_format($data['total_base'], 2) }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="text-sm text-gray-500">Penalizaciones</p>
            <p class="text-3xl font-bold text-red-600">- S/ {{ number_format($data['total_penalizaciones'], 2) }}</p>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-6">
            <p class="text-sm text-gray-500">Comisión Final</p>
            <p class="text-3xl font-bold text-green-600">S/ {{ number_format($data['total_final'], 2) }}</p>
        </div>
    </div>

    {{-- Resumen por Empleado --}}
    @if($data['por_empleado']->count() > 0)
    <div class="bg-white rounded-lg shadow-sm p-6">
        <h3 class="text-lg font-bold text-gray-900 mb-4">Resumen por Empleado</h3>
        <div class="overflow-x-auto">
            <table data-card="compacta" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Empleado</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Base</th>
                        <th class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Penalización</th>
                        <th data-card-prioritario class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Final</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @foreach($data['por_empleado'] as $empleado => $montos)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $empleado }}</td>
                        <td class="px-4 py-3 text-sm text-gray-900 text-right">S/ {{ number_format($montos['base'], 2) }}</td>
                        <td class="px-4 py-3 text-sm text-red-600 text-right">- S/ {{ number_format($montos['penalizacion'], 2) }}</td>
                        <td class="px-4 py-3 text-sm font-semibold text-green-600 text-right">S/ {{ number_format($montos['final'], 2) }}</td>
                    </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    @endif

    {{-- Tabla de Comisiones --}}
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="p-4 border-b border-gray-200">
            <h3 class="text-lg font-bold text-gray-900">Detalle de Comisiones</h3>
        </div>
        <div class="overflow-x-auto">
            <table data-card="compacta" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Empleado</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Venta</th>
                        <th data-card-oculto class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Base</th>
                        <th data-card-oculto class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Penalización</th>
                        <th data-card-prioritario class="px-4 py-3 text-right text-xs font-medium text-gray-500 uppercase">Final</th>
                        <th data-card-prioritario class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Estado</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($data['comisiones'] as $comision)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $comision->created_at->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $comision->usuario->name ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm">
                            @if($comision->tipo === 'membresia')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-pink-100 text-pink-800">Membresía</span>
                            @else
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">Venta</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $comision->venta->alumno->nombreCompleto ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-900 text-right">S/ {{ number_format($comision->comision_base, 2) }}</td>
                        <td class="px-4 py-3 text-sm text-red-600 text-right">- S/ {{ number_format($comision->penalizacion, 2) }}</td>
                        <td class="px-4 py-3 text-sm font-semibold text-green-600 text-right">S/ {{ number_format($comision->comision_final, 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            <x-badge-estado-comision :estado="$comision->estado" />
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-gray-500">No se encontraron comisiones.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['comisiones']->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">{{ $data['comisiones']->links() }}</div>
        @endif
    </div>
</div>
