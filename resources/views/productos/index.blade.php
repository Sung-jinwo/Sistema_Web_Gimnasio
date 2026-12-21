@extends('layouts.app')
@section('title', 'Productos - SIGG')
@section('page-title', 'Productos')
@section('page-subtitle', 'Inventario por sede y control de stock')
@section('content')
<div id="productosRoot" x-data="productoCrud()" class="w-full space-y-5">
    <div class="flex flex-wrap justify-end gap-2">
        <a href="{{ route('categorias.index') }}" class="inline-flex items-center px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">
            <i class="fas fa-tags mr-2"></i> Categorías
        </a>
        @can('create', App\Models\Producto::class)
            <button @click="nuevo" class="inline-flex items-center px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition">
                <i class="fas fa-plus mr-2"></i> Nuevo producto
            </button>
        @endcan
    </div>

    <form method="GET" action="{{ route('productos.index') }}" class="bg-white rounded-lg shadow-sm p-4">
        <div class="grid sm:grid-cols-3 gap-3">
            <input name="search" value="{{ request('search') }}" placeholder="Buscar producto..." class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
            <select name="fkcategoria" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                <option value="">Todas las categorías</option>
                @foreach($categorias as $c)
                    <option value="{{ $c->id_categoria }}" @selected(request('fkcategoria') == $c->id_categoria)>{{ $c->cat_nombre }}</option>
                @endforeach
            </select>
            @if(auth()->user()->hasRole('Administrador'))
                <select name="sede" class="px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    <option value="">Todas las sedes</option>
                    @foreach($sedes as $s)
                        <option value="{{ $s->id_sede }}" @selected(request('sede') == $s->id_sede)>{{ $s->sede_nombre }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="px-4 py-2 bg-gray-800 text-white rounded-lg hover:bg-gray-900 transition">
                <i class="fas fa-filter mr-2"></i> Aplicar filtros
            </button>
        </div>
    </form>

    <div class="bg-white rounded-lg shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table data-card="compacta" class="min-w-full divide-y divide-gray-200">
                <thead class="bg-gray-50">
                    <tr>
                        <th data-card-oculto class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Código</th>
                        <th data-card-prioritario class="px-4 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">Nombre</th>
                        <th data-card-prioritario class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Precio</th>
                        <th data-card-oculto class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">Comisión</th>
                        <th data-card-prioritario class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">Stock</th>
                        <th data-card-oculto class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider hidden md:table-cell">Mínimo</th>
                        <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider hidden lg:table-cell">Categoría</th>
                        @if(auth()->user()->hasRole('Administrador'))
                            <th class="px-4 py-3 text-center text-xs font-medium text-gray-500 uppercase tracking-wider">Acciones</th>
                        @endif
                    </tr>
                </thead>
                <tbody class="bg-white divide-y divide-gray-200">
                    @forelse($productos as $producto)
                    <tr class="hover:bg-gray-50 {{ !$producto->prod_estado ? 'opacity-60' : '' }}">
                        <td class="px-4 py-3 whitespace-nowrap text-sm font-medium text-gray-900">{{ $producto->prod_codigo ?: 'Sin código' }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-sm text-gray-900">{{ $producto->prod_nombre }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-center text-sm font-bold text-pink-600">S/ {{ number_format($producto->prod_precio, 2) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-center text-sm text-gray-600 hidden md:table-cell">S/ {{ number_format($producto->comision, 2) }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-center text-sm hidden md:table-cell">
                            @php
                                $esAdminStock = auth()->user()->hasRole('Administrador');
                                $miSede = (int) auth()->user()->fksede;
                                $stockMostrar = $esAdminStock
                                    ? $producto->stocks->sum('stock')
                                    : ($producto->stocks->firstWhere('fksede', $miSede)->stock ?? 0);
                                $sedesCriticas = $producto->stocks->filter(fn ($pivot) => $pivot->stock <= $producto->prod_stock_minimo);
                                if (! $esAdminStock) {
                                    $sedesCriticas = $sedesCriticas->where('fksede', $miSede);
                                }
                                $nombresCriticos = $sedesCriticas->map(fn ($pivot) => $pivot->sede->sede_nombre ?? ('Sede '.$pivot->fksede));
                                if (! $esAdminStock && $producto->stocks->where('fksede', $miSede)->isEmpty()) {
                                    $nombresCriticos->push(auth()->user()->sede->sede_nombre ?? 'Mi sede');
                                }
                            @endphp
                            <span data-stock-total="{{ $producto->id_productos }}" class="{{ $stockMostrar <= $producto->prod_stock_minimo ? 'text-red-600 font-bold' : 'text-gray-900' }}">
                                {{ $stockMostrar }}
                            </span>
                            @if($nombresCriticos->isNotEmpty())
                                <span class="inline-flex items-center gap-1 ml-1 px-1.5 py-0.5 text-xs font-semibold rounded-full bg-red-100 text-red-800" title="Bajo stock: {{ $nombresCriticos->join(', ') }}">
                                    <i class="fas fa-triangle-exclamation"></i>{{ $nombresCriticos->count() }}
                                </span>
                            @endif
                            @can('ajustarStock', $producto)
                            <button type="button" onclick="verStock({{ $producto->id_productos }}, @js($producto->prod_nombre))" class="btn-accion text-blue-600 hover:text-blue-900" title="Ver stock por sede">
                                <i class="fas fa-boxes-stacked"></i>
                            </button>
                            @endcan
                        </td>
                        <td class="px-4 py-3 whitespace-nowrap text-center text-sm text-gray-500 hidden md:table-cell">{{ $producto->prod_stock_minimo }}</td>
                        <td class="px-4 py-3 whitespace-nowrap text-center text-sm text-gray-500 hidden lg:table-cell">{{ $producto->categoria->cat_nombre ?? 'Sin categoría' }}</td>
                        @if(auth()->user()->hasRole('Administrador'))
                        <td class="px-4 py-3 whitespace-nowrap text-center">
                            <div class="flex justify-center gap-2">
                                <button type="button" onclick="editProducto({{ $producto->id_productos }})" class="btn-accion text-green-600 hover:text-green-900" title="Editar">
                                    <i class="fas fa-pen-to-square"></i>
                                </button>
                                <form method="POST" action="{{ route('productos.destroy', $producto->id_productos) }}" class="inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-accion {{ $producto->prod_estado ? 'text-red-600 hover:text-red-900' : 'text-green-600 hover:text-green-900' }}" title="{{ $producto->prod_estado ? 'Desactivar' : 'Activar' }}">
                                        <i class="fas {{ $producto->prod_estado ? 'fa-toggle-on' : 'fa-toggle-off' }}"></i>
                                    </button>
                                </form>
                            </div>
                        </td>
                        @endif
                    </tr>
                    @empty
                    <tr>
                        <td colspan="{{ auth()->user()->hasRole('Administrador') ? 8 : 7 }}" class="px-4 py-8 text-center text-gray-500">No se encontraron productos.</td>
                    </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($productos->hasPages())
        <div class="px-4 py-3 border-t border-gray-200">
            {{ $productos->links() }}
        </div>
        @endif
    </div>

    {{-- El modal se renderiza si puede crear O editar: editar() lo necesita aunque no tenga crear. --}}
    @if(auth()->user()->can('create', App\Models\Producto::class) || auth()->user()->can('productos.editar'))
    <x-modal-form show="modal" title="Producto" subtitle="Complete los datos del inventario" size="2xl">
        <form id="productoForm" :action="url" method="POST" class="space-y-4">
            @csrf
            <input x-show="editando" type="hidden" name="_method" value="PUT">
            
            <div class="grid sm:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Código</label>
                    <input x-model="form.prod_codigo" name="prod_codigo" maxlength="20" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Nombre <span class="text-red-500">*</span></label>
                    <input x-model="form.prod_nombre" name="prod_nombre" required maxlength="100" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Precio <span class="text-red-500">*</span></label>
                    <input x-model="form.prod_precio" name="prod_precio" type="number" min=".01" step=".01" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Comisión fija (S/)</label>
                    <input x-model="form.comision" name="comision" type="number" min="0" step=".01" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Stock mínimo</label>
                    <input x-model="form.prod_stock_minimo" name="prod_stock_minimo" type="number" min="0" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                    <p class="text-xs text-gray-500 mt-1">Alerta global cuando el stock de una sede llegue a este nivel.</p>
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Marca</label>
                    <input x-model="form.prod_marca" name="prod_marca" maxlength="50" class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1">Categoría <span class="text-red-500">*</span></label>
                    <select x-model="form.fkcategoria" name="fkcategoria" required class="w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                        <option value="">Seleccione</option>
                        @foreach($categorias as $c)
                            <option value="{{ $c->id_categoria }}">{{ $c->cat_nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div x-show="!editando">
                <label class="block text-sm font-medium text-gray-700 mb-1">Stock inicial por sede</label>
                <div class="space-y-2 rounded-lg border border-gray-200 p-3">
                    @foreach($sedes as $s)
                    <div class="flex items-center justify-between gap-3">
                        <span class="text-sm text-gray-700">{{ $s->sede_nombre }}</span>
                        <input type="number" name="stocks[{{ $s->id_sede }}]" value="0" min="0" max="1000000" class="w-28 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent text-right">
                    </div>
                    @endforeach
                </div>
            </div>

            <div class="flex flex-col sm:flex-row gap-3 pt-4">
                <button type="button" @click="modal = false" class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">Cancelar</button>
                <button type="submit" class="flex-1 min-h-[44px] px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition">Guardar</button>
            </div>
        </form>
    </x-modal-form>
    @endif

    <x-modal-form show="showStockModal" title="Stock por sede" subtitle="Ajusta las unidades por sede" size="md">
        <form id="stockForm" method="POST" data-no-loader class="space-y-4">
            @csrf
            @method('PUT')
            <p class="text-sm text-gray-500">Producto: <strong id="stockProductoNombre" class="text-gray-900"></strong></p>
            <div id="stockFilas" class="space-y-3"></div>
            <div class="flex flex-col sm:flex-row gap-3 pt-2">
                <button type="button" @click="showStockModal = false" class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 text-gray-700 rounded-lg hover:bg-gray-50 transition">Cancelar</button>
                <button type="submit" data-loading-text="Guardando…" class="flex-1 min-h-[44px] px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 transition disabled:opacity-70 disabled:cursor-wait">Guardar stock</button>
            </div>
        </form>
    </x-modal-form>
</div>
@endsection

@push('scripts')
<script>
function productoCrud() {
    return {
        modal: {{ $errors->any() ? 'true' : 'false' }},
        editando: false,
        showStockModal: false,
        stockTitulo: '',
        url: '{{ route('productos.store') }}',
        form: {},
        nuevo() {
            this.form = {
                prod_stock_minimo: 5,
                comision: 0
            };
            this.editando = false;
            this.url = '{{ route('productos.store') }}';
            this.modal = true;
        },
        editar(p) {
            this.form = p;
            this.editando = true;
            this.url = `{{ url('/productos') }}/${p.id_productos}`;
            this.modal = true;
        }
    }
}

function editProducto(id) {
    fetch(`/productos/${id}/edit`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(data => {
        const state = Alpine.$data(document.getElementById('productosRoot'));
        state.form = data;
        state.editando = true;
        state.url = `/productos/${id}`;
        state.modal = true;
    })
    .catch(() => window.notify?.error('No se pudo cargar el producto.'));
}

let stockProductoId = null;

function verStock(id, nombre) {
    fetch(`/productos/${id}/stock`, {
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest'
        }
    })
    .then(response => response.json())
    .then(filas => {
        stockProductoId = id;
        const contenedor = document.getElementById('stockFilas');
        contenedor.innerHTML = '';
        filas.forEach(fila => {
            const nombreSede = fila.sede ? fila.sede.sede_nombre : ('Sede ' + fila.fksede);
            const envoltura = document.createElement('div');
            envoltura.className = 'flex items-center justify-between gap-3';
            const etiqueta = document.createElement('label');
            etiqueta.className = 'text-sm font-medium text-gray-700';
            etiqueta.textContent = nombreSede;
            const entrada = document.createElement('input');
            entrada.type = 'number';
            entrada.min = '0';
            entrada.max = '1000000';
            entrada.required = true;
            entrada.name = `stocks[${fila.fksede}]`;
            entrada.value = fila.stock ?? 0;
            entrada.className = 'w-28 px-3 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent text-right';
            etiqueta.htmlFor = '';
            envoltura.appendChild(etiqueta);
            envoltura.appendChild(entrada);
            contenedor.appendChild(envoltura);
        });
        const state = Alpine.$data(document.getElementById('productosRoot'));
        state.stockTitulo = nombre || '';
        const nombreEl = document.getElementById('stockProductoNombre');
        if (nombreEl) {
            nombreEl.textContent = nombre || '';
        }
        state.showStockModal = true;
    })
    .catch(() => window.notify?.error('No se pudo cargar el stock.'));
}

document.addEventListener('submit', (evento) => {
    if (!evento.target || evento.target.id !== 'stockForm') {
        return;
    }
    evento.preventDefault();
    if (stockProductoId === null || stockProductoId === undefined) {
        window.notify?.error('Recarga la página e inténtalo de nuevo.');
        return;
    }
    const formulario = evento.target;
    const boton = formulario.querySelector('[type="submit"]');
    const ajax = window.siggAjax;
    if (ajax) {
        ajax.setButtonLoading(boton, true);
    } else if (boton) {
        boton.disabled = true;
    }
    fetch(`/productos/${stockProductoId}/stock`, {
        method: 'POST',
        headers: {
            'Accept': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-CSRF-TOKEN': formulario.querySelector('input[name="_token"]').value
        },
        body: new FormData(formulario)
    })
    .then(async (respuesta) => {
        const texto = await respuesta.text();
        let datos = null;
        try {
            datos = texto ? JSON.parse(texto) : null;
        } catch (parseError) {
            throw new Error(`El servidor no devolvió JSON (HTTP ${respuesta.status}). Revisa la consola.`);
        }
        if (!respuesta.ok || !datos) {
            throw datos ?? new Error(`Error HTTP ${respuesta.status} al guardar el stock.`);
        }
        window.notify?.success(datos.message ?? 'Stock actualizado exitosamente.');
        try {
            const total = (datos.stocks || []).reduce((acumulado, fila) => acumulado + Number(fila.stock || 0), 0);
            const celda = document.querySelector(`[data-stock-total="${stockProductoId}"]`);
            if (celda) {
                celda.textContent = total;
            }
            Alpine.$data(document.getElementById('productosRoot')).showStockModal = false;
        } catch (domError) {
            console.error('[stock] Guardado ok, pero no se pudo refrescar la vista:', domError);
        }
    })
    .catch((error) => {
        console.error('[stock] Falló el guardado:', error);
        const mensajes = [];
        const errores = error && error.errors ? error.errors : null;
        if (errores && typeof errores === 'object') {
            Object.values(errores).forEach((valor) => {
                if (Array.isArray(valor)) {
                    mensajes.push(...valor);
                }
            });
        }
        window.notify?.error(mensajes[0] ?? (error && error.message) ?? 'No se pudo guardar el stock.');
    })
    .finally(() => {
        if (ajax) {
            ajax.setButtonLoading(boton, false);
        } else if (boton) {
            boton.disabled = false;
        }
    });
});
</script>
@endpush
