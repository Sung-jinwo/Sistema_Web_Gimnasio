<?php

namespace App\Http\Requests;

use App\Models\Alumno;
use Illuminate\Foundation\Http\FormRequest;

class AlumnoRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if ($this->filled('alum_codigo')) {
            return;
        }

        // En edición, conservar el código existente del alumno (no regenerarlo).
        $alumno = $this->route('alumno');
        if (is_object($alumno) && ! empty($alumno->alum_codigo)) {
            $this->merge(['alum_codigo' => $alumno->alum_codigo]);

            return;
        }
        if (is_numeric($alumno)) {
            $existente = Alumno::withTrashed()->find($alumno);
            if ($existente && ! empty($existente->alum_codigo)) {
                $this->merge(['alum_codigo' => $existente->alum_codigo]);

                return;
            }
        }

        // Creación: código secuencial ALU000001, ALU000002, ... (siguiente al mayor existente, incluidos eliminados).
        $ultimo = Alumno::withTrashed()
            ->where('alum_codigo', 'like', 'ALU%')
            ->pluck('alum_codigo')
            ->map(function ($codigo) {
                if (preg_match('/^ALU(\d+)$/', (string) $codigo, $m)) {
                    return (int) $m[1];
                }

                return 0;
            })
            ->max() ?? 0;

        do {
            $ultimo++;
            $codigo = 'ALU'.str_pad((string) $ultimo, 6, '0', STR_PAD_LEFT);
        } while (Alumno::withTrashed()->where('alum_codigo', $codigo)->exists());

        $this->merge(['alum_codigo' => $codigo]);
    }

    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        if ($this->isMethod('post')) {
            return $this->user()?->can('create', Alumno::class) ?? false;
        }

        $alumno = $this->route('alumno');
        if (! $alumno instanceof Alumno) {
            $alumno = Alumno::find($alumno);
        }

        return $alumno && ($this->user()?->can('update', $alumno) ?? false);
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, \Illuminate\Contracts\Validation\ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $alumno = $this->route('alumno');
        $alumnoId = null;

        if (is_object($alumno)) {
            $alumnoId = $alumno->id_alumno;
        } elseif (is_numeric($alumno)) {
            $alumnoId = $alumno;
        }

        return [
            'apoderado_nombre' => [$this->menor() ? 'required' : 'nullable', 'string', 'max:150'],
            'apoderado_documento' => [$this->menor() ? 'required' : 'nullable', 'string', 'max:20', 'different:alum_numDoc'],
            'apoderado_telefono' => [$this->menor() ? 'required' : 'nullable', 'string', 'max:20'],
            'apoderado_parentesco' => [$this->menor() ? 'required' : 'nullable', 'in:padre,madre,tutor'],
            'alum_codigo' => 'required|string|max:20|unique:alumno,alum_codigo,'.$alumnoId.',id_alumno',
            'alum_nombre' => 'required|string|max:100',
            'alum_apellido' => 'required|string|max:100',
            'alum_direccion' => 'nullable|string|max:200',
            'alum_correro' => 'nullable|email|max:100',
            'alum_telefo' => 'required|string|max:20',
            'alum_numDoc' => 'required|string|max:20|unique:alumno,alum_numDoc,'.$alumnoId.',id_alumno'.($this->input('alum_documento') === 'DNI' ? '|size:8' : ''),
            'alum_documento' => 'required|in:DNI,CE,PAS,OTRO',
            'fksexo' => 'required|exists:sexo,id_sexo',
            'fksede' => 'required|exists:sedes,id_sede'.($this->user()?->hasRole('Administrador') ? '' : '|in:'.($this->user()?->fksede ?? 0)),
            'fecha_nac' => 'required|date|before_or_equal:today',
            'alum_condi' => 'nullable|string',
            'alum_estado' => 'nullable|boolean',
        ];
    }

    public function messages(): array
    {
        return [
            'fksede.in' => 'Solo puedes registrar o editar alumnos de tu sede asignada.',
            'apoderado_nombre.required' => 'El menor necesita el nombre de su apoderado.',
            'apoderado_documento.required' => 'Indica el documento del apoderado.',
            'apoderado_documento.different' => 'El documento del apoderado debe ser distinto al del menor.',
            'apoderado_telefono.required' => 'Indica un teléfono de contacto del apoderado.',
            'apoderado_parentesco.required' => 'Selecciona si es padre, madre o tutor legal.',
            'alum_codigo.required' => 'El código del alumno es obligatorio.',
            'alum_codigo.unique' => 'El código del alumno ya está registrado.',
            'alum_codigo.max' => 'El código no puede exceder 20 caracteres.',
            'alum_nombre.required' => 'El nombre del alumno es obligatorio.',
            'alum_nombre.max' => 'El nombre no puede exceder 100 caracteres.',
            'alum_apellido.required' => 'El apellido del alumno es obligatorio.',
            'alum_apellido.max' => 'El apellido no puede exceder 100 caracteres.',
            'alum_numDoc.required' => 'El DNI del alumno es obligatorio.',
            'alum_numDoc.size' => 'El DNI debe tener exactamente 8 dígitos.',
            'alum_numDoc.unique' => 'El DNI ya está registrado.',
            'alum_documento.required' => 'El tipo de documento es obligatorio.',
            'alum_documento.in' => 'El tipo de documento debe ser DNI, CE o PAS.',
            'fksexo.required' => 'Debe seleccionar el sexo del alumno.',
            'fksexo.exists' => 'El sexo seleccionado no es válido.',
            'fecha_nac.required' => 'La fecha de nacimiento es obligatoria.',
            'fecha_nac.date' => 'La fecha de nacimiento debe ser una fecha válida.',
            'fecha_nac.before_or_equal' => 'La fecha de nacimiento no puede ser una fecha futura.',
            'alum_telefo.required' => 'El teléfono del alumno es obligatorio.',
            'alum_telefo.max' => 'El teléfono no puede exceder 20 caracteres.',
            'alum_correro.email' => 'El correo electrónico debe tener un formato válido.',
            'alum_correro.max' => 'El correo no puede exceder 100 caracteres.',
            'fksede.required' => 'Debe seleccionar una sede.',
            'fksede.exists' => 'La sede seleccionada no es válida.',
        ];
    }

    private function menor(): bool
    {
        try {
            return $this->filled('fecha_nac') && \Carbon\Carbon::parse($this->input('fecha_nac'))->startOfDay()->greaterThan(today()->subYears(18));
        } catch (\Throwable) {
            return false;
        }
    }
}
