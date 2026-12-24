<?php

namespace App\Services;

use App\Models\Alumno;
use App\Models\ApoderadoAlumno;
use Carbon\Carbon;
use Illuminate\Validation\ValidationException;

class GuardianService
{
    public function esMenor(Alumno $alumno): bool
    {
        return $alumno->fecha_nac && Carbon::parse($alumno->fecha_nac)->startOfDay()->greaterThan(today()->subYears(18));
    }

    public function autorizado(Alumno $alumno): bool
    {
        if (! $this->esMenor($alumno)) {
            return true;
        }
        $apoderado = $alumno->apoderado;

        return $apoderado && $apoderado->autorizado && count($apoderado->archivosFirmados()) > 0
            && $apoderado->nacimiento_autorizado === Carbon::parse($alumno->fecha_nac)->toDateString()
            && $apoderado->identidad_autorizada === $this->identidad($alumno);
    }

    public function identidad(Alumno $alumno): string
    {
        return hash('sha256', json_encode([$alumno->alum_nombre, $alumno->alum_apellido, $alumno->alum_documento, $alumno->alum_numDoc, Carbon::parse($alumno->fecha_nac)->toDateString()], JSON_UNESCAPED_UNICODE));
    }

    public function exigirAutorizacion(?int $alumnoId): void
    {
        if (! $alumnoId) {
            return;
        }
        $alumno = Alumno::lockForUpdate()->findOrFail($alumnoId);
        if (! $this->autorizado($alumno)) {
            throw ValidationException::withMessages(['autorizacion' => 'El alumno es menor de edad. Registra y verifica la autorización firmada del apoderado en su ficha antes de cobrar o activar servicios.']);
        }
    }

    public function guardar(Alumno $alumno, array $datos): void
    {
        if (! $this->esMenor($alumno)) {
            return;
        }
        $nuevo = [];
        foreach (['nombre', 'documento', 'telefono', 'parentesco'] as $key) {
            $nuevo[$key] = $datos['apoderado_'.$key];
        }
        $actual = $alumno->apoderado;
        if ($actual && collect($nuevo)->every(fn ($valor, $key) => $valor === $actual->$key)) {
            return;
        }
        $registro = ApoderadoAlumno::create($nuevo + ['fkalumno' => $alumno->id_alumno]);
        $alumno->unsetRelation('apoderado');
        app(AuditService::class)->registrarCreacion('alumnos', 'ApoderadoAlumno', $registro->id_apoderado, $registro->toArray());
    }

    public function datosAlumno(array $datos): array
    {
        return array_filter($datos, fn ($key) => ! str_starts_with($key, 'apoderado_'), ARRAY_FILTER_USE_KEY);
    }
}
