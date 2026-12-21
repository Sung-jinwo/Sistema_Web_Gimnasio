@extends('layouts.app')

@section('title', 'Ficha del alumno - SIGG')
@section('page-title', 'Ficha del alumno')
@section('page-subtitle', 'Información, membresías, pagos y asistencias')

@push('styles')
<style>
    .modal-preview-documento .sigg-modal-panel {
        height: calc(100dvh - 2rem);
        max-height: calc(100dvh - 2rem) !important;
    }

    @media (max-width: 767px) {
        .modal-preview-documento .sigg-modal-panel {
            height: 96dvh !important;
            max-height: 96dvh !important;
        }
    }
</style>
@endpush

@section('content')
<div x-data="{ activeTab: 'info', accionesAbiertas: false, showEditModal: {{ request()->boolean('editar') || $errors->any() ? 'true' : 'false' }}, showTransferModal: false, transferMembresiaId: null, transferAlumnoDestino: '', transferSearch: '', alumnosTransferencia: @js(($alumnosTransferencia ?? collect())->values()), showPreviewModal: false, previewUrl: '', previewLoading: false, modalCongelar: false, urlCongelar: '', modalAjustar: false, urlAjustar: '', selectedAlumno: @js($alumno->toArray()), editUrl: @js(route('alumnos.update', $alumno->id_alumno)), openEditModal(){ this.selectedAlumno = @js($alumno->toArray()); this.showEditModal = true; }, closeEditModal(){ this.showEditModal = false; }, openTransferModal(id){ this.transferMembresiaId = id; this.transferAlumnoDestino = ''; this.transferSearch = ''; this.showTransferModal = true; }, openPreview(url){ this.previewLoading = true; this.previewUrl = ''; this.showPreviewModal = true; this.$nextTick(() => { this.previewUrl = url; }); }, closePreview(){ this.showPreviewModal = false; this.previewUrl = ''; this.previewLoading = false; } }" class="container mx-auto px-0 py-2 sm:px-4 sm:py-6">
    <div class="mb-3 sm:mb-6">
        <x-back-link :href="route('alumnos.index')">Volver al listado</x-back-link>
    </div>

    <div class="bg-white rounded-lg shadow-sm overflow-hidden mb-6">
        <div class="bg-gradient-to-r from-pink-600 to-pink-700 px-4 py-4 sm:px-6">
            <div class="flex flex-col sm:flex-row items-start sm:items-center gap-4">
                <div class="w-12 h-12 sm:w-16 sm:h-16 bg-white/20 rounded-full flex items-center justify-center flex-shrink-0 overflow-hidden">
                    <img src="{{ asset('icon/icongym.png') }}" alt="Logo" class="w-10 h-10 sm:w-12 sm:h-12 rounded-full object-cover bg-white">
                </div>
                <div class="flex-1">
                    <h1 class="text-xl sm:text-2xl font-bold text-white">{{ $alumno->nombreCompleto }}</h1>
                    <div class="flex flex-wrap gap-2 mt-2">
                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-white/20 text-white rounded">
                            <i class="fas fa-id-card mr-1"></i> {{ $alumno->alum_numDoc }}
                        </span>
                        <span class="inline-flex items-center px-2 py-1 text-xs font-medium bg-white/20 text-white rounded">
                            <i class="fas fa-hashtag mr-1"></i> {{ $alumno->alum_codigo }}
                        </span>
                        @if($alumno->alum_estado)
                            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold bg-green-500 text-white rounded">Activo</span>
                        @else
                            <span class="inline-flex items-center px-2 py-1 text-xs font-semibold bg-red-500 text-white rounded">Inactivo</span>
                        @endif
                    </div>
                </div>
                @can('update', $alumno)
                <button type="button" @click="openEditModal()" class="px-4 py-2 bg-white text-pink-600 rounded-lg hover:bg-gray-100 transition text-sm font-medium">
                    <i class="fas fa-pen-to-square mr-1"></i> Editar
                </button>
                @endcan
            </div>
        </div>

        <div class="border-t border-gray-100 px-4 py-3 sm:px-6">
            @php($telefono = preg_replace('/[^0-9]/', '', $alumno->alum_telefo ?? ''))
            <button type="button" @click="accionesAbiertas = !accionesAbiertas" class="flex min-h-[44px] w-full items-center justify-between rounded-lg bg-gray-50 px-3 text-sm font-semibold text-gray-700 sm:hidden" :aria-expanded="accionesAbiertas.toString()">
                <span><i class="fas fa-file-lines mr-2 text-pink-600"></i>Documentos y envíos</span>
                <i class="fas fa-chevron-down transition-transform" :class="accionesAbiertas && 'rotate-180'"></i>
            </button>
            <div x-cloak x-show="accionesAbiertas" class="mt-2 flex flex-col gap-2 sm:hidden">
                <button type="button" @click="openPreview('{{ route('alumnos.boleta', [$alumno->id_alumno, 'preview' => 1]) }}')" class="min-h-[44px] px-4 py-2 bg-blue-50 text-blue-700 rounded-lg text-sm font-medium text-left"><i class="fas fa-eye mr-2"></i>Visualizar boleta</button>
                <a href="{{ route('alumnos.boleta', $alumno->id_alumno) }}" download class="flex min-h-[44px] items-center px-4 py-2 bg-green-50 text-green-700 rounded-lg text-sm font-medium"><i class="fas fa-download mr-2"></i>Descargar boleta</a>
                <button type="button" @click="openPreview('{{ route('alumnos.contrato', [$alumno->id_alumno, 'preview' => 1]) }}')" class="min-h-[44px] px-4 py-2 bg-blue-50 text-blue-700 rounded-lg text-sm font-medium text-left"><i class="fas fa-eye mr-2"></i>Visualizar contrato</button>
                <a href="{{ route('alumnos.contrato', $alumno->id_alumno) }}" download class="flex min-h-[44px] items-center px-4 py-2 bg-green-50 text-green-700 rounded-lg text-sm font-medium"><i class="fas fa-download mr-2"></i>Descargar contrato</a>
                @if($telefono)
                    <a href="https://wa.me/{{ str_starts_with($telefono, '51') ? $telefono : '51'.$telefono }}?text={{ urlencode('Hola '.$alumno->alum_nombre.', te enviamos tu boleta y contrato de inscripción. Puedes visualizarlos en el sistema.') }}" target="_blank" rel="noopener noreferrer" class="flex min-h-[44px] items-center px-4 py-2 bg-green-500 text-white rounded-lg text-sm font-medium"><i class="fab fa-whatsapp mr-2"></i>Enviar por WhatsApp</a>
                @endif
            </div>
            <div class="hidden flex-wrap gap-2 sm:flex">
                <button type="button" @click="openPreview('{{ route('alumnos.boleta', [$alumno->id_alumno, 'preview' => 1]) }}')" class="px-4 py-2 bg-white text-blue-600 rounded-lg hover:bg-gray-100 transition text-sm font-medium">
                    <i class="fas fa-eye mr-1"></i> Visualizar boleta
                </button>
                <a href="{{ route('alumnos.boleta', $alumno->id_alumno) }}" download class="px-4 py-2 bg-white text-green-600 rounded-lg hover:bg-gray-100 transition text-sm font-medium">
                    <i class="fas fa-download mr-1"></i> Descargar boleta
                </a>
                <button type="button" @click="openPreview('{{ route('alumnos.contrato', [$alumno->id_alumno, 'preview' => 1]) }}')" class="px-4 py-2 bg-white text-blue-600 rounded-lg hover:bg-gray-100 transition text-sm font-medium">
                    <i class="fas fa-eye mr-1"></i> Visualizar contrato
                </button>
                <a href="{{ route('alumnos.contrato', $alumno->id_alumno) }}" download class="px-4 py-2 bg-white text-green-600 rounded-lg hover:bg-gray-100 transition text-sm font-medium">
                    <i class="fas fa-download mr-1"></i> Descargar contrato
                </a>
                @if($telefono)
                    <a href="https://wa.me/{{ str_starts_with($telefono, '51') ? $telefono : '51'.$telefono }}?text={{ urlencode('Hola '.$alumno->alum_nombre.', te enviamos tu boleta y contrato de inscripción. Puedes visualizarlos en el sistema.') }}" target="_blank" class="px-4 py-2 bg-green-500 text-white rounded-lg hover:bg-green-600 transition text-sm font-medium">
                        <i class="fab fa-whatsapp mr-1"></i> Enviar por WhatsApp
                    </a>
                @endif
            </div>
        </div>

        <div class="border-b border-gray-200">
            <div class="block lg:hidden px-4 py-3">
                <select x-model="activeTab" class="w-full px-3 py-2 border border-gray-300 rounded-lg text-sm focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    <option value="info">Información</option>
                    <option value="membresias">Membresía</option>
                    <option value="pagos">Pago</option>
                    <option value="asistencias">Asistencia</option>
                    <option value="vigencia">Vigencia</option>
                </select>
            </div>
            <nav class="hidden lg:flex overflow-x-auto">
                <button @click="activeTab = 'info'" :class="activeTab === 'info' ? 'border-pink-500 text-pink-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="px-6 py-3 text-sm font-medium border-b-2 whitespace-nowrap transition">
                    <i class="fas fa-info-circle mr-2"></i> Información
                </button>
                <button @click="activeTab = 'membresias'" :class="activeTab === 'membresias' ? 'border-pink-500 text-pink-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="px-6 py-3 text-sm font-medium border-b-2 whitespace-nowrap transition">
                    <i class="fas fa-award mr-2"></i> Membresía
                    <span class="ml-1 px-2 py-0.5 text-xs bg-pink-100 text-pink-600 rounded-full">{{ $membresias->count() }}</span>
                </button>
                <button @click="activeTab = 'pagos'" :class="activeTab === 'pagos' ? 'border-pink-500 text-pink-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="px-6 py-3 text-sm font-medium border-b-2 whitespace-nowrap transition">
                    <i class="fas fa-money-bill mr-2"></i> Pago
                    <span class="ml-1 px-2 py-0.5 text-xs bg-pink-100 text-pink-600 rounded-full">{{ $pagos->count() }}</span>
                </button>
                <button @click="activeTab = 'asistencias'" :class="activeTab === 'asistencias' ? 'border-pink-500 text-pink-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="px-6 py-3 text-sm font-medium border-b-2 whitespace-nowrap transition">
                    <i class="fas fa-calendar-check mr-2"></i> Asistencia
                    <span class="ml-1 px-2 py-0.5 text-xs bg-pink-100 text-pink-600 rounded-full">{{ $asistencias->count() }}</span>
                </button>
                <button @click="activeTab = 'vigencia'" :class="activeTab === 'vigencia' ? 'border-pink-500 text-pink-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'" class="px-6 py-3 text-sm font-medium border-b-2 whitespace-nowrap transition">
                    <i class="fas fa-snowflake mr-2"></i> Vigencia
                    <span class="ml-1 px-2 py-0.5 text-xs bg-pink-100 text-pink-600 rounded-full">{{ $vigencias->count() }}</span>
                </button>
            </nav>
        </div>
    </div>

    <div x-show="activeTab === 'info'" class="bg-white rounded-lg shadow-sm p-4 sm:p-6">
        <h2 class="text-lg font-bold text-gray-900 mb-4">Información Personal</h2>
        <div class="grid grid-cols-1 gap-4 sm:gap-6 md:grid-cols-2">
            <div>
                <p class="text-sm text-gray-500">Nombre completo</p>
                <p class="font-medium text-gray-900">{{ $alumno->nombreCompleto }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">DNI</p>
                <p class="font-medium text-gray-900">{{ $alumno->alum_numDoc }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Código de alumno</p>
                <p class="font-medium text-gray-900">{{ $alumno->alum_codigo }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Fecha de nacimiento</p>
                <p class="font-medium text-gray-900">{{ $alumno->fecha_nac ? \Carbon\Carbon::parse($alumno->fecha_nac)->format('d/m/Y') : '-' }} ({{ $alumno->alum_eda ?? '-' }} años)</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Sexo</p>
                <p class="font-medium text-gray-900">{{ $alumno->sexo->sexo_nombre ?? '-' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Teléfono</p>
                <p class="font-medium text-gray-900">{{ $alumno->alum_telefo ?? '-' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Correo electrónico</p>
                <p class="font-medium text-gray-900">{{ $alumno->alum_correro ?? '-' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Dirección</p>
                <p class="font-medium text-gray-900">{{ $alumno->alum_direccion ?? '-' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Sede</p>
                <p class="font-medium text-gray-900">{{ $alumno->sede->sede_nombre ?? '-' }}</p>
            </div>
            <div>
                <p class="text-sm text-gray-500">Fecha de registro</p>
                <p class="font-medium text-gray-900">{{ $alumno->created_at->format('d/m/Y H:i') }}</p>
            </div>
            @if($alumno->alum_condi)
            <div class="md:col-span-2">
                <p class="text-sm text-gray-500">Observaciones</p>
                <p class="font-medium text-gray-900">{{ $alumno->alum_condi }}</p>
            </div>
            @endif
        </div>

        @php($congelamientosAlumno = $vigencias->flatMap->congelamientos)
        @if($congelamientosAlumno->isNotEmpty())
        <div class="mt-6 bg-white rounded-lg shadow-sm overflow-hidden">
            <div class="p-6 border-b border-gray-200 flex items-center gap-2">
                <i class="fas fa-snowflake text-blue-600"></i>
                <h2 class="text-lg font-bold text-gray-900">Historial de congelamientos</h2>
                <span class="ml-1 px-2 py-0.5 text-xs bg-blue-100 text-blue-600 rounded-full">{{ $congelamientosAlumno->count() }}</span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-50">
                        <tr>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Membresía</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Periodo</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Días</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Estado</th>
                            <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Motivo</th>
                        </tr>
                    </thead>
                    <tbody class="bg-white divide-y divide-gray-200">
                        @foreach($congelamientosAlumno as $cong)
                        <tr class="hover:bg-gray-50">
                            <td class="px-4 py-2 text-sm font-medium text-gray-900">{{ $cong->membresiaAlumno->membresia->mem_nombre ?? '-' }}</td>
                            <td class="px-4 py-2 text-sm text-gray-500">{{ $cong->fecha_inicio->format('d/m/Y') }} al {{ $cong->fecha_fin->format('d/m/Y') }}</td>
                            <td class="px-4 py-2 text-sm text-gray-500">{{ $cong->dias }}</td>
                            <td class="px-4 py-2 text-sm">
                                <span class="inline-flex px-2 py-0.5 text-xs font-semibold rounded-full {{ $cong->estado === 'activo' ? 'bg-blue-100 text-blue-800' : ($cong->estado === 'finalizado' ? 'bg-green-100 text-green-800' : ($cong->estado === 'cancelado' ? 'bg-gray-100 text-gray-800' : 'bg-yellow-100 text-yellow-800')) }}">{{ ucfirst($cong->estado) }}</span>
                            </td>
                            <td class="px-4 py-2 text-sm text-gray-700">{{ $cong->motivo }}</td>
                        </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        @endif
    </div>

    <div x-show="activeTab === 'membresias'" class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-200 flex justify-between items-center">
            <h2 class="text-lg font-bold text-gray-900">Historial de Membresía</h2>
        </div>
        <div class="hidden md:block overflow-x-auto">
            <table data-responsive="off" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Plan</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Modalidad</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Inicio</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Vencimiento</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Monto</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Estado</th>
                        @if(auth()->user()->hasRole('Administrador'))
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($membresias as $membresia)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $membresia['plan'] }}</td>
                        <td class="px-4 py-3 text-sm">
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                {{ $membresia['modalidad'] === 'por_meses' ? 'Por meses' : 'Por fechas' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $membresia['inicio'] }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $membresia['vencimiento'] }}</td>
                        <td class="px-4 py-3 text-sm font-semibold text-gray-900">S/ {{ number_format($membresia['monto'], 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($membresia['estado'] === 'Activa')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Activa</span>
                            @elseif($membresia['estado'] === 'Por vencer')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Por vencer</span>
                            @elseif($membresia['estado'] === 'Vencida')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Vencida</span>
                            @else
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">{{ $membresia['estado'] }}</span>
                            @endif
                        </td>
                        @if(auth()->user()->hasRole('Administrador'))
                        <td class="px-4 py-3 text-center">
                            @if($membresia['estado_raw'] === 'activa' && \Carbon\Carbon::parse($membresia['fecha_fin'])->gte(now()))
                                <button type="button" @click="openTransferModal({{ $membresia['id'] }})" class="btn-accion text-pink-600 hover:text-pink-900" title="Transferir membresía">
                                    <i class="fas fa-exchange-alt"></i>
                                </button>
                            @else
                                <span class="text-xs text-gray-400">—</span>
                            @endif
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ auth()->user()->hasRole('Administrador') ? 7 : 6 }}" class="px-4 py-8 text-center text-gray-500">No hay membresías registradas.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="md:hidden space-y-3 p-4">
            @forelse($membresias as $membresia)
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold text-gray-900">{{ $membresia['plan'] }}</p>
                        @if($membresia['estado'] === 'Activa')
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Activa</span>
                        @elseif($membresia['estado'] === 'Por vencer')
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Por vencer</span>
                        @elseif($membresia['estado'] === 'Vencida')
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Vencida</span>
                        @else
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-gray-100 text-gray-800">{{ $membresia['estado'] }}</span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ $membresia['modalidad'] === 'por_meses' ? 'Por meses' : 'Por fechas' }}</p>
                    <p class="mt-1 text-xs text-gray-600">Inicio: {{ $membresia['inicio'] }} · Vence: {{ $membresia['vencimiento'] }}</p>
                    <p class="mt-1 text-sm font-semibold text-gray-900">S/ {{ number_format($membresia['monto'], 2) }}</p>
                    @if(auth()->user()->hasRole('Administrador') && $membresia['estado_raw'] === 'activa' && \Carbon\Carbon::parse($membresia['fecha_fin'])->gte(now()))
                        <button type="button" @click="openTransferModal({{ $membresia['id'] }})" class="mt-2 text-xs font-semibold text-pink-600">Transferir</button>
                    @endif
                </div>
            @empty
                <p class="text-sm text-gray-500">No hay membresías registradas.</p>
            @endforelse
        </div>
    </div>

    <div x-show="activeTab === 'pagos'" class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Historial de Pago</h2>
        </div>
        <div class="hidden md:block overflow-x-auto">
            <table data-responsive="off" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Concepto</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Método</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Monto</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase">Estado</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($pagos as $pago)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $pago['fecha']->format('d/m/Y') }}</td>
                        <td class="px-4 py-3 text-sm font-medium text-gray-900">{{ $pago['concepto'] }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $pago['metodo'] }}</td>
                        <td class="px-4 py-3 text-sm font-semibold text-gray-900">S/ {{ number_format($pago['total'], 2) }}</td>
                        <td class="px-4 py-3 text-center">
                            @if($pago['estado'] === 'pagado')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Pagado</span>
                            @elseif($pago['estado'] === 'parcial')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Parcial</span>
                            @else
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Pendiente</span>
                            @endif
                        </td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">No hay pagos registrados.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="md:hidden space-y-3 p-4">
            @forelse($pagos as $pago)
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
                    <div class="flex items-center justify-between">
                        <p class="text-sm font-semibold text-gray-900">{{ $pago['concepto'] }}</p>
                        @if($pago['estado'] === 'pagado')
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Pagado</span>
                        @elseif($pago['estado'] === 'parcial')
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-yellow-100 text-yellow-800">Parcial</span>
                        @else
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Pendiente</span>
                        @endif
                    </div>
                    <p class="mt-1 text-xs text-gray-500">{{ $pago['fecha']->format('d/m/Y') }} · {{ $pago['metodo'] }}</p>
                    <p class="mt-1 text-sm font-semibold text-gray-900">S/ {{ number_format($pago['total'], 2) }}</p>
                </div>
            @empty
                <p class="text-sm text-gray-500">No hay pagos registrados.</p>
            @endforelse
        </div>
    </div>

    <div x-show="activeTab === 'asistencias'" class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="p-6 border-b border-gray-200">
            <h2 class="text-lg font-bold text-gray-900">Historial de Asistencia</h2>
        </div>
        <div class="hidden md:block overflow-x-auto">
            <table data-responsive="off" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Fecha</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Hora</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase">Sede</th>
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($asistencias as $asistencia)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 text-sm text-gray-900">{{ $asistencia['fecha'] }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $asistencia['hora'] }}</td>
                        <td class="px-4 py-3 text-sm text-gray-500">{{ $asistencia['sede'] }}</td>
                    </tr>
                    @empty
                    <tr>
                        <td colspan="3" class="px-4 py-8 text-center text-gray-500">No hay asistencias registradas.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="md:hidden space-y-3 p-4">
            @forelse($asistencias as $asistencia)
                <div class="rounded-lg border border-gray-200 bg-gray-50 p-3">
                    <p class="text-sm font-semibold text-gray-900">{{ $asistencia['fecha'] }} · {{ $asistencia['hora'] }}</p>
                    <p class="mt-1 text-xs text-gray-500">{{ $asistencia['sede'] }}</p>
                </div>
            @empty
                <p class="text-sm text-gray-500">No hay asistencias registradas.</p>
            @endforelse
        </div>
    </div>

    <div x-show="activeTab === 'vigencia'" class="space-y-5">
        @php($servicioVigencia = app(App\Services\CongelamientoService::class))
        @forelse($vigencias as $vigencia)
            @php($estadoVigencia = $servicioVigencia->estadoParaFicha($vigencia))
            <div class="bg-white rounded-lg shadow-sm overflow-hidden">
                <div class="p-6 border-b border-gray-200 flex flex-col sm:flex-row justify-between sm:items-center gap-3">
                    <div>
                        <h2 class="text-lg font-bold text-gray-900">{{ $vigencia->membresia->mem_nombre ?? 'Membresía' }}</h2>
                        <p class="text-sm text-gray-500">{{ \Carbon\Carbon::parse($vigencia->fecha_inicio)->format('d/m/Y') }} al {{ \Carbon\Carbon::parse($vigencia->fecha_fin)->format('d/m/Y') }}</p>
                    </div>
                    <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full {{ $estadoVigencia === 'Activa' ? 'bg-green-100 text-green-800' : ($estadoVigencia === 'Congelada' ? 'bg-blue-100 text-blue-800' : ($estadoVigencia === 'Congelamiento programado' ? 'bg-yellow-100 text-yellow-800' : 'bg-red-100 text-red-800')) }}">{{ $estadoVigencia }}</span>
                </div>
                <div class="p-6 flex flex-wrap gap-2">
                    @can('membresias.congelar')
                        @if($servicioVigencia->puedeCongelar($vigencia))
                            <button type="button" @click="urlCongelar = '{{ route('membresias.congelar', $vigencia->id_membresia_alumno) }}'; modalCongelar = true" class="inline-flex items-center px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition text-sm">
                                <i class="fas fa-snowflake mr-2"></i> Congelar
                            </button>
                        @else
                            <span class="inline-flex items-center gap-1.5 px-3 py-2 text-xs text-gray-500 bg-gray-100 rounded-lg" title="{{ $servicioVigencia->motivoNoCongelable($vigencia) }}">
                                <i class="fas fa-info-circle"></i>
                                {{ $servicioVigencia->motivoNoCongelable($vigencia) }}
                            </span>
                        @endif
                        @foreach($vigencia->congelamientos->whereIn('estado', ['programado', 'activo']) as $cong)
                            @if($cong->estado === 'programado')
                                <form method="POST" action="{{ route('congelamientos.cancelar', $cong->id_congelamiento) }}" class="inline" onsubmit="return confirm('¿Cancelar la programación y revertir la extensión?')">
                                    @csrf
                                    <button class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition text-sm">Cancelar programación</button>
                                </form>
                            @endif
                            <form method="POST" action="{{ route('congelamientos.finalizar', $cong->id_congelamiento) }}" class="inline" onsubmit="return confirm('¿Finalizar anticipadamente conservando solo los días utilizados?')">
                                @csrf
                                <button class="inline-flex items-center px-4 py-2 bg-indigo-600 text-white rounded-lg hover:bg-indigo-700 transition text-sm">Finalizar anticipadamente</button>
                            </form>
                        @endforeach
                    @endcan
                    @can('membresias.ajustar_vigencia')
                        @if($servicioVigencia->puedeAjustar($vigencia))
                            <button type="button" @click="urlAjustar = '{{ route('membresias.ajustar-vigencia', $vigencia->id_membresia_alumno) }}'; modalAjustar = true" class="inline-flex items-center px-4 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition text-sm">
                                <i class="fas fa-calendar-pen mr-2"></i> Ajustar vencimiento
                            </button>
                        @endif
                    @endcan
                </div>
                @if($vigencia->congelamientos->isNotEmpty() || $vigencia->ajustesVigencia->isNotEmpty())
                <div class="px-6 pb-6">
                    <h3 class="text-sm font-bold text-gray-900 mb-2">Historial (inmutable)</h3>
                    <div class="overflow-x-auto">
                        <table data-responsive="off" class="min-w-full divide-y divide-gray-200">
                            <thead class="bg-gray-50">
                                <tr>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Tipo</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Detalle</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Motivo</th>
                                    <th class="px-4 py-2 text-left text-xs font-medium text-gray-500 uppercase">Por</th>
                                </tr>
                            </thead>
                            <tbody class="bg-white divide-y divide-gray-200">
                                @foreach($vigencia->congelamientos as $cong)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-2 text-sm">Congelamiento · {{ ucfirst($cong->estado) }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-500">{{ $cong->fecha_inicio->format('d/m/Y') }} al {{ $cong->fecha_fin->format('d/m/Y') }} ({{ $cong->dias }} día(s))</td>
                                    <td class="px-4 py-2 text-sm text-gray-700">{{ $cong->motivo }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-500">{{ $cong->registradoPor->name ?? '-' }}</td>
                                </tr>
                                @endforeach
                                @foreach($vigencia->ajustesVigencia as $ajuste)
                                <tr class="hover:bg-gray-50">
                                    <td class="px-4 py-2 text-sm">Ajuste de vencimiento</td>
                                    <td class="px-4 py-2 text-sm text-gray-500">{{ $ajuste->fecha_anterior->format('d/m/Y') }} → {{ $ajuste->fecha_nueva->format('d/m/Y') }} ({{ $ajuste->diferencia_dias >= 0 ? '+' : '' }}{{ $ajuste->diferencia_dias }} días)</td>
                                    <td class="px-4 py-2 text-sm text-gray-700">{{ $ajuste->motivo }}</td>
                                    <td class="px-4 py-2 text-sm text-gray-500">{{ $ajuste->administrador->name ?? '-' }} · {{ $ajuste->created_at->format('d/m/Y H:i') }}</td>
                                </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
                @endif
            </div>
        @empty
            <div class="bg-white rounded-lg shadow-sm p-12 text-center text-gray-500">Sin membresías registradas.</div>
        @endforelse
    </div>

    <x-modal-form show="modalCongelar" title="Congelar membresía" subtitle="El vencimiento se extiende por los días programados" size="md">
        <form :action="urlCongelar" method="POST" class="flex flex-col gap-4">
            @csrf
            <div class="rounded-lg border border-blue-200 bg-blue-50 p-3 text-sm text-blue-800">
                <p class="font-semibold"><i class="fas fa-info-circle mr-1"></i>¿Cómo funciona?</p>
                <ul class="mt-1 list-disc space-y-0.5 pl-5">
                    <li>El vencimiento se extiende de inmediato por los días del rango indicado.</li>
                    <li>Si el alumno se descongela antes (finalizar anticipadamente), solo se conservan los días realmente congelados y la membresía sigue corriendo con normalidad con los días que le faltan.</li>
                    <li>Solo se permite un congelamiento por membresía.</li>
                </ul>
            </div>
            <div class="grid sm:grid-cols-2 gap-3">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Fecha inicial (desde) *</label>
                    <input type="date" name="fecha_inicio" id="cong_fecha_inicio" required min="{{ today()->format('Y-m-d') }}" value="{{ today()->format('Y-m-d') }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg" onchange="const i=this.value; const f=document.getElementById('cong_fecha_fin'); if(i){const d=new Date(i); d.setDate(d.getDate()+30); f.value=d.toISOString().slice(0,10); if(f.value < i) f.value=i;}">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Fecha final (estimada) *</label>
                    <input type="date" name="fecha_fin" id="cong_fecha_fin" required min="{{ today()->format('Y-m-d') }}" value="{{ today()->addDays(30)->format('Y-m-d') }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
                </div>
            </div>
            <p class="text-xs text-gray-500 -mt-1">
                Si no sabe la fecha exacta de retorno, deje 30 días por defecto y use <strong>"Finalizar anticipadamente"</strong> cuando el alumno regrese: solo se conservan los días realmente congelados y la membresía sigue corriendo con normalidad.
            </p>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Motivo *</label>
                <textarea name="motivo" required maxlength="1000" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="Motivo del congelamiento..."></textarea>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 pt-4">
                <button type="button" @click="modalCongelar = false" class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">Cancelar</button>
                <button type="submit" class="flex-1 min-h-[44px] px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 transition">Registrar</button>
            </div>
        </form>
    </x-modal-form>

    <x-modal-form show="modalAjustar" title="Ajustar vencimiento" subtitle="Indique directamente la nueva fecha final" size="md">
        <form :action="urlAjustar" method="POST" class="flex flex-col gap-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Nueva fecha final *</label>
                <input type="date" name="fecha_nueva" required min="{{ today()->format('Y-m-d') }}" class="w-full px-4 py-2 border border-gray-300 rounded-lg">
            </div>
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Motivo *</label>
                <textarea name="motivo" required maxlength="1000" rows="3" class="w-full px-4 py-2 border border-gray-300 rounded-lg" placeholder="Motivo del ajuste..."></textarea>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 pt-4">
                <button type="button" @click="modalAjustar = false" class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">Cancelar</button>
                <button type="submit" class="flex-1 min-h-[44px] px-4 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition">Ajustar</button>
            </div>
        </form>
    </x-modal-form>

    @can('update', $alumno)
        @include('alumnos.edit')
    @endcan

    <x-modal-form show="showPreviewModal" title="Vista previa del documento" subtitle="Revisa antes de enviar" icon='<i class="fas fa-file-pdf text-white"></i>' size="full" headerColor="pink" class="modal-preview-documento">
        <div class="flex h-full min-h-0 flex-col gap-3">
            <div class="relative min-h-0 flex-1">
                <template x-if="previewUrl">
                    <iframe :src="previewUrl" @load="previewLoading = false" class="absolute inset-0 h-full w-full border border-gray-200 rounded-lg"></iframe>
                </template>
                <div x-show="previewLoading" class="absolute inset-0 flex items-center justify-center rounded-lg border border-gray-200 bg-white">
                    <p class="text-sm font-medium text-gray-600">Cargando vista previa del documento...</p>
                </div>
            </div>
            <div class="flex flex-shrink-0 justify-end">
                <button type="button" @click="closePreview()" class="px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">Cerrar</button>
            </div>
        </div>
    </x-modal-form>

    @if(auth()->user()->hasRole('Administrador'))
    <x-modal-form show="showTransferModal" title="Transferir membresía" subtitle="Transfiere los días restantes a otro alumno" icon='<i class="fas fa-exchange-alt text-white"></i>' size="sm" headerColor="pink">
        <form method="POST" :action="`{{ url('/alumnos/'.$alumno->id_alumno.'/membresias') }}/${transferMembresiaId}/transferir`" class="space-y-4">
            @csrf
            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1">Buscar alumno por DNI o nombre <span class="text-red-500">*</span></label>
                <input type="text" x-model="transferSearch" placeholder="Ej: 12345678 o Juan" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                <div x-show="transferSearch.length >= 2" class="mt-2 max-h-40 overflow-y-auto rounded-lg border border-gray-200 bg-gray-50">
                    <template x-for="a in alumnosTransferencia.filter(x => (String(x.alum_numDoc||'')+ ' ' + (x.alum_nombre||'') + ' ' + (x.alum_apellido||'')).toLowerCase().includes(transferSearch.toLowerCase()))" :key="a.id_alumno">
                        <button type="button" @click="transferAlumnoDestino = a.id_alumno; transferSearch = (a.alum_nombre||'') + ' ' + (a.alum_apellido||'') + ' - ' + (a.alum_numDoc||'')" class="block w-full px-3 py-2 text-left text-sm hover:bg-pink-50 border-b border-gray-100 last:border-0">
                            <span class="font-medium text-gray-900" x-text="(a.alum_nombre||'') + ' ' + (a.alum_apellido||'')"></span>
                            <span class="text-xs text-gray-500" x-text="' · DNI ' + (a.alum_numDoc||'')"></span>
                        </button>
                    </template>
                    <p x-show="alumnosTransferencia.filter(x => (String(x.alum_numDoc||'')+ ' ' + (x.alum_nombre||'') + ' ' + (x.alum_apellido||'')).toLowerCase().includes(transferSearch.toLowerCase())).length === 0" class="px-3 py-2 text-sm text-gray-500">Sin resultados.</p>
                </div>
                <p x-show="transferSearch.length > 0 && transferSearch.length < 2" class="mt-2 text-xs text-gray-500">Ingrese al menos 2 caracteres.</p>
                <input type="hidden" name="alumno_destino_id" :value="transferAlumnoDestino" required>
                <p class="mt-1 text-xs text-gray-500" x-show="transferAlumnoDestino">Seleccionado: <span class="font-medium" x-text="transferSearch"></span></p>
            </div>
            <div class="flex flex-col sm:flex-row gap-3 pt-4">
                <button type="button" @click="showTransferModal = false" class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">
                    Cancelar
                </button>
                <button type="submit" class="flex-1 min-h-[44px] px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition">
                    Transferir
                </button>
            </div>
        </form>
    </x-modal-form>
    @endif
</div>

@endsection
