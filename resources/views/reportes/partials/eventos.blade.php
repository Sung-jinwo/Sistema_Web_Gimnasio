<div class="relative sigg-reporte-resultados space-y-5" data-reporte-resultados>
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-5 gap-4">
        <div class="bg-white rounded-lg shadow-sm p-4">
            <p class="text-sm text-gray-500 mb-1">Eventos</p>
            <b class="text-2xl text-gray-900">{{ $totales['eventos'] }}</b>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4">
            <p class="text-sm text-gray-500 mb-1">Inscritos</p>
            <b class="text-2xl text-gray-900">{{ $totales['inscritos'] }}</b>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4">
            <p class="text-sm text-gray-500 mb-1">Pagados</p>
            <b class="text-2xl text-green-600">{{ $totales['pagados'] }}</b>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4">
            <p class="text-sm text-gray-500 mb-1">Asistieron</p>
            <b class="text-2xl text-blue-600">{{ $totales['asistieron'] }}</b>
        </div>
        <div class="bg-white rounded-lg shadow-sm p-4">
            <p class="text-sm text-gray-500 mb-1">Recaudado</p>
            <b class="text-2xl text-pink-600">S/ {{ number_format($totales['recaudado'], 2) }}</b>
        </div>
    </div>

    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Evento</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Sede</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Precio</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Inscritos</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Pagados</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Asistieron</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Recaudado</th>
                        @can('eventos.ver')
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Lista</th>
                        @endcan
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($eventos as $evento)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm text-gray-900">{{ $evento->event_fecha->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $evento->event_nombre }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500 hidden md:table-cell">{{ $evento->sede->sede_nombre ?? '-' }}</td>
                        <td class="px-4 py-3 text-center text-sm font-semibold text-gray-900">S/ {{ number_format($evento->event_precio, 2) }}</td>
                        <td class="px-4 py-3 text-center text-sm">{{ $evento->inscritos_count }}</td>
                        <td class="px-4 py-3 text-center text-sm font-semibold text-green-600">{{ $evento->pagados_count }}</td>
                        <td class="px-4 py-3 text-center text-sm font-semibold text-blue-600">{{ $evento->asistieron_count }}</td>
                        <td class="px-4 py-3 text-center text-sm font-semibold text-pink-600">S/ {{ number_format($evento->recaudado, 2) }}</td>
                        @can('eventos.ver')
                        <td class="px-4 py-3 text-center">
                            <button type="button" @click="abrirLista({{ Js::from([
                                'nombre' => $evento->event_nombre,
                                'fecha' => $evento->event_fecha->format('d/m/Y'),
                                'previewUrl' => route('eventos.lista-pdf', ['evento' => $evento, 'preview' => 1]),
                                'downloadUrl' => route('eventos.lista-pdf', $evento),
                            ]) }})" class="inline-flex items-center px-3 py-1.5 bg-pink-600 text-white rounded-lg hover:bg-pink-700 text-xs font-medium">
                                <i class="fas fa-list-check mr-1"></i> Lista de asistencia
                            </button>
                        </td>
                        @endcan
                    </tr>
                    @empty
                    <tr><td colspan="{{ auth()->user()->can('eventos.ver') ? 9 : 8 }}" class="px-4 py-8 text-center text-gray-500">No hay eventos en el rango.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($eventos->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">{{ $eventos->links() }}</div>
        @endif
    </div>
</div>
