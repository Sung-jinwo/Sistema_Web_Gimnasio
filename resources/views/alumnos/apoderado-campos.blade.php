<fieldset x-show="menor" x-cloak class="space-y-3 rounded-lg border border-amber-200 bg-amber-50 p-4">
    <legend class="font-semibold text-gray-900">Paso adicional: apoderado del menor</legend>
    <p class="text-sm text-amber-900">Después de guardar, adjunta y verifica la autorización firmada en la ficha. No se permitirá cobrar ni activar servicios hasta entonces.</p>
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
        @foreach(['nombre' => ['Nombre completo', 150], 'documento' => ['Documento del apoderado', 20], 'telefono' => ['Teléfono de contacto', 20]] as $campo => [$label, $max])
        <label class="block text-sm text-gray-700">{{ $label }} *<input name="apoderado_{{ $campo }}" type="{{ $campo === 'telefono' ? 'tel' : 'text' }}" maxlength="{{ $max }}" :required="menor" :disabled="!menor" @if($editar ?? false) :value="selectedAlumno.apoderado?.{{ $campo }} ?? ''" @else value="{{ old('apoderado_'.$campo) }}" @endif class="mt-1 w-full min-h-[44px] rounded-lg border border-gray-300 px-3 bg-white"></label>
        @endforeach
        <label class="block text-sm text-gray-700">Representación *<select name="apoderado_parentesco" :required="menor" :disabled="!menor" @if($editar ?? false) :value="selectedAlumno.apoderado?.parentesco ?? ''" @endif class="mt-1 w-full min-h-[44px] rounded-lg border border-gray-300 px-3 bg-white"><option value="">Selecciona</option><option value="padre">Padre</option><option value="madre">Madre</option><option value="tutor">Tutor legal</option></select></label>
    </div>
</fieldset>
