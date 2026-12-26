<div x-data="{ columnasReporte: @js((array) request('columnas', [])), periodo: @js(request('periodo', 'mes')), alcance: @js(request('alcance', '')), columnasAlumno: @js(array_keys(\App\Services\ReporteMensualService::columnasPara('registrados'))) }">
<x-modal-form show="showReporteModal" title="Reporte de alumnos y membresías" subtitle="Elige los datos, el periodo y las columnas" size="2xl" headerColor="pink">
    <form id="alumnosReporteForm" method="GET" action="{{ route('alumnos.reporte') }}" data-reporte-form class="space-y-4">
        @if($errors->any())<div role="alert" class="p-3 rounded-lg bg-red-50 text-sm text-red-700">@foreach($errors->all() as $error)<p>{{ $error }}</p>@endforeach</div>@endif
        <div><label for="rep_periodo" class="block text-sm font-medium mb-1">Periodo *</label>
            <select id="rep_periodo" name="periodo" x-model="periodo" required class="w-full min-h-[44px] px-3 border border-gray-300 rounded-lg"><option value="mes">Un mes</option><option value="anio">Año completo</option><option value="rango">Rango personalizado</option></select>
        </div>
        @if(auth()->user()->hasRole('Administrador'))
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div><label for="rep_sede" class="block text-sm font-medium mb-1">Sede</label><select id="rep_sede" name="sede" class="w-full min-h-[44px] px-3 border border-gray-300 rounded-lg"><option value="">Todas las sedes</option>@foreach($sedes as $sede)<option value="{{ $sede->id_sede }}" @selected(request('sede') == $sede->id_sede)>{{ $sede->sede_nombre }}</option>@endforeach</select></div>
            <div><label for="rep_registrador" class="block text-sm font-medium mb-1">Registrado por</label><select id="rep_registrador" name="registrador" class="w-full min-h-[44px] px-3 border border-gray-300 rounded-lg"><option value="">Todos los registradores</option>@foreach($registradores as $registrador)<option value="{{ $registrador->id }}" @selected(request('registrador') == $registrador->id)>{{ $registrador->name }}</option>@endforeach</select></div>
        </div>
        @endif
        <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
            <div x-show="periodo === 'mes'"><label for="rep_mes" class="block text-sm font-medium mb-1">Mes *</label>
                <select id="rep_mes" name="mes" :required="periodo === 'mes'" :disabled="periodo !== 'mes'" class="w-full min-h-[44px] px-3 border border-gray-300 rounded-lg">
                    @for($m=1;$m<=12;$m++)<option value="{{ $m }}" @selected($m == request('mes', now()->month))>{{ ucfirst(now()->month($m)->locale('es')->monthName) }}</option>@endfor
                </select>
            </div>
            <div x-show="periodo !== 'rango'"><label for="rep_anio" class="block text-sm font-medium mb-1">Año *</label>
                <select id="rep_anio" name="anio" :required="periodo !== 'rango'" :disabled="periodo === 'rango'" class="w-full min-h-[44px] px-3 border border-gray-300 rounded-lg">
                    @foreach($reporteAnios as $anio)<option value="{{ $anio }}" @selected($anio == request('anio', now()->year))>{{ $anio }}</option>@endforeach
                </select>
            </div>
            <div x-show="periodo === 'rango'" x-cloak><label for="rep_desde" class="block text-sm font-medium mb-1">Desde *</label><input id="rep_desde" name="fecha_inicio" type="date" min="2000-01-01" max="2100-12-31" value="{{ request('fecha_inicio') }}" :required="periodo === 'rango'" :disabled="periodo !== 'rango'" class="w-full min-h-[44px] px-3 border border-gray-300 rounded-lg"></div>
            <div x-show="periodo === 'rango'" x-cloak><label for="rep_hasta" class="block text-sm font-medium mb-1">Hasta *</label><input id="rep_hasta" name="fecha_fin" type="date" min="2000-01-01" max="2100-12-31" value="{{ request('fecha_fin') }}" :required="periodo === 'rango'" :disabled="periodo !== 'rango'" class="w-full min-h-[44px] px-3 border border-gray-300 rounded-lg"></div>
        </div>
        <div><label for="rep_alcance" class="block text-sm font-medium mb-1">Datos del reporte *</label>
            <select id="rep_alcance" name="alcance" x-model="alcance" @change="if (alcance === 'registrados') columnasReporte = columnasReporte.filter(c => columnasAlumno.includes(c))" required class="w-full min-h-[44px] px-3 border border-gray-300 rounded-lg">
                <option value="">Selecciona los datos</option>@foreach(\App\Services\ReporteMensualService::ALCANCES as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach
            </select>
            <p class="text-xs text-gray-500 mt-2" x-show="alcance === 'registrados'">Una fila por alumno registrado entre esas fechas, incluso sin membresía.</p>
            <p class="text-xs text-gray-500 mt-2" x-show="alcance === 'todos'">Una fila por membresía con al menos un día de vigencia por fechas dentro del periodo. Incluye renovaciones del mismo alumno.</p>
            <p class="text-xs text-gray-500 mt-2" x-show="alcance === 'vencen'">Una fila por membresía cuya fecha de vencimiento está dentro del periodo, aunque hoy ya esté vencida.</p>
        </div>
        <fieldset><legend class="text-sm font-medium">Columnas (elige al menos una)</legend>
            <div class="flex flex-wrap gap-2"><button type="button" @click="columnasReporte = alcance === 'registrados' ? columnasAlumno : @js(array_keys($reporteColumnas))" class="min-h-[44px] px-3 text-sm text-pink-600">Marcar todas</button><button type="button" @click="columnasReporte = []" class="min-h-[44px] px-3 text-sm text-gray-600">Desmarcar todas</button></div>
            <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 max-h-56 overflow-y-auto border border-gray-200 rounded-lg p-3">
                @foreach($reporteColumnas as $clave => $etiqueta)
                <label x-show="alcance !== 'registrados' || columnasAlumno.includes(@js($clave))" class="flex items-center gap-2 min-h-[44px] text-sm text-gray-700"><input type="checkbox" name="columnas[]" value="{{ $clave }}" :disabled="alcance === 'registrados' && !columnasAlumno.includes(@js($clave))" x-model="columnasReporte" class="w-4 h-4 accent-pink-600">{{ $etiqueta }}</label>
                @endforeach
            </div>
        </fieldset>
    </form>
    <x-slot:footer><div class="flex flex-col sm:flex-row gap-3"><button type="button" @click="showReporteModal = false" class="flex-1 min-h-[44px] px-4 py-2 border border-gray-300 rounded-lg hover:bg-gray-50">Cancelar</button><button type="submit" form="alumnosReporteForm" :disabled="columnasReporte.length === 0 || !alcance" class="flex-1 min-h-[44px] px-4 py-2 bg-pink-600 text-white rounded-lg hover:bg-pink-700 disabled:opacity-50">Cargar vista previa</button></div></x-slot:footer>
</x-modal-form>
</div>
