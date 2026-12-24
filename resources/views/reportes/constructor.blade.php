@extends('layouts.app')
@section('page-title', 'Reportes')
@section('page-subtitle', 'Elige, revisa y descarga los datos que necesitas')
@section('content')
<div class="space-y-3" x-data="{ configurarReporte: {{ $tipo && (! $preview || $errors->any()) ? 'true' : 'false' }}, columnas: @js(array_map('strval', old('columnas', request('columnas', [])))) }">
    <div class="bg-white p-3 sm:p-4 rounded-lg shadow-sm flex flex-col sm:flex-row sm:items-end gap-3">
    <form method="GET" action="{{ route('reportes.index') }}" class="flex-1">
        <label for="tipo_reporte" class="block text-sm font-medium text-gray-700 mb-1">Tipo de reporte</label>
        <div class="flex gap-3"><select id="tipo_reporte" name="tipo" required class="w-full min-h-[44px] border border-gray-300 rounded-lg px-3" onchange="this.form.requestSubmit()">
            <option value="">Selecciona un reporte</option>@foreach($tipos as $key => $label)<option value="{{ $key }}" @selected($tipo === $key)>{{ $label }}</option>@endforeach
        </select><noscript><button class="px-4 py-2 bg-pink-600 text-white rounded-lg">Elegir</button></noscript></div>
    </form>
    @if($tipo)<button type="button" @click="configurarReporte = true" class="min-h-[44px] px-4 py-2 border border-pink-200 rounded-lg text-pink-700 hover:bg-pink-50 font-semibold text-sm"><i class="fas fa-sliders mr-2" aria-hidden="true"></i>{{ $preview ? 'Editar filtros y columnas' : 'Configurar reporte' }}</button>@endif
    </div>
    @if($tipo)
    <x-modal-form show="configurarReporte" :title="'Configurar reporte de '.$tipos[$tipo]" subtitle="Elige los filtros y las columnas; después carga la tabla" size="4xl" headerColor="pink">
    <form id="configurarReporteForm" method="GET" action="{{ route('reportes.index') }}" class="space-y-4">
        @if($errors->any())<div role="alert" class="p-3 rounded-lg bg-red-50 text-sm text-red-700">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <input type="hidden" name="tipo" value="{{ $tipo }}"><input type="hidden" name="cargar" value="1">
        <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-4">
            @if(in_array($tipo, ['ventas', 'gastos', 'comisiones', 'caja', 'eventos']))
            <div><label for="fecha_inicio" class="block text-sm mb-1">Desde</label><input id="fecha_inicio" type="date" name="fecha_inicio" value="{{ request('fecha_inicio', $tipo === 'caja' ? today()->format('Y-m-d') : '') }}" class="w-full min-h-[44px] border border-gray-300 rounded-lg px-3"></div>
            <div><label for="fecha_fin" class="block text-sm mb-1">Hasta</label><input id="fecha_fin" type="date" name="fecha_fin" value="{{ request('fecha_fin', $tipo === 'caja' ? today()->format('Y-m-d') : '') }}" class="w-full min-h-[44px] border border-gray-300 rounded-lg px-3"></div>
            @endif
            @if($tipo !== 'comisiones')
            <div><label for="reporte_sede" class="block text-sm mb-1">Sede</label><select id="reporte_sede" name="sede" class="w-full min-h-[44px] border border-gray-300 rounded-lg px-3"><option value="">Todas</option>@foreach($sedes as $sede)<option value="{{ $sede->id_sede }}" @selected(request('sede') == $sede->id_sede)>{{ $sede->sede_nombre }}</option>@endforeach</select></div>
            @endif
            @if(in_array($tipo, ['ventas', 'comisiones', 'caja']))
            <div><label for="reporte_empleado" class="block text-sm mb-1">Empleado</label><select id="reporte_empleado" name="empleado" class="w-full min-h-[44px] border border-gray-300 rounded-lg px-3"><option value="">Todos</option>@foreach($empleados as $empleado)<option value="{{ $empleado->id }}" @selected(request('empleado') == $empleado->id)>{{ $empleado->name }}</option>@endforeach</select></div>
            @endif
            @if(in_array($tipo, ['productos', 'gastos']))
            <div><label for="reporte_categoria" class="block text-sm mb-1">Categoría</label><select id="reporte_categoria" name="categoria" class="w-full min-h-[44px] border border-gray-300 rounded-lg px-3"><option value="">Todas</option>@foreach($categorias as $categoria)<option value="{{ $categoria->id_categoria }}" @selected(request('categoria') == $categoria->id_categoria)>{{ $categoria->cat_nombre }}</option>@endforeach</select></div>
            @endif
            @if($opcionesEstado)
            <div><label for="reporte_estado" class="block text-sm mb-1">Estado</label><select id="reporte_estado" name="estado" class="w-full min-h-[44px] border border-gray-300 rounded-lg px-3"><option value="">Todos</option>@foreach($opcionesEstado as $value => $label)<option value="{{ $value }}" @selected(request('estado') === $value)>{{ $label }}</option>@endforeach</select></div>
            @endif
            @if($tipo === 'ventas')
            <div><label for="reporte_venta" class="block text-sm mb-1">Tipo de venta</label><select id="reporte_venta" name="tipo_venta" class="w-full min-h-[44px] border border-gray-300 rounded-lg px-3"><option value="">Todos</option>@foreach(['producto' => 'Producto', 'membresia' => 'Membresía', 'rapida' => 'Rápida', 'evento' => 'Evento'] as $key => $label)<option value="{{ $key }}" @selected(request('tipo_venta') === $key)>{{ $label }}</option>@endforeach</select></div>
            @endif
            @if($tipo === 'vencimientos')
            <div><label for="reporte_mes" class="block text-sm mb-1">Mes</label><select id="reporte_mes" name="mes" class="w-full min-h-[44px] border border-gray-300 rounded-lg px-3"><option value="">Todos</option>@for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected(request('mes') == $m)>{{ $m }}</option>@endfor</select></div>
            <div><label for="reporte_anio" class="block text-sm mb-1">Año</label><input id="reporte_anio" type="number" min="2000" max="2100" name="anio" value="{{ request('anio') }}" class="w-full min-h-[44px] border border-gray-300 rounded-lg px-3"></div>
            @endif
        </div>
        <fieldset><legend class="font-medium text-sm mb-2">Columnas de la tabla <span class="text-gray-500">(elige al menos una)</span></legend>
            <div class="flex flex-wrap gap-2 mb-2"><button type="button" @click="columnas = @js(array_map('strval', array_keys($campos)))" class="text-sm text-pink-600 min-h-[44px] px-3 rounded-lg hover:bg-pink-50">Marcar todas</button><button type="button" @click="columnas = []" class="text-sm text-gray-600 min-h-[44px] px-3 rounded-lg hover:bg-gray-50">Desmarcar todas</button></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2">@foreach($campos as $key => $label)<label class="flex items-center gap-3 min-h-[44px] px-3 border border-gray-200 rounded-lg text-sm"><input type="checkbox" name="columnas[]" value="{{ $key }}" x-model="columnas" @checked(in_array((string)$key, array_map('strval', request('columnas', [])))) class="w-4 h-4 accent-pink-600">{{ $label }}</label>@endforeach</div>
        </fieldset>
    </form>
    <x-slot:footer><div class="flex flex-col sm:flex-row gap-3"><button type="button" @click="configurarReporte = false" class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">Cancelar</button><button type="submit" form="configurarReporteForm" :disabled="columnas.length === 0" class="flex-1 min-h-[44px] px-5 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 disabled:opacity-50">Cargar vista previa</button></div></x-slot:footer>
    </x-modal-form>
    @endif
    @if($preview)<x-report-preview :preview="$preview" :headings="$headings" :rows="$rows" />@else<div class="p-6 text-center text-gray-500 text-sm">Elige un reporte y sus columnas para mostrar la vista previa.</div>@endif
</div>
@endsection
