@if(app(\App\Services\GuardianService::class)->esMenor($alumno))
@php
    $apoderado = $alumno->apoderado;
    $autorizado = app(\App\Services\GuardianService::class)->autorizado($alumno);
    $documentosFirmados = [];
    foreach ($apoderado?->archivosFirmados() ?? [] as $indice => $archivo) {
        $documentosFirmados[] = [
            'url' => route('alumnos.autorizacion.documento', ['alumno' => $alumno, 'hoja' => $indice + 1]),
            'pdf' => strtolower(pathinfo($archivo, PATHINFO_EXTENSION)) === 'pdf',
        ];
    }
@endphp
<section id="apoderado" class="mb-4 rounded-lg border {{ $autorizado ? 'border-green-200 bg-green-50' : 'border-amber-200 bg-amber-50' }} p-4" x-data="{ verDocumentoApoderado: false, autorizarMenor: {{ old('_flujo') === 'autorizar' ? 'true' : 'false' }}, revocarMenor: {{ old('_flujo') === 'revocar' ? 'true' : 'false' }} }" x-init="if (autorizarMenor || revocarMenor) showEditModal = false">
    <h2 class="font-semibold text-gray-900">Menor de edad · {{ $autorizado ? 'Autorización verificada' : 'Pendiente de autorización' }}</h2>
    <p class="text-sm text-gray-700 mt-1">{{ $apoderado ? $apoderado->nombre.' · '.$apoderado->parentesco.' · Tel. '.$apoderado->telefono : 'Completa los datos del apoderado desde Editar.' }}</p>
    @unless($autorizado)<p class="text-sm text-amber-900 mt-2">No se permite cobrar, activar una membresía ni registrar ingresos sin autorización verificada.</p>@endunless
    @can('update', $alumno)
    <div class="flex flex-wrap gap-2 mt-3">
        @if($apoderado)<button type="button" @click="autorizarMenor = true" class="min-h-[44px] px-3 py-2 rounded-lg bg-pink-600 text-white text-sm">{{ $autorizado ? 'Actualizar documento firmado' : 'Subir documento firmado' }}</button>@endif
        @if($documentosFirmados)<button type="button" @click="verDocumentoApoderado = true" class="min-h-[44px] px-3 py-2 rounded-lg border border-gray-300 text-sm bg-white">Ver documento firmado @if(count($documentosFirmados) > 1)({{ count($documentosFirmados) }} archivos)@endif</button>@endif
        @if($autorizado)<button type="button" @click="revocarMenor = true" class="min-h-[44px] px-3 py-2 rounded-lg border border-red-300 text-red-700 text-sm bg-white">Revocar autorización</button>@endif
        <a href="{{ route('cancelaciones.index') }}" class="min-h-[44px] px-3 py-2 rounded-lg border border-gray-300 text-sm bg-white">Cancelación / devolución</a>
    </div>
    @if($documentosFirmados)
    <x-modal-form show="verDocumentoApoderado" title="Documento firmado del apoderado" size="3xl" headerColor="pink">
        <div class="space-y-3" x-data="{
            archivos: @js($documentosFirmados), indice: 0, cargando: true, fallo: false,
            get actual(){ return this.archivos[this.indice]; },
            cambiar(nuevo){ if(nuevo < 0 || nuevo >= this.archivos.length || nuevo === this.indice) return; this.cargando = true; this.fallo = false; this.indice = nuevo; }
        }" x-init="$watch('verDocumentoApoderado', abierto => { if(abierto) { indice = 0; cargando = true; fallo = false; } })">
            @unless($autorizado)<p class="text-sm text-amber-900">Documento conservado como historial. La autorización actual no está vigente.</p>@endunless
            @if(count($documentosFirmados) > 1)
            <label class="flex items-center gap-3 text-sm font-medium text-gray-700">Archivo
                <select x-model.number="indice" @change="cargando = true; fallo = false" aria-label="Seleccionar hoja del documento" class="flex-1 min-w-0 min-h-[44px] rounded-lg border border-gray-300 bg-white px-3">
                    <template x-for="(archivo, posicion) in archivos" :key="archivo.url"><option :value="posicion" x-text="(posicion + 1) + ' de ' + archivos.length + (archivo.pdf ? ' · PDF' : ' · Foto')"></option></template>
                </select>
            </label>
            @endif
            <div class="relative h-[45dvh]">
                <template x-if="verDocumentoApoderado && actual.pdf">
                    <iframe :src="actual.url" :title="'Documento firmado cargado, archivo ' + (indice + 1)" @load="cargando = false" class="w-full h-full rounded-lg border border-gray-200"></iframe>
                </template>
                <template x-if="verDocumentoApoderado && !actual.pdf">
                    <img :src="actual.url" alt="Foto del documento firmado del apoderado" @load="cargando = false" x-on:error="cargando = false; fallo = true" class="block w-full h-full object-contain bg-gray-50 rounded-lg border border-gray-200">
                </template>
                <div x-show="cargando || fallo" class="absolute inset-0 flex items-center justify-center rounded-lg border border-gray-200 bg-gray-50 p-4" role="status">
                    <p class="text-sm text-gray-600" x-text="fallo ? 'No se pudo mostrar el documento. Intenta abrirlo en otra pestaña.' : 'Cargando documento…'"></p>
                </div>
            </div>
            @if(count($documentosFirmados) > 1)
            <div class="flex items-center justify-between gap-2">
                <button type="button" @click="cambiar(indice - 1)" :disabled="indice === 0" class="min-h-[44px] rounded-lg border border-gray-300 px-3 text-sm disabled:opacity-40 disabled:cursor-not-allowed">Anterior</button>
                <span aria-live="polite" class="text-sm text-gray-600" x-text="(indice + 1) + ' de ' + archivos.length"></span>
                <button type="button" @click="cambiar(indice + 1)" :disabled="indice === archivos.length - 1" class="min-h-[44px] rounded-lg border border-gray-300 px-3 text-sm disabled:opacity-40 disabled:cursor-not-allowed">Siguiente</button>
            </div>
            @endif
            <div class="flex flex-col sm:flex-row gap-3 pt-4">
                <a :href="actual.url" target="_blank" rel="noopener" class="flex-1 min-h-[44px] px-4 py-2 text-center border border-gray-300 rounded-lg bg-white">Abrir en otra pestaña</a>
                <a :href="actual.url + '&descargar=1'" data-no-loader class="flex-1 min-h-[44px] px-4 py-2 text-center bg-pink-600 text-white rounded-lg">Descargar archivo</a>
            </div>
        </div>
    </x-modal-form>
    @endif
    <x-modal-form show="autorizarMenor" title="Subir documento firmado" size="lg" headerColor="pink">
        <form method="POST" enctype="multipart/form-data" action="{{ route('alumnos.autorizacion', $alumno) }}" class="space-y-4"
            x-data="{
                archivos: [], indice: 0, errorArchivo: '',
                get actual(){ return this.archivos[this.indice] ?? null; },
                limpiarVista(){ this.archivos.forEach(a => URL.revokeObjectURL(a.url)); this.archivos = []; this.indice = 0; this.errorArchivo = ''; },
                sincronizar(){ const datos = new DataTransfer(); this.archivos.forEach(a => datos.items.add(a.file)); this.$refs.archivosFirmados.files = datos.files; },
                cargarArchivos(event){
                    this.errorArchivo = '';
                    const nuevos = Array.from(event.target.files);
                    if (!nuevos.length) { this.sincronizar(); return; }
                    if (this.archivos.length + nuevos.length > 10) this.errorArchivo = 'Puedes subir hasta 10 archivos.';
                    else if (nuevos.some(a => !['image/jpeg', 'image/png', 'application/pdf'].includes(a.type) || a.size > 5 * 1024 * 1024)) this.errorArchivo = 'Cada archivo debe ser JPG, PNG o PDF y pesar hasta 5 MB.';
                    else if ([...this.archivos.map(a => a.file), ...nuevos].reduce((total, a) => total + a.size, 0) > 20 * 1024 * 1024) this.errorArchivo = 'El conjunto no puede superar 20 MB.';
                    if (this.errorArchivo) { this.sincronizar(); return; }
                    const primeroNuevo = this.archivos.length;
                    this.archivos.push(...nuevos.map(file => ({ file, nombre: file.name, pdf: file.type === 'application/pdf', url: URL.createObjectURL(file) })));
                    this.indice = primeroNuevo;
                    this.sincronizar();
                },
                quitar(){ const eliminado = this.archivos.splice(this.indice, 1)[0]; URL.revokeObjectURL(eliminado.url); this.indice = Math.max(0, Math.min(this.indice, this.archivos.length - 1)); this.errorArchivo = ''; this.sincronizar(); },
                mover(cambio){ const destino = this.indice + cambio; if (destino < 0 || destino >= this.archivos.length) return; [this.archivos[this.indice], this.archivos[destino]] = [this.archivos[destino], this.archivos[this.indice]]; this.indice = destino; this.sincronizar(); },
                destroy(){ this.limpiarVista(); }
            }"
            x-init="$watch('autorizarMenor', abierto => { if (!abierto) { limpiarVista(); $refs.archivosFirmados.value = ''; } })">@csrf
            <input type="hidden" name="_flujo" value="autorizar">
            @include('partials.validation-errors', ['soloErrores' => true])
            <p class="text-sm text-gray-700">Sube todas las hojas del formato del gimnasio firmado por {{ $apoderado?->nombre }}. Puedes elegir varias fotos juntas o agregarlas una por una.</p>
            @if($documentosFirmados)<p class="text-xs text-gray-500">Al actualizar, incluye todas las hojas. La autorización anterior se conserva en el historial.</p>@endif
            <label class="block text-sm font-medium"><span x-text="archivos.length ? 'Agregar fotos o PDF' : 'Fotos o PDF del documento firmado'"></span><input x-ref="archivosFirmados" @change="cargarArchivos($event)" type="file" name="documentos_firmados[]" accept="image/jpeg,image/png,application/pdf" multiple required class="block w-full min-h-[44px] mt-2 text-sm"></label>
            <p class="text-xs text-gray-500">Hasta 10 archivos JPG, PNG o PDF. Máximo 5 MB cada uno y 20 MB en total.</p>
            <p x-show="errorArchivo" x-cloak x-text="errorArchivo" role="alert" class="text-sm text-red-700"></p>
            <div x-show="actual" x-cloak class="space-y-2">
                <div class="flex items-center justify-between gap-2">
                    <button type="button" @click="indice--" :disabled="indice === 0" class="min-h-[44px] border rounded-lg px-3 text-sm disabled:opacity-40">Anterior</button>
                    <span aria-live="polite" class="text-sm font-medium" x-text="(indice + 1) + ' de ' + archivos.length"></span>
                    <button type="button" @click="indice++" :disabled="indice >= archivos.length - 1" class="min-h-[44px] border rounded-lg px-3 text-sm disabled:opacity-40">Siguiente</button>
                </div>
                <p x-text="actual?.nombre" class="text-xs text-gray-500 break-all"></p>
                <template x-if="actual && !actual.pdf"><img :src="actual.url" alt="Vista previa de la foto seleccionada" class="block w-full h-auto max-h-[30dvh] object-contain bg-gray-50 rounded-lg border border-gray-200"></template>
                <template x-if="actual && actual.pdf"><iframe :src="actual.url" title="Vista previa del PDF seleccionado" class="w-full h-[30dvh] rounded-lg border border-gray-200"></iframe></template>
                <div class="flex flex-wrap items-center gap-x-3 gap-y-1">
                    <a :href="actual?.url" target="_blank" rel="noopener" class="inline-flex min-h-[44px] items-center text-sm font-medium text-pink-700 underline">Ampliar</a>
                    <button type="button" @click="quitar()" class="min-h-[44px] text-sm text-red-700 underline">Quitar archivo</button>
                    <button type="button" @click="mover(-1)" :disabled="indice === 0" class="min-h-[44px] text-sm text-gray-700 underline disabled:opacity-40">Mover antes</button>
                    <button type="button" @click="mover(1)" :disabled="indice >= archivos.length - 1" class="min-h-[44px] text-sm text-gray-700 underline disabled:opacity-40">Mover después</button>
                </div>
            </div>
            <label class="flex items-start gap-3 text-sm"><input name="confirmar" value="1" type="checkbox" required class="mt-1">Verifiqué la identidad del apoderado y todas las hojas del documento firmado.</label>
            <p class="text-xs text-gray-500">Podrás consultar el archivo desde «Ver documento firmado».</p>
            <div class="flex flex-col sm:flex-row gap-3 pt-4"><button type="button" @click="autorizarMenor = false" class="flex-1 min-h-[44px] border rounded-lg">Cancelar</button><button class="flex-1 min-h-[44px] bg-pink-600 text-white rounded-lg">Guardar autorización</button></div>
        </form>
    </x-modal-form>
    <x-modal-form show="revocarMenor" title="Revocar autorización" size="md" headerColor="pink">
        <form method="POST" action="{{ route('alumnos.autorizacion.revocar', $alumno) }}" class="space-y-4">
            @csrf @method('DELETE')
            <input type="hidden" name="_flujo" value="revocar">
            @include('partials.validation-errors', ['soloErrores' => true])
            <label class="block text-sm">Motivo<textarea name="motivo" required maxlength="500" class="block w-full border rounded-lg p-3 mt-2">{{ old('motivo') }}</textarea></label>
            <p class="text-sm text-gray-600">Se bloqueará el acceso y los cobros. La devolución se solicita por separado; no se borra el historial.</p>
            <div class="flex flex-col sm:flex-row gap-3 pt-4"><button type="button" @click="revocarMenor = false" class="flex-1 min-h-[44px] border rounded-lg">Cancelar</button><button class="flex-1 min-h-[44px] bg-red-600 text-white rounded-lg">Revocar</button></div>
        </form>
    </x-modal-form>
    @endcan
</section>
@endif
