@extends('layouts.app')

@section('content')
@section('page-title','Catálogo de membresías')
@section('page-subtitle','Planes por duración o por fechas fijas')
<div id="membresiasRoot" x-data="{ showCreateModal: {{ $errors->any() ? 'true' : 'false' }}, showEditModal: false }" class="w-full space-y-5">
    <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-6 gap-4">
        @can('create', App\Models\Membresia::class)
            <button type="button" @click="showCreateModal = true" class="inline-flex items-center px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition">
                <i class="fas fa-plus mr-2"></i> Nueva Membresía
            </button>
        @endcan
    </div>

    <div class="bg-white rounded-lg shadow-sm p-4 mb-4">
        <form method="GET" action="{{ route('membresias.index') }}" class="flex flex-col sm:flex-row gap-3 pt-4">
            <select name="mem_categoria" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                <option value="">Todas las categorías</option>
                <option value="Regular" {{ request('mem_categoria') === 'Regular' ? 'selected' : '' }}>Regular</option>
                <option value="Premium" {{ request('mem_categoria') === 'Premium' ? 'selected' : '' }}>Premium</option>
                <option value="VIP" {{ request('mem_categoria') === 'VIP' ? 'selected' : '' }}>VIP</option>
            </select>
            <select name="estado" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                <option value="">Todos los estados</option>
                <option value="A" {{ request('estado') === 'A' ? 'selected' : '' }}>Activo</option>
                <option value="I" {{ request('estado') === 'I' ? 'selected' : '' }}>Inactivo</option>
            </select>
            <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition">
                <i class="fas fa-filter mr-2"></i> Filtrar
            </button>
        </form>
    </div>

    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table data-card="compacta" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nombre</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Tipo</th>
                        <th class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Modalidad</th>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Precio</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">Comisión</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">Duración</th>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">Categoría</th>
                        <th data-card-prioritario class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Estado</th>
                        @if(auth()->user()->hasRole('Administrador'))
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($membresias as $membresia)
                    <tr class="hover:bg-gray-50">
                        <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">{{ $membresia->mem_nombre }}
                            @if($membresia->permite_congelamiento)
                                <i class="fas fa-snowflake text-blue-400 ml-1" title="Permite congelamiento"></i>
                            @endif
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500">{{ $membresia->mem_tipo }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm">
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">
                                {{ $membresia->modalidad === 'por_meses' ? 'Por meses' : 'Por fechas' }}
                            </span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm font-semibold text-gray-900">S/ {{ number_format($membresia->mem_precio, 2) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 hidden md:table-cell">S/ {{ number_format($membresia->comision, 2) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-500 hidden md:table-cell">{{ $membresia->mem_duracion }} días</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm hidden lg:table-cell">
                            <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-blue-100 text-blue-800">{{ $membresia->mem_categoria }}</span>
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-center">
                            @if($membresia->estado === 'A')
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-green-100 text-green-800">Activo</span>
                            @else
                                <span class="inline-flex px-2 py-1 text-xs font-semibold rounded-full bg-red-100 text-red-800">Inactivo</span>
                            @endif
                        </td>
                        @if(auth()->user()->hasRole('Administrador'))
                        <td class="px-4 py-3 whitespace-nowrap text-center">
                            <div class="flex justify-center gap-2">
                                <button type="button" onclick="editMembresia({{ $membresia->id_mem }})" class="btn-accion text-green-600 hover:text-green-900" title="Editar">
                                    <i class="fas fa-pen-to-square"></i>
                                </button>
                                <form action="{{ route('membresias.destroy', $membresia->id_mem) }}" method="POST" class="inline" onsubmit="return confirm('¿Confirma el cambio de estado?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-accion {{ $membresia->estado === 'A' ? 'text-red-600 hover:text-red-900' : 'text-green-600 hover:text-green-900' }}" title="{{ $membresia->estado === 'A' ? 'Desactivar' : 'Activar' }}">
                                        <i class="fas {{ $membresia->estado === 'A' ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ auth()->user()->hasRole('Administrador') ? 9 : 8 }}" class="px-4 py-8 text-center text-gray-500">No se encontraron membresías.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($membresias->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">
            {{ $membresias->links() }}
        </div>
        @endif
    </div>

    @can('create', App\Models\Membresia::class)
    <x-modal-form show="showCreateModal" title="Nueva Membresía" subtitle="Complete los datos del plan" icon='<i class="fas fa-award text-white"></i>' size="lg" headerColor="pink">
        <form id="createForm" method="POST" action="{{ route('membresias.store') }}" class="space-y-4">
            @csrf
            <div>
                <label for="mem_nombre" class="block text-sm font-medium text-gray-700 mb-1">Nombre <span class="text-red-500">*</span></label>
                <input type="text" id="mem_nombre" name="mem_nombre" required maxlength="100" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="mem_precio" class="block text-sm font-medium text-gray-700 mb-1">Precio (S/) <span class="text-red-500">*</span></label>
                    <input type="number" min="0" step="0.01" id="mem_precio" name="mem_precio" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
                <div>
                    <label for="comision" class="block text-sm font-medium text-gray-700 mb-1">Comisión fija (S/)</label>
                    <input type="number" min="0" step="0.01" id="comision" name="comision" value="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Modalidad <span class="text-red-500">*</span></label>
                <div class="flex gap-4">
                    <label class="inline-flex items-center">
                        <input type="radio" name="modalidad" value="por_meses" checked required class="form-radio text-pink-600" onchange="toggleModalidad(this.value)">
                        <span class="ml-2 text-sm text-gray-700">Por meses</span>
                    </label>
                    <label class="inline-flex items-center">
                        <input type="radio" name="modalidad" value="por_fechas" class="form-radio text-pink-600" onchange="toggleModalidad(this.value)">
                        <span class="ml-2 text-sm text-gray-700">Por fechas</span>
                    </label>
                </div>
            </div>

            <div id="duracionField">
                <label for="mem_duracion" class="block text-sm font-medium text-gray-700 mb-1">Duración (días) <span class="text-red-500">*</span></label>
                <input type="number" id="mem_duracion" name="mem_duracion" min="1" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
            </div>
            <div id="fechasField" class="hidden">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Inicio fijo <span class="text-red-500">*</span></label>
                        <input id="fecha_inicio_fija" type="date" name="fecha_inicio_fija" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Fin fijo <span class="text-red-500">*</span></label>
                        <input id="fecha_fin_fija" type="date" name="fecha_fin_fija" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="mem_categoria" class="block text-sm font-medium text-gray-700 mb-1">Categoría <span class="text-red-500">*</span></label>
                    <select id="mem_categoria" name="mem_categoria" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                        <option value="Regular">Regular</option>
                        <option value="Premium">Premium</option>
                        <option value="VIP">VIP</option>
                    </select>
                </div>
                <div>
                    <label for="mem_tipo" class="block text-sm font-medium text-gray-700 mb-1">Tipo <span class="text-red-500">*</span></label>
                    <select id="mem_tipo" name="mem_tipo" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                        <option value="Diaria">Diaria</option>
                        <option value="Semanal">Semanal</option>
                        <option value="Mensual">Mensual</option>
                        <option value="Trimestral">Trimestral</option>
                        <option value="Semestral">Semestral</option>
                        <option value="Anual">Anual</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="mem_beneficios" class="block text-sm font-medium text-gray-700 mb-1">Beneficios</label>
                <textarea id="mem_beneficios" name="mem_beneficios" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent"></textarea>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" name="permite_congelamiento" value="1" class="w-4 h-4 text-pink-600 border-gray-300 rounded focus:ring-pink-500">
                Permite congelamiento (cualquier duración)
            </label>

            <div class="flex flex-col sm:flex-row gap-3 pt-4">
                <button type="button" @click="showCreateModal = false" class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">
                    Cancelar
                </button>
                <button type="submit" class="flex-1 min-h-[44px] px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition">
                    Guardar
                </button>
            </div>
        </form>
    </x-modal-form>
    @endcan

    {{-- El modal de edición se renderiza si puede crear O editar: editMembresia() lo necesita aunque no tenga crear. --}}
    @if(auth()->user()->can('create', App\Models\Membresia::class) || auth()->user()->can('membresias.editar'))
    <x-modal-form show="showEditModal" title="Editar Membresía" subtitle="Modifique los datos del plan" icon='<i class="fas fa-edit text-white"></i>' size="lg" headerColor="pink">
        <form id="editForm" method="POST" class="space-y-4">
            @csrf
            @method('PUT')
            <div>
                <label for="edit_mem_nombre" class="block text-sm font-medium text-gray-700 mb-1">Nombre <span class="text-red-500">*</span></label>
                <input type="text" id="edit_mem_nombre" name="mem_nombre" required maxlength="100" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="edit_mem_precio" class="block text-sm font-medium text-gray-700 mb-1">Precio (S/) <span class="text-red-500">*</span></label>
                    <input type="number" min="0" step="0.01" id="edit_mem_precio" name="mem_precio" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
                <div>
                    <label for="edit_comision" class="block text-sm font-medium text-gray-700 mb-1">Comisión fija (S/)</label>
                    <input type="number" min="0" step="0.01" id="edit_comision" name="comision" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-2">Modalidad <span class="text-red-500">*</span></label>
                <div class="flex gap-4">
                    <label class="inline-flex items-center">
                        <input type="radio" name="modalidad" value="por_meses" required class="form-radio text-pink-600" onchange="toggleEditModalidad(this.value)">
                        <span class="ml-2 text-sm text-gray-700">Por meses</span>
                    </label>
                    <label class="inline-flex items-center">
                        <input type="radio" name="modalidad" value="por_fechas" class="form-radio text-pink-600" onchange="toggleEditModalidad(this.value)">
                        <span class="ml-2 text-sm text-gray-700">Por fechas</span>
                    </label>
                </div>
            </div>

            <div id="editDuracionField">
                <label for="edit_mem_duracion" class="block text-sm font-medium text-gray-700 mb-1">Duración (días) <span class="text-red-500">*</span></label>
                <input type="number" id="edit_mem_duracion" name="mem_duracion" min="1" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
            </div>
            <div id="editFechasField" class="hidden">
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Inicio fijo <span class="text-red-500">*</span></label>
                        <input id="edit_fecha_inicio_fija" type="date" name="fecha_inicio_fija" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    </div>
                    <div>
                        <label class="block text-sm font-medium text-gray-700 mb-1">Fin fijo <span class="text-red-500">*</span></label>
                        <input id="edit_fecha_fin_fija" type="date" name="fecha_fin_fija" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    </div>
                </div>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="edit_mem_categoria" class="block text-sm font-medium text-gray-700 mb-1">Categoría <span class="text-red-500">*</span></label>
                    <select id="edit_mem_categoria" name="mem_categoria" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                        <option value="Regular">Regular</option>
                        <option value="Premium">Premium</option>
                        <option value="VIP">VIP</option>
                    </select>
                </div>
                <div>
                    <label for="edit_mem_tipo" class="block text-sm font-medium text-gray-700 mb-1">Tipo <span class="text-red-500">*</span></label>
                    <select id="edit_mem_tipo" name="mem_tipo" required class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                        <option value="Diaria">Diaria</option>
                        <option value="Semanal">Semanal</option>
                        <option value="Mensual">Mensual</option>
                        <option value="Trimestral">Trimestral</option>
                        <option value="Semestral">Semestral</option>
                        <option value="Anual">Anual</option>
                    </select>
                </div>
            </div>

            <div>
                <label for="edit_mem_beneficios" class="block text-sm font-medium text-gray-700 mb-1">Beneficios</label>
                <textarea id="edit_mem_beneficios" name="mem_beneficios" rows="3" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent"></textarea>
            </div>

            <label class="flex items-center gap-2 text-sm text-gray-700">
                <input type="checkbox" id="edit_permite_congelamiento" name="permite_congelamiento" value="1" class="w-4 h-4 text-pink-600 border-gray-300 rounded focus:ring-pink-500">
                Permite congelamiento (cualquier duración)
            </label>

            <div class="flex flex-col sm:flex-row gap-3 pt-4">
                <button type="button" @click="showEditModal = false" class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">
                    Cancelar
                </button>
                <button type="submit" class="flex-1 min-h-[44px] px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition">
                    Actualizar
                </button>
            </div>
        </form>
    </x-modal-form>
    @endif
</div>

@if(auth()->user()->can('create', App\Models\Membresia::class) || auth()->user()->can('membresias.editar'))
@push('scripts')
<script>
function toggleModalidad(valor) {
    const duracionField = document.getElementById('duracionField');
    const duracionInput = document.getElementById('mem_duracion');
    const fechasField = document.getElementById('fechasField');
    
    if (valor === 'por_fechas') {
        duracionField.style.display = 'none';
        duracionInput.removeAttribute('required');
        fechasField.classList.remove('hidden');
        document.getElementById('fecha_inicio_fija').required = true;
        document.getElementById('fecha_fin_fija').required = true;
    } else {
        duracionField.style.display = 'block';
        duracionInput.setAttribute('required', 'required');
        fechasField.classList.add('hidden');
        document.getElementById('fecha_inicio_fija').required = false;
        document.getElementById('fecha_fin_fija').required = false;
    }
}

function toggleEditModalidad(valor) {
    const duracionField = document.getElementById('editDuracionField');
    const duracionInput = document.getElementById('edit_mem_duracion');
    const fechasField = document.getElementById('editFechasField');
    
    if (valor === 'por_fechas') {
        duracionField.style.display = 'none';
        duracionInput.removeAttribute('required');
        fechasField.classList.remove('hidden');
    } else {
        duracionField.style.display = 'block';
        duracionInput.setAttribute('required', 'required');
        fechasField.classList.add('hidden');
    }
}

function editMembresia(id) {
    fetch(`/membresias/${id}/edit`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        document.getElementById('editForm').action = `/membresias/${id}`;
        document.getElementById('edit_mem_nombre').value = data.mem_nombre || '';
        document.getElementById('edit_mem_precio').value = data.mem_precio || '';
        document.getElementById('edit_comision').value = data.comision || 0;
        document.getElementById('edit_fecha_inicio_fija').value = data.fecha_inicio_fija ? data.fecha_inicio_fija.substring(0, 10) : '';
        document.getElementById('edit_fecha_fin_fija').value = data.fecha_fin_fija ? data.fecha_fin_fija.substring(0, 10) : '';
        document.getElementById('edit_mem_duracion').value = data.mem_duracion || '';
        document.getElementById('edit_mem_categoria').value = data.mem_categoria || 'Regular';
        document.getElementById('edit_mem_tipo').value = data.mem_tipo || 'Mensual';
        document.getElementById('edit_mem_beneficios').value = data.mem_beneficios || '';
        document.getElementById('edit_permite_congelamiento').checked = Boolean(Number(data.permite_congelamiento));
        
        const modalidad = data.modalidad === 'por_duracion' ? 'por_meses' : (data.modalidad || 'por_meses');
        document.getElementById('editForm').querySelector(`input[name="modalidad"][value="${modalidad}"]`).checked = true;
        toggleEditModalidad(modalidad);
        
        Alpine.$data(document.getElementById('membresiasRoot')).showEditModal = true;
    });
}
</script>
@endpush
@endif
@endsection
