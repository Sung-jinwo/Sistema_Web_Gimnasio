@extends('layouts.app')

@section('page-title', 'Eventos')
@section('page-subtitle', 'Actividades por día: pagos y asistencia')

@section('content')
<div class="w-full space-y-5" x-data="{
    showCreateModal: {{ $errors->any() ? 'true' : 'false' }},
    showMasivoModal: false,
    masivoEstadoPago: 'completo',
    masivoMetodo: '',
    dniBusqueda: '',
    nombreAsistente: '',
    telefonoAsistente: '',
    alumnoId: '',
    buscando: false,
    async buscarPorDni() {
        const dni = (this.dniBusqueda || '').trim();
        this.alumnoId = '';
        if (dni.length < 3) { return; }
        this.buscando = true;
        try {
            const res = await fetch('{{ route('ventas.alumnos.buscar') }}?q=' + encodeURIComponent(dni), { headers: { 'Accept': 'application/json' } });
            const data = await res.json();
            const exacto = Array.isArray(data) ? data.find(a => a.alum_numDoc === dni) : null;
            if (exacto) {
                this.alumnoId = exacto.id_alumno;
                this.nombreAsistente = (exacto.alum_nombre + ' ' + exacto.alum_apellido).trim();
                this.telefonoAsistente = exacto.alum_telefo || '';
            } else {
                this.alumnoId = '';
                this.telefonoAsistente = '';
            }
        } catch (e) {
            this.alumnoId = '';
        } finally {
            this.buscando = false;
        }
    }
}">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-4">
        <form method="GET" action="{{ route('eventos.index') }}" class="flex flex-col sm:flex-row gap-2">
            <select name="estado" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                <option value="A" @selected($estado === 'A')>Activos</option>
                <option value="I" @selected($estado === 'I')>Inactivos</option>
                <option value="todos" @selected($estado === 'todos')>Todos</option>
            </select>
            <label class="inline-flex items-center gap-2 px-3 py-2 text-sm text-gray-700">
                <input type="checkbox" name="ver_pasados" value="1" @checked($verPasados) class="w-4 h-4 text-pink-600 border-gray-300 rounded focus:ring-pink-500">
                Ver pasados
            </label>
            <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition text-sm">
                <i class="fas fa-filter mr-1"></i> Filtrar
            </button>
        </form>
        @can('eventos.crear')
        <div class="flex flex-wrap gap-2">
            <button type="button" @click="showMasivoModal = true" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">
                <i class="fas fa-users mr-2"></i> Inscribir a varios eventos
            </button>
            <button type="button" @click="showCreateModal = true" class="inline-flex items-center px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition">
                <i class="fas fa-plus mr-2"></i> Nuevo Evento
            </button>
        </div>
        @endcan
    </div>

    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Fecha</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Evento</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Sede</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Precio</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Pagados</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Asistieron</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Estado</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($eventos as $evento)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm text-gray-900 hidden md:table-cell">{{ $evento->event_fecha->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-sm font-medium">
                            <div class="min-w-0">
                                <a href="{{ route('eventos.show', $evento) }}" class="text-pink-600 hover:text-pink-700 hover:underline">{{ $evento->event_nombre }}</a>
                                @if($evento->event_estado === 'I')
                                    <span class="ml-2 hidden md:inline-flex px-2 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-800">Inactivo</span>
                                @endif
                                <div class="md:hidden mt-1 text-xs font-normal text-gray-500">
                                    {{ $evento->event_fecha->format('d/m/Y') }}@if($evento->sede) · {{ $evento->sede->sede_nombre }}@endif
                                </div>
                                <div class="md:hidden mt-1 flex flex-wrap items-center justify-end gap-x-2 gap-y-1 text-xs font-normal">
                                    <span class="inline-flex px-2 py-0.5 text-[11px] font-semibold rounded-full {{ $evento->event_estado === 'A' ? 'bg-green-100 text-green-800' : 'bg-red-100 text-red-800' }}">{{ $evento->event_estado === 'A' ? 'Activo' : 'Inactivo' }}</span>
                                    <span class="text-green-600 font-semibold">{{ $evento->pagados_count }} pagados</span>
                                    <span class="text-blue-600 font-semibold">{{ $evento->asistieron_count }} asistieron</span>
                                </div>
                            </div>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500 hidden md:table-cell">{{ $evento->sede->sede_nombre ?? '-' }}</td>
                        <td class="px-4 py-3 text-center text-sm font-semibold text-gray-900">S/ {{ number_format($evento->event_precio, 2) }}</td>
                        <td class="px-4 py-3 text-center text-sm font-semibold text-green-600 hidden md:table-cell">{{ $evento->pagados_count }}</td>
                        <td class="px-4 py-3 text-center text-sm font-semibold text-blue-600 hidden md:table-cell">{{ $evento->asistieron_count }}</td>
                        <td class="px-4 py-3 text-center hidden md:table-cell">
                            @if($evento->event_estado === 'A')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Activo</span>
                            @else
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Inactivo</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex justify-center gap-2">
                                <a href="{{ route('eventos.show', $evento) }}" class="btn-accion text-blue-600 hover:text-blue-900" title="Ver detalle">
                                    <i class="fas fa-eye"></i>
                                </a>
                                @can('eventos.editar')
                                <form method="POST" action="{{ route('eventos.toggle', $evento) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-accion {{ $evento->event_estado === 'A' ? 'text-yellow-600 hover:text-yellow-900' : 'text-green-600 hover:text-green-900' }}" title="{{ $evento->event_estado === 'A' ? 'Desactivar' : 'Activar' }}">
                                        <i class="fas {{ $evento->event_estado === 'A' ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    </button>
                                </form>
                                @endcan
                                @can('eventos.eliminar')
                                <form method="POST" action="{{ route('eventos.destroy', $evento) }}" class="inline" onsubmit="return confirm('¿Eliminar este evento y sus inscripciones?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-accion text-red-600 hover:text-red-900" title="Eliminar">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </form>
                                @endcan
                            </div>
                        </td>
                    </tr>
                    @empty
                    <tr><td colspan="8" class="px-4 py-8 text-center text-gray-500">No hay eventos registrados.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($eventos->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">{{ $eventos->links() }}</div>
        @endif
    </div>

    @can('eventos.crear')
    <x-modal-form show="showCreateModal" title="Nuevo Evento" subtitle="Evento único o serie semanal" icon='<i class="fas fa-calendar-days text-white"></i>' size="md" headerColor="pink">
        <form method="POST" action="{{ route('eventos.store') }}" class="space-y-4" x-data="{ modo: 'unico' }">
            @csrf
            <input type="hidden" name="modo" :value="modo">
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nombre *</label>
                <input type="text" name="event_nombre" required maxlength="150" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Descripción</label>
                <textarea name="event_descripcion" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent"></textarea>
            </div>

            <div class="flex gap-2">
                <button type="button" @click="modo='unico'" :class="modo==='unico' ? 'bg-pink-600 text-white' : 'bg-gray-100 text-gray-700'" class="flex-1 px-3 py-2 rounded-lg text-sm font-medium transition">Evento único</button>
                <button type="button" @click="modo='serie'" :class="modo==='serie' ? 'bg-pink-600 text-white' : 'bg-gray-100 text-gray-700'" class="flex-1 px-3 py-2 rounded-lg text-sm font-medium transition">Serie semanal</button>
            </div>

            <div x-show="modo==='unico'" class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Fecha *</label>
                    <input type="date" name="event_fecha" :required="modo==='unico'" :disabled="modo!=='unico'" value="{{ today()->format('Y-m-d') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Precio (S/) *</label>
                    <input type="number" step="0.01" name="event_precio" :required="modo==='unico'" :disabled="modo!=='unico'" min="0" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
            </div>

            <div x-show="modo==='serie'" class="space-y-3">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Fecha de inicio *</label>
                        <input type="date" name="fecha_inicio" :required="modo==='serie'" :disabled="modo!=='serie'" value="{{ today()->format('Y-m-d') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Semanas a repetir *</label>
                        <input type="number" name="semanas" :required="modo==='serie'" :disabled="modo!=='serie'" min="1" max="52" value="4" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    </div>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Días de la semana *</label>
                    <div class="flex flex-wrap gap-2">
                        @foreach([1=>'Lun',2=>'Mar',3=>'Mié',4=>'Jue',5=>'Vie',6=>'Sáb',7=>'Dom'] as $d => $lbl)
                        <label class="inline-flex items-center gap-1 px-3 py-1.5 border border-gray-300 rounded-lg text-sm cursor-pointer hover:bg-gray-50">
                            <input type="checkbox" name="dias[]" value="{{ $d }}" :disabled="modo!=='serie'" {{ in_array($d, [1,2,3,4,5]) ? 'checked' : '' }} class="w-4 h-4 text-pink-600 border-gray-300 rounded focus:ring-pink-500">
                            {{ $lbl }}
                        </label>
                        @endforeach
                    </div>
                    <p class="text-xs text-gray-500 mt-1">Por defecto Lunes a Viernes. Marque los días en que se dictará la clase.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Precio por evento (S/) *</label>
                    <input type="number" step="0.01" name="event_precio" :required="modo==='serie'" :disabled="modo!=='serie'" min="0" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
            </div>

            <div>
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Cupo por evento (opcional)</label>
                        <input type="number" name="event_cupo" min="1" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Sede</label>
                        <select name="fksede" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                            <option value="">Sin sede</option>
                            @foreach($sedes as $sede)
                                <option value="{{ $sede->id_sede }}">{{ $sede->sede_nombre }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 pt-4">
                <button type="button" @click="showCreateModal = false" class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">Cancelar</button>
                <button type="submit" class="flex-1 min-h-[44px] px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition">Guardar</button>
            </div>
        </form>
    </x-modal-form>
    @endcan

    @can('eventos.crear')
    <x-modal-form show="showMasivoModal" title="Inscribir a varios eventos" subtitle="Un alumno en múltiples eventos" icon='<i class="fas fa-users text-white"></i>' size="lg" headerColor="blue">
        <form method="POST" action="{{ route('eventos.inscribir-masivo') }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">DNI del alumno (opcional)</label>
                <input type="text" name="dni_busqueda" x-model="dniBusqueda" @blur="buscarPorDni()" maxlength="20" placeholder="Ingrese DNI y salga del campo" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                <p class="text-xs text-gray-500 mt-1" x-show="buscando">Buscando alumno...</p>
                <p class="text-xs text-green-600 mt-1" x-show="!buscando && alumnoId">Alumno encontrado: <strong x-text="nombreAsistente"></strong> · Tel: <span x-text="telefonoAsistente || '-'"></span></p>
                <p class="text-xs text-gray-500 mt-1" x-show="!buscando && dniBusqueda.length >= 3 && !alumnoId">No se encontró alumno con ese DNI; ingrese nombre y teléfono manualmente.</p>
                <input type="hidden" name="fkalum" :value="alumnoId" :disabled="!alumnoId">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nombre *</label>
                    <input type="text" name="insc_nombre" x-model="nombreAsistente" maxlength="150" :readonly="!!alumnoId" :class="alumnoId ? 'bg-gray-50' : ''" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent" placeholder="Nombre del asistente">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Teléfono</label>
                    <input type="text" name="insc_telefono" x-model="telefonoAsistente" maxlength="20" :readonly="!!alumnoId" :class="alumnoId ? 'bg-gray-50' : ''" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent" placeholder="Teléfono">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Eventos (próximos activos) *</label>
                <div class="max-h-60 overflow-y-auto border border-gray-200 rounded-lg p-3 space-y-2">
                    @forelse($eventosDisponibles as $ev)
                    <label class="flex items-center gap-2 text-sm text-gray-700">
                        <input type="checkbox" name="eventos[]" value="{{ $ev->id_evento }}" class="w-4 h-4 text-pink-600 border-gray-300 rounded focus:ring-pink-500">
                        <span>{{ $ev->event_fecha->format('d/m/Y') }} — {{ $ev->event_nombre }} (S/ {{ number_format($ev->event_precio, 2) }})</span>
                    </label>
                    @empty
                    <p class="text-sm text-gray-500">No hay eventos próximos activos.</p>
                    @endforelse
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Estado de pago *</label>
                    <select name="insc_estado_pago" x-model="masivoEstadoPago" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                        <option value="completo">Pagado</option>
                        <option value="pendiente">Pendiente</option>
                    </select>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Método de pago <span class="text-red-500" x-show="masivoEstadoPago === 'completo'">*</span></label>
                    <select name="fkmetodo" x-model="masivoMetodo" :required="masivoEstadoPago === 'completo'" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                        <option value="">—</option>
                        @foreach($metodos as $metodo)
                            <option value="{{ $metodo->id_metod }}">{{ $metodo->metod_nombre }}</option>
                        @endforeach
                    </select>
                    <p class="text-xs text-gray-500 mt-1" x-show="masivoEstadoPago === 'pendiente'">Las inscripciones pendientes se registrarán en Cobranza.</p>
                </div>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 pt-4">
                <button type="button" @click="showMasivoModal = false" class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">Cancelar</button>
                <button type="submit" class="flex-1 min-h-[44px] px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">Inscribir</button>
            </div>
        </form>
    </x-modal-form>
    @endcan
</div>

@endsection
