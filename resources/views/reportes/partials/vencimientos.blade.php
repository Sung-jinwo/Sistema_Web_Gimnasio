<div class="relative sigg-reporte-resultados space-y-6" data-reporte-resultados>
    {{-- Resumen --}}
    <div class="bg-white rounded-lg shadow-sm p-6">
        <p class="text-sm text-gray-500">Total Vencimientos</p>
        <p class="text-3xl font-bold text-orange-600">{{ $data['cantidad'] }}</p>
    </div>

    {{-- Tabla --}}
    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table data-card="compacta" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Alumno</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">DNI</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Teléfono</th>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Membresía</th>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vencimiento</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sede</th>
                        <th data-card-prioritario class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Estado</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Acción</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($data['vencimientos'] as $vencimiento)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $vencimiento->alumno->nombreCompleto ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $vencimiento->alumno->alum_numDoc ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $vencimiento->alumno->alum_telefo ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $vencimiento->membresia->mem_nombre ?? '-' }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">
                            {{ \Carbon\Carbon::parse($vencimiento->fecha_fin)->format('d/m/Y') }}
                            @php
                                $hoy = now()->format('Y-m-d');
                                $vencida = $vencimiento->estado === 'vencida' || $vencimiento->fecha_fin < $hoy;
                            @endphp
                            @if($vencida)
                                <span class="text-xs text-red-600 block">
                                    ({{ \Carbon\Carbon::parse($vencimiento->fecha_fin)->diffInDays(now()) }} días)
                                </span>
                            @else
                                <span class="text-xs text-yellow-600 block">
                                    ({{ now()->diffInDays(\Carbon\Carbon::parse($vencimiento->fecha_fin)) }} días)
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-700">{{ $vencimiento->alumno->sede->sede_nombre ?? '-' }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($vencida)
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Vencida</span>
                            @else
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Por Vencer</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            @if($vencimiento->alumno && $vencimiento->alumno->alum_telefo)
                                <a href="https://wa.me/51{{ substr(preg_replace('/[^0-9]/', '', $vencimiento->alumno->alum_telefo), 1) }}?text={{ urlencode('Hola ' . $vencimiento->alumno->alum_nombre . ', tu membresía está próxima a vencer.') }}"
                                   target="_blank"
                                   class="inline-flex items-center px-2 py-1 bg-green-600 text-white rounded text-xs hover:bg-green-700">
                                    <i class="fab fa-whatsapp mr-1"></i> WhatsApp
                                </a>
                            @else
                                <span class="text-xs text-gray-400">Sin teléfono</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="8" class="px-4 py-8 text-center text-gray-500">No se encontraron vencimientos.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($data['vencimientos']->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">{{ $data['vencimientos']->links() }}</div>
        @endif
    </div>
</div>
