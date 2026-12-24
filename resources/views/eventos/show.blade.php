@extends('layouts.app')

@section('page-title', 'Detalle de evento')
@section('page-subtitle', 'Inscripciones, pagos y asistencia')

@section('content')
<div class="w-full space-y-5" x-data="{
    showInscribirModal: {{ $errors->any() && ! old('inscripcion_id') ? 'true' : 'false' }},
    showPagoModal: {{ old('inscripcion_id') || $errors->has('caja') ? 'true' : 'false' }},
    pagoInscripcion: @js(['id' => old('inscripcion_id'), 'nombre' => old('inscripcion_nombre', ''), 'saldo' => (float) old('inscripcion_saldo', 0), 'monto' => (float) old('monto', 0)]),
    showPreviewModal: false,
    previewUrl: '',
    previewLoading: false,
    listaSoloPagados: false,
    listaTipo: 'todos',
    listaBase: @js(route('eventos.lista-pdf', $evento)),
    cajaAbierta: @js($cajaAbierta),
    inscEstadoPago: @js(old('insc_estado_pago', 'completo')),
    inscMonto: @js((float) old('insc_monto', $evento->event_precio)),
    dniBusqueda: '',
    nombreAsistente: '',
    telefonoAsistente: '',
    alumnoId: '',
    buscando: false,
    filtro: '',
    abrirPago(inscripcion) {
        this.pagoInscripcion = inscripcion;
        this.showPagoModal = true;
    },
    listaQuery() {
        const params = [];
        if (this.listaSoloPagados) { params.push('solo_pagados=1'); }
        if (this.listaTipo === 'alumnos') { params.push('tipo=alumnos'); }
        return params.join('&');
    },
    listaPreviewUrl() {
        const q = this.listaQuery();
        return this.listaBase + '?preview=1' + (q ? '&' + q : '');
    },
    listaDownloadUrl() {
        const q = this.listaQuery();
        return this.listaBase + (q ? '?' + q : '');
    },
    refrescarPreview() {
        if (! this.showPreviewModal) { return; }
        this.previewLoading = true;
        this.previewUrl = '';
        this.$nextTick(() => { this.previewUrl = this.listaPreviewUrl(); });
    },
    abrirPreview() {
        this.showPreviewModal = true;
        this.refrescarPreview();
    },
    cerrarPreview() {
        this.showPreviewModal = false;
        this.previewUrl = '';
        this.previewLoading = false;
    },
    imprimirLista() {
        window.open(this.listaPreviewUrl(), '_blank', 'noopener');
    },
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
    <div class="mb-6">
        <x-back-link :href="route('eventos.index')">Volver al listado</x-back-link>
    </div>

    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="bg-gradient-to-r from-pink-600 to-pink-700 px-6 py-4 text-white">
            <div class="flex flex-col sm:flex-row justify-between sm:items-center gap-3">
                <div>
                    <h1 class="text-2xl font-bold">{{ $evento->event_nombre }}</h1>
                    <p class="text-sm text-white/90 mt-1">
                        <i class="fas fa-calendar mr-1"></i> {{ $evento->event_fecha->format('d/m/Y') }}
                        · <i class="fas fa-money-bill mr-1"></i> S/ {{ number_format($evento->event_precio, 2) }}
                        @if($evento->sede) · <i class="fas fa-location-dot mr-1"></i> {{ $evento->sede->sede_nombre }} @endif
                        @if($evento->event_cupo) · Cupo: {{ $evento->event_cupo }} @endif
                    </p>
                    @if($evento->event_descripcion)
                        <p class="text-sm text-white/80 mt-2">{{ $evento->event_descripcion }}</p>
                    @endif
                </div>
                <div class="flex flex-col sm:flex-row items-end sm:items-center gap-3">
                    <button type="button" @click="abrirPreview()" class="inline-flex items-center px-4 py-2 bg-white/20 text-white rounded-lg hover:bg-white/30 transition text-sm font-medium">
                        <i class="fas fa-print mr-2"></i> Revisar e imprimir lista
                    </button>
                    @can('eventos.editar')
                    <form method="POST" action="{{ route('eventos.toggle', $evento) }}">
                        @csrf
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-white/20 text-white rounded-lg hover:bg-white/30 transition text-sm font-medium">
                            <i class="fas {{ $evento->event_estado === 'A' ? 'fa-toggle-on' : 'fa-toggle-off' }} mr-2"></i>
                            {{ $evento->event_estado === 'A' ? 'Desactivar evento' : 'Activar evento' }}
                        </button>
                    </form>
                    @endcan
                    @can('eventos.eliminar')
                    <form method="POST" action="{{ route('eventos.destroy', $evento) }}" onsubmit="return confirm('¿Eliminar este evento y sus inscripciones?')">
                        @csrf
                        @method('DELETE')
                        <button type="submit" class="inline-flex items-center px-4 py-2 bg-red-500/80 text-white rounded-lg hover:bg-red-600 transition text-sm font-medium">
                            <i class="fas fa-trash mr-2"></i> Eliminar
                        </button>
                    </form>
                    @endcan
                    <div class="flex gap-4 text-center">
                        <div>
                            <p class="text-2xl font-bold">{{ $evento->pagados_count }}</p>
                            <p class="text-xs text-white/80">Pagados</p>
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ $evento->asistieron_count }}</p>
                            <p class="text-xs text-white/80">Asistieron</p>
                        </div>
                        <div>
                            <p class="text-2xl font-bold">{{ $evento->inscripciones->count() }}</p>
                            <p class="text-xs text-white/80">Inscritos</p>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="p-4 flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Inscripciones</h2>
            @if($evento->event_estado === 'A')
                @can('eventos.crear')
                <button type="button" @click="showInscribirModal = true" class="inline-flex items-center px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition text-sm">
                    <i class="fas fa-user-plus mr-2"></i> Inscribir
                </button>
                @endcan
            @else
                <span class="inline-flex items-center px-3 py-2 text-xs text-red-600 bg-red-50 rounded-lg"><i class="fas fa-ban mr-1"></i> Evento inactivo: no se puede inscribir.</span>
            @endif
        </div>

        <div class="p-4 border-b border-gray-200 flex flex-col sm:flex-row gap-3 items-start sm:items-center">
            <input type="text" x-model="filtro" placeholder="Filtrar por nombre o DNI..." class="w-full sm:w-64 px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-pink-500 focus:border-transparent">
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Asistente</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase hidden md:table-cell">Teléfono</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Monto</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Pago</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Asistencia</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Acciones</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($evento->inscripciones as $insc)
                    <tr class="hover:bg-gray-50" data-insc-id="{{ $insc->id_inscripcion }}" data-dni="{{ $insc->alumno->alum_numDoc ?? '' }}" data-nombre="{{ strtolower($insc->nombre_asistente) }}" x-show="!filtro || ($el.dataset.nombre || '').toLowerCase().includes((filtro || '').toLowerCase()) || ($el.dataset.dni || '').includes(filtro || '')">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $insc->nombre_asistente }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500 hidden md:table-cell">{{ $insc->insc_telefono ?? $insc->alumno->alum_telefo ?? '-' }}</td>
                        <td class="px-4 py-3 text-center text-sm font-semibold text-gray-900">S/ {{ number_format($insc->insc_monto, 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($insc->cancelada)
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Cancelada</span>
                            @elseif($insc->insc_estado_pago === 'completo')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Pagado</span>
                            @else
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Pendiente</span>
                                @if($insc->saldo_pendiente > 0)
                                    <span class="block text-xs font-semibold text-red-700 mt-1">Saldo: S/ {{ number_format($insc->saldo_pendiente, 2) }}</span>
                                @endif
                            @endif
                            @if($insc->venta)
                                <span class="block text-[11px] text-gray-500 mt-1">
                                    Venta #{{ $insc->venta->id_venta }}
                                    @if($insc->venta->caja) · Caja #{{ $insc->venta->caja->id_caja }} @endif
                                </span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            @if($insc->insc_asistio)
                                <span data-asistencia-badge data-asistio="1" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800"><i class="fas fa-check mr-1"></i>Asistió</span>
                            @else
                                <span data-asistencia-badge data-asistio="0" class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-600">No asistió</span>
                            @endif
                        </td>
                        <td class="px-4 py-3 text-center">
                            <div class="flex justify-center items-center gap-2">
                                @can('eventos.crear')
                                @if($insc->insc_estado_pago === 'pendiente' && $insc->saldo_pendiente > 0)
                                    <button type="button" @click="abrirPago({{ Js::from(['id' => $insc->id_inscripcion, 'nombre' => $insc->nombre_asistente, 'saldo' => (float) $insc->saldo_pendiente, 'monto' => (float) $insc->saldo_pendiente]) }})" class="inline-flex items-center px-2.5 py-1.5 bg-green-600 text-white rounded-lg hover:bg-green-700 text-xs font-medium">
                                        <i class="fas fa-money-bill-wave mr-1"></i> Registrar pago
                                    </button>
                                @endif
                                @unless($insc->cancelada)
                                <form method="POST" action="{{ route('evento-inscripciones.asistencia', $insc) }}" class="inline">
                                    @csrf
                                    <button type="submit" class="btn-accion {{ $insc->insc_asistio ? 'text-gray-500 hover:text-gray-700' : 'text-green-600 hover:text-green-900' }}" title="{{ $insc->insc_asistio ? 'Desmarcar asistencia' : 'Marcar asistencia' }}">
                                        <i class="fas {{ $insc->insc_asistio ? 'fa-xmark' : 'fa-check' }}"></i>
                                    </button>
                                </form>
                                @endunless
                                @endcan
                                @can('eventos.editar')
                                <form method="POST" action="{{ route('evento-inscripciones.destroy', $insc) }}" class="inline" onsubmit="return confirm('¿Eliminar inscripción?')">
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
                    <tr><td colspan="6" class="px-4 py-8 text-center text-gray-500">No hay inscripciones registradas.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @can('eventos.crear')
    <x-modal-form show="showInscribirModal" title="Inscribir asistente" subtitle="Alumno o persona externa" icon='<i class="fas fa-user-plus text-white"></i>' size="md" headerColor="pink">
        <form method="POST" action="{{ route('eventos.inscribir', $evento) }}" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">DNI del alumno (opcional)</label>
                <input type="text" name="dni_busqueda" x-model="dniBusqueda" @blur="buscarPorDni()" maxlength="20" placeholder="Ingrese DNI y salga del campo" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                <p class="text-xs text-gray-500 mt-1" x-show="buscando">Buscando alumno...</p>
                <p class="text-xs text-green-600 mt-1" x-show="!buscando && alumnoId">Alumno encontrado: el nombre se cargó automáticamente.</p>
                <p class="text-xs text-gray-500 mt-1" x-show="!buscando && dniBusqueda.length >= 3 && !alumnoId">No se encontró alumno con ese DNI; ingrese el nombre manualmente.</p>
                <input type="hidden" name="fkalum" :value="alumnoId" :disabled="!alumnoId">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nombre <span class="text-red-500" x-show="!alumnoId">*</span></label>
                <input type="text" name="insc_nombre" x-model="nombreAsistente" maxlength="150" :readonly="!!alumnoId" :required="!alumnoId" :class="alumnoId ? 'bg-gray-50' : ''" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent" placeholder="Nombre del asistente">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Teléfono</label>
                <input type="text" name="insc_telefono" x-model="telefonoAsistente" maxlength="20" :readonly="!!alumnoId" :class="alumnoId ? 'bg-gray-50' : ''" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent" placeholder="Teléfono">
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Monto (S/) *</label>
                    <input type="number" step="0.01" name="insc_monto" x-model.number="inscMonto" required min="0" value="{{ old('insc_monto', $evento->event_precio) }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Estado de pago *</label>
                    <select name="insc_estado_pago" x-model="inscEstadoPago" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                        <option value="completo" @selected(old('insc_estado_pago', 'completo') === 'completo')>Pagado</option>
                        <option value="pendiente" @selected(old('insc_estado_pago') === 'pendiente')>Pendiente</option>
                    </select>
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">
                    Método de pago <span class="text-red-500" x-show="inscEstadoPago === 'completo' && Number(inscMonto) > 0">*</span>
                </label>
                <select name="fkmetodo" :required="inscEstadoPago === 'completo' && Number(inscMonto) > 0" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    <option value="">—</option>
                    @foreach($metodos as $metodo)
                        <option value="{{ $metodo->id_metod }}" @selected(old('fkmetodo') == $metodo->id_metod)>{{ $metodo->metod_nombre }}</option>
                    @endforeach
                </select>
                <p class="text-xs text-gray-500 mt-1" x-show="inscEstadoPago === 'completo' && Number(inscMonto) > 0 && !cajaAbierta">
                    <i class="fas fa-triangle-exclamation text-amber-500 mr-1"></i> Debes aperturar tu caja antes de registrar el cobro. Si lo dejas pendiente, aparecerá en Cobranza.
                </p>
                <p class="text-xs text-gray-500 mt-1" x-show="inscEstadoPago === 'pendiente' && Number(inscMonto) > 0">
                    Se generará una venta pendiente que aparecerá en Cobranza.
                </p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 pt-4">
                <button type="button" @click="showInscribirModal = false" class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">Cancelar</button>
                <button type="submit" class="flex-1 min-h-[44px] px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition">Inscribir</button>
            </div>
        </form>
    </x-modal-form>

    <x-modal-form show="showPagoModal" title="Registrar pago de inscripción" subtitle="El abono se aplicará al saldo pendiente" icon='<i class="fas fa-money-bill-wave text-white"></i>' size="md" headerColor="pink">
        <form method="POST" :action="`{{ url('/evento-inscripciones') }}/${pagoInscripcion.id}/pago`" class="space-y-4">
            @csrf
            <input type="hidden" name="inscripcion_id" :value="pagoInscripcion.id">
            <input type="hidden" name="inscripcion_nombre" :value="pagoInscripcion.nombre">
            <input type="hidden" name="inscripcion_saldo" :value="pagoInscripcion.saldo">
            <div class="p-3 bg-gray-50 rounded-lg text-sm">
                <b x-text="pagoInscripcion.nombre"></b><br>
                Saldo pendiente: S/ <span x-text="Number(pagoInscripcion.saldo || 0).toFixed(2)"></span>
            </div>
            @if(!$cajaAbierta)
                <p class="text-sm text-amber-700 bg-amber-50 border border-amber-200 rounded-lg p-3">
                    <i class="fas fa-triangle-exclamation mr-1"></i> Debes aperturar tu caja antes de registrar el pago.
                </p>
            @endif
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Monto (S/) *</label>
                    <input type="number" name="monto" step="0.01" min="0.01" :max="pagoInscripcion.saldo" x-model.number="pagoInscripcion.monto" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Fecha de pago *</label>
                    <input type="date" name="fecha_abono" value="{{ old('fecha_abono', today()->format('Y-m-d')) }}" max="{{ today()->format('Y-m-d') }}" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Método de pago *</label>
                <select name="fkmetodo" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    <option value="">Seleccione un método</option>
                    @foreach($metodos as $metodo)
                        <option value="{{ $metodo->id_metod }}" @selected(old('fkmetodo') == $metodo->id_metod)>{{ $metodo->metod_nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">N° de comprobante (opcional)</label>
                <input type="text" name="num_comprobante" value="{{ old('num_comprobante') }}" maxlength="50" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Observación (opcional)</label>
                <textarea name="observacion" maxlength="500" rows="2" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">{{ old('observacion') }}</textarea>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 pt-4">
                <button type="button" @click="showPagoModal = false" class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">Cancelar</button>
                <button type="submit" class="flex-1 min-h-[44px] px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">Guardar pago</button>
            </div>
        </form>
    </x-modal-form>
    @endcan

    <x-modal-form show="showPreviewModal" title="Lista de asistencia" subtitle="Revisa antes de imprimir" icon='<i class="fas fa-file-pdf text-white"></i>' size="full" headerColor="pink" class="modal-preview-documento">
        <div class="flex h-full min-h-0 flex-col gap-3">
            <div class="flex shrink-0 flex-wrap items-end gap-3">
                <label class="inline-flex items-center gap-2 text-sm font-medium text-gray-700 min-h-[40px]">
                    <input type="checkbox" x-model="listaSoloPagados" @change="refrescarPreview()" class="w-4 h-4 text-pink-600 border-gray-300 rounded focus:ring-pink-500">
                    Solo pagados
                </label>
                <div>
                    <label class="block text-xs font-medium text-gray-500 mb-1">Inscritos</label>
                    <select x-model="listaTipo" @change="refrescarPreview()" class="px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                        <option value="todos">Todos (alumnos y externos)</option>
                        <option value="alumnos">Solo alumnos</option>
                    </select>
                </div>
                <button type="button" @click="refrescarPreview()" class="inline-flex items-center min-h-[40px] px-3 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 text-sm">
                    <i class="fas fa-rotate mr-2"></i> Actualizar vista previa
                </button>
            </div>
            <div class="relative min-h-0 flex-1">
                <template x-if="previewUrl">
                    <iframe :src="previewUrl + '#zoom=' + Math.min(90, Math.floor(($el.parentElement.clientWidth - 32) / 8.2)) + '&navpanes=0'" title="Vista previa de la lista de asistencia" @load="previewLoading = false" class="absolute inset-0 h-full w-full border border-gray-200 rounded-lg"></iframe>
                </template>
                <div x-show="previewLoading" class="absolute inset-0 flex items-center justify-center rounded-lg border border-gray-200 bg-white">
                    <p class="text-sm font-medium text-gray-600">Cargando vista previa del documento...</p>
                </div>
            </div>
            <div class="flex flex-shrink-0 flex-wrap justify-end gap-2">
                <button type="button" @click="cerrarPreview()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">Cerrar</button>
                <a :href="listaDownloadUrl()" class="inline-flex items-center px-4 py-2 bg-green-600 text-white rounded-lg hover:bg-green-700 transition">
                    <i class="fas fa-download mr-2"></i> Descargar PDF
                </a>
                <button type="button" @click="imprimirLista()" class="inline-flex items-center px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition">
                    <i class="fas fa-print mr-2"></i> Imprimir
                </button>
            </div>
        </div>
    </x-modal-form>
</div>
@endsection
