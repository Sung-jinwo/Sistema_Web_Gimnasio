{{-- Modal Crear Alumno usando el componente reutilizable --}}

<div>

<x-modal-form 
    show="showCreateModal"
    title="Registrar Nuevo Alumno"
    subtitle="Complete todos los campos requeridos (*)"
    size="4xl"
    header-color="pink"
    :scrollable="true">
    
    {{-- Icono del header --}}
    <x-slot:icon>
        <svg class="w-6 h-6 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z"></path>
        </svg>
    </x-slot:icon>

    {{-- Contenido del formulario --}}
    <form id="formCreateAlumno" action="{{ route('alumnos.store') }}" method="POST" data-no-loader class="space-y-6" x-data="{ fechaNacimiento: @js(old('fecha_nac', '')), get menor(){ return !!this.fechaNacimiento && this.fechaNacimiento > @js(today()->subYears(18)->toDateString()); } }">
        @csrf

        <div data-form-errors class="hidden p-4 bg-red-50 border-l-4 border-red-500 rounded" role="alert">
            <div class="font-medium text-red-800">Por favor corrige los siguientes errores:</div>
            <ul data-form-errors-list class="mt-2 list-disc list-inside text-sm text-red-700"></ul>
        </div>

        {{-- Sección 1: Información Personal --}}
        <div class="space-y-4 ">
            <div class="flex items-center gap-2 pb-2 border-b border-gray-200">
                <div class="w-8 h-8 bg-pink-100 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-pink-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path>
                    </svg>
                </div>
                <h4 class="text-lg font-semibold text-gray-900">Información Personal</h4>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">

                {{-- Nombre --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Nombre <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="alum_nombre"
                        required
                        maxlength="100"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent"
                        placeholder="Nombre del alumno">
                </div>

                {{-- Apellido --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Apellido <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="alum_apellido"
                        required
                        maxlength="100"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent"
                        placeholder="Apellido del alumno">
                </div>

                {{-- Sexo --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Sexo <span class="text-red-500">*</span>
                    </label>
                    <select 
                        name="fksexo" 
                        required
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                        <option value="">Seleccione</option>
                        @foreach($sexos as $sexo)
                            <option value="{{ $sexo->id_sexo }}">{{ $sexo->sexo_nombre }}</option>
                        @endforeach
                    </select>
                </div>

                {{-- Fecha de Nacimiento --}}
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Fecha de Nacimiento <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="date"
                        name="fecha_nac"
                        x-model="fechaNacimiento"
                        required
                        max="{{ now()->toDateString() }}"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Sede <span class="text-red-500">*</span>
                    </label>
                    <select 
                        name="fksede" 
                        required
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                        <option value="">Seleccione una sede</option>
                        @foreach($sedes as $sede)
                            <option value="{{ $sede->id_sede }}">{{ $sede->sede_nombre }}</option>
                        @endforeach
                    </select>
                </div>
            </div>
        </div>

        {{-- Sección 2: Documento --}}
        <div class="space-y-4">
            <div class="flex items-center gap-2 pb-2 border-b border-gray-200">
                <div class="w-8 h-8 bg-blue-100 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-blue-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0m-5 8a2 2 0 100-4 2 2 0 000 4zm0 0c1.306 0 2.417.835 2.83 2M9 14a3.001 3.001 0 00-2.83 2M15 11h3m-3 4h2"></path>
                    </svg>
                </div>
                <h4 class="text-lg font-semibold text-gray-900">Documento de Identidad</h4>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Tipo de Documento <span class="text-red-500">*</span>
                    </label>
                    <select 
                        name="alum_documento" 
                        required
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent">
                        <option value="">Seleccione</option>
                        <option value="DNI">DNI</option>
                        <option value="CE">Carnet de Extranjería</option>
                        <option value="PAS">Pasaporte</option>
                        <option value="OTRO">Otro</option>
                    </select>
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Número de Documento <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="text"
                        name="alum_numDoc"
                        required
                        maxlength="20"
                        inputmode="numeric"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent"
                        placeholder="Ej: 12345678">
                </div>
            </div>
        </div>

        {{-- Sección 3: Contacto --}}
        <div class="space-y-4">
            <div class="flex items-center gap-2 pb-2 border-b border-gray-200">
                <div class="w-8 h-8 bg-green-100 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"></path>
                    </svg>
                </div>
                <h4 class="text-lg font-semibold text-gray-900">Información de Contacto</h4>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Teléfono <span class="text-red-500">*</span>
                    </label>
                    <input
                        type="tel"
                        name="alum_telefo"
                        required
                        maxlength="20"
                        inputmode="tel"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent"
                        placeholder="987654321">
                </div>

                <div>
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Email <span class="text-gray-400 text-xs">(opcional)</span>
                    </label>
                    <input
                        type="email"
                        name="alum_correro"
                        maxlength="100"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent"
                        placeholder="correo@ejemplo.com">
                </div>

                <div class="md:col-span-2">
                    <label class="block text-sm font-medium text-gray-700 mb-1.5">
                        Dirección <span class="text-gray-400 text-xs">(opcional)</span>
                    </label>
                    <input
                        type="text"
                        name="alum_direccion"
                        maxlength="200"
                        class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent"
                        placeholder="Dirección completa">
                </div>
            </div>
        </div>

        {{-- Sección 4: Información Adicional --}}
        <div class="space-y-4">
            <div class="flex items-center gap-2 pb-2 border-b border-gray-200">
                <div class="w-8 h-8 bg-orange-100 rounded-lg flex items-center justify-center">
                    <svg class="w-5 h-5 text-orange-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z"></path>
                    </svg>
                </div>
                <h4 class="text-lg font-semibold text-gray-900">Información Adicional</h4>
            </div>

            <div>
                <label class="block text-sm font-medium text-gray-700 mb-1.5">
                    Condiciones Médicas / Observaciones <span class="text-gray-400 text-xs">(opcional)</span>
                </label>
                <textarea
                    name="alum_condi"
                    rows="4"
                    class="w-full px-3 py-2.5 border border-gray-300 rounded-lg focus:ring-2 focus:ring-pink-500 focus:border-transparent resize-none"
                    placeholder="Especifique alguna condición médica, lesión o información relevante..."></textarea>
                <p class="text-xs text-gray-500 mt-1.5 flex items-center gap-1">
                    <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    Esta información ayudará a personalizar el entrenamiento
                </p>
            </div>
        </div>

        @include('alumnos.apoderado-campos', ['editar' => false])
    </form>

    {{-- Footer con botones --}}
    <x-slot:footer>
        <div class="flex flex-col sm:flex-row gap-3 pt-4">
            <button
                type="button"
                @click="showCreateModal = false"
                class="flex-1 min-h-[44px] px-4 py-2.5 border-2 border-gray-300 rounded-lg text-gray-700 font-medium hover:bg-gray-100 active:bg-gray-200 transition-colors flex items-center justify-center gap-2">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
                </svg>
                Cancelar
            </button>
            <button
                type="submit"
                form="formCreateAlumno"
                data-loading-text="Registrando…"
                class="flex-1 px-4 py-2.5 min-h-[44px] bg-gradient-to-r from-pink-600 to-pink-700 text-white rounded-lg font-medium hover:from-pink-700 hover:to-pink-800 active:from-pink-800 active:to-pink-900 transition-all shadow-lg shadow-pink-500/50 hover:shadow-xl hover:shadow-pink-500/60 flex items-center justify-center gap-2 disabled:opacity-70 disabled:cursor-wait">
                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"></path>
                </svg>
                Registrar Alumno
            </button>
        </div>
    </x-slot:footer>

</x-modal-form>

</div>
