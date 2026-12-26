<div class="relative sigg-reporte-resultados space-y-6" data-reporte-resultados>
    {{-- Resumen --}}
    <div class="bg-white rounded-lg shadow-sm p-6">
        <p class="text-sm text-gray-500">Total Membresías</p>
        <p class="text-3xl font-bold text-purple-600">{{ $data['cantidad'] }}</p>
    </div>

    {{-- Tabla --}}
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table data-card="compacta" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Alumno</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">DNI</th>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Membresía</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Inicio</th>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vencimiento</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sede</th>
                        <th data-card-prioritario class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Estado</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($data['membresias'] as $membresia)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $membresia->alumno->nombreCompleto ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $membresia->alumno->alum_numDoc ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $membresia->membresia->mem_nombre ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ \Carbon\Carbon::parse($membresia->fecha_inicio)->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ \Carbon\Carbon::parse($membresia->fecha_fin)->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $membresia->alumno->sede->sede_nombre ?? '-' }}</td>
                        <td class="px-4 py-3 text-center">
                            @php
                                $hoy = now()->format('Y-m-d');
                                $vencida = $membresia->estado === 'vencida' || $membresia->fecha_fin < $hoy;
                                $porVencer = !$vencida && now()->diffInDays(\Carbon\Carbon::parse($membresia->fecha_fin)) <= 5;
                            @endphp
                            @if($vencida)
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Vencida</span>
                            @elseif($porVencer)
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Por Vencer</span>
                            @else
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Activa</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="7" class="px-4 py-8 text-center text-gray-500">No se encontraron membresías.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['membresias']->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">{{ $data['membresias']->links() }}</div>
        @endif
    </div>
</div>
