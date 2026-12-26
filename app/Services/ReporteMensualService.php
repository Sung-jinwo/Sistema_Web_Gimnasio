<?php

namespace App\Services;

use App\Models\Alumno;
use App\Models\MembresiaAlumno;
use App\Models\User;
use Carbon\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ReporteMensualService
{
    public const ALCANCE_TODOS = 'todos';

    public const ALCANCE_VENCEN = 'vencen';

    public const ALCANCE_REGISTRADOS = 'registrados';

    public const ALCANCES = ['registrados' => 'Alumnos registrados en el periodo', 'todos' => 'Membresías con vigencia en el periodo', 'vencen' => 'Membresías que vencen en el periodo'];

    /**
     * Columnas permitidas (lista cerrada, sin datos financieros).
     */
    public const COLUMNAS = [
        'codigo' => 'Código',
        'dni' => 'DNI',
        'nombres' => 'Nombres',
        'apellidos' => 'Apellidos',
        'telefono' => 'Teléfono',
        'correo' => 'Correo',
        'sexo' => 'Sexo',
        'edad' => 'Edad',
        'fecha_registro' => 'Fecha de registro',
        'estado_alumno' => 'Estado del alumno',
        'plan' => 'Plan',
        'inicio' => 'Inicio',
        'vencimiento' => 'Vencimiento',
        'estado_membresia' => 'Estado de membresía',
    ];

    public static function columnas(): array
    {
        return self::COLUMNAS;
    }

    public static function columnasPara(string $alcance): array
    {
        return $alcance === self::ALCANCE_REGISTRADOS ? array_slice(self::COLUMNAS, 0, 10, true) : self::COLUMNAS;
    }

    /**
     * Años existentes en membresías, garantizando el año actual.
     */
    public function aniosDisponibles(): array
    {
        $driver = \Illuminate\Support\Facades\DB::connection()->getDriverName();
        $anioInicio = $driver === 'sqlite'
            ? "CAST(strftime('%Y', fecha_inicio) AS INTEGER)"
            : 'YEAR(fecha_inicio)';
        $anioFin = $driver === 'sqlite'
            ? "CAST(strftime('%Y', fecha_fin) AS INTEGER)"
            : 'YEAR(fecha_fin)';
        $anioRegistro = $driver === 'sqlite' ? "CAST(strftime('%Y', created_at) AS INTEGER)" : 'YEAR(created_at)';

        $anios = MembresiaAlumno::selectRaw("DISTINCT {$anioInicio} as anio")
            ->pluck('anio')
            ->merge(
                MembresiaAlumno::selectRaw("DISTINCT {$anioFin} as anio")->pluck('anio')
            )
            ->merge(Alumno::selectRaw("DISTINCT {$anioRegistro} as anio")->pluck('anio'))
            ->filter()
            ->map(fn ($a) => (int) $a)
            ->push((int) now()->year)
            ->unique()
            ->sortDesc()
            ->values()
            ->all();

        // Incluye los años intermedios de planes que cruzan más de un año.
        return array_reverse(range(max(2000, min($anios)), min(2100, max($anios))));
    }

    /**
     * Valida los filtros con lista cerrada de campos.
     *
     * @throws ValidationException
     */
    public function validar(array $input): array
    {
        $input['periodo'] ??= 'mes';
        $modo = $input['periodo'];
        $alcance = is_string($input['alcance'] ?? null) ? $input['alcance'] : '';
        $validator = Validator::make($input, [
            'periodo' => 'required|in:mes,anio,rango',
            'mes' => 'exclude_unless:periodo,mes|required|integer|min:1|max:12',
            'anio' => 'exclude_if:periodo,rango|required|integer|min:2000|max:2100',
            'fecha_inicio' => 'exclude_unless:periodo,rango|required|date_format:Y-m-d|after_or_equal:2000-01-01|before_or_equal:2100-12-31',
            'fecha_fin' => 'exclude_unless:periodo,rango|required|date_format:Y-m-d|after_or_equal:fecha_inicio|before_or_equal:2100-12-31',
            'alcance' => 'required|in:'.implode(',', array_keys(self::ALCANCES)),
            'columnas' => 'required|array|min:1',
            'columnas.*' => 'required|distinct|in:'.implode(',', array_keys(self::columnasPara($alcance))),
            'sede' => 'nullable|integer|exists:sedes,id_sede',
            'registrador' => 'nullable|integer|exists:users,id',
        ], [
            'mes.required' => 'Debe seleccionar el mes.',
            'anio.required' => 'Debe seleccionar el año.',
            'alcance.in' => 'Alcance no válido.',
            'columnas.required' => 'Debe seleccionar al menos una columna.',
            'columnas.min' => 'Debe seleccionar al menos una columna.',
            'columnas.*.in' => 'Columna no permitida.',
            'fecha_inicio.required' => 'Selecciona la fecha inicial.',
            'fecha_fin.required' => 'Selecciona la fecha final.',
            'fecha_fin.after_or_equal' => 'La fecha final debe ser igual o posterior a la inicial.',
        ]);

        $filtros = $validator->validate();
        if ($modo === 'rango') {
            $inicio = Carbon::parse($filtros['fecha_inicio']);
            $fin = Carbon::parse($filtros['fecha_fin']);
        } else {
            $inicio = Carbon::create((int) $filtros['anio'], $modo === 'anio' ? 1 : (int) $filtros['mes'], 1)->startOfDay();
            $fin = $modo === 'anio' ? $inicio->copy()->endOfYear() : $inicio->copy()->endOfMonth();
        }
        $filtros['fecha_inicio'] = $inicio->toDateString();
        $filtros['fecha_fin'] = $fin->toDateString();

        return $filtros;
    }

    /**
     * Query base con el alcance impuesto por el backend según el rol.
     * Una fila por membresía (las renovaciones del mismo mes generan varias filas).
     */
    public function construirQuery(User $user, array $filtros)
    {
        // Admite también los filtros mensuales de integraciones anteriores.
        if (! isset($filtros['fecha_inicio'], $filtros['fecha_fin'])) {
            $filtros = $this->validar($filtros);
        }
        $inicio = Carbon::parse($filtros['fecha_inicio'])->startOfDay();
        $fin = Carbon::parse($filtros['fecha_fin'])->endOfDay();
        $columnasAlumno = [
            'id_alumno',
            'alum_codigo',
            'alum_nombre',
            'alum_apellido',
            'fksexo',
            'fecha_nac',
            'fksede',
            'alum_numDoc',
            'alum_telefo',
            'alum_correro',
            'alum_estado',
            'fkuser',
            'created_at',
        ];

        if ($filtros['alcance'] === self::ALCANCE_REGISTRADOS) {
            $query = Alumno::query()
                ->with('sexo:id_sexo,sexo_nombre')
                ->select(array_map(fn ($columna) => 'alumno.'.$columna, $columnasAlumno))
                ->whereBetween('alumno.created_at', [$inicio, $fin]);
            if ($user->hasRole('Administrador')) {
                if (! empty($filtros['sede'])) {
                    $query->where('alumno.fksede', $filtros['sede']);
                }
                if (! empty($filtros['registrador'])) {
                    $query->where('alumno.fkuser', $filtros['registrador']);
                }
            } else {
                $query->where('alumno.fkuser', $user->id);
            }

            return $query->orderBy('alumno.created_at')->orderBy('alumno.id_alumno');
        }

        $query = MembresiaAlumno::query()
            ->select([
                'membresias_alumno.id_membresia_alumno',
                'membresias_alumno.fkalumno',
                'membresias_alumno.fkmem',
                'membresias_alumno.fecha_inicio',
                'membresias_alumno.fecha_fin',
                'membresias_alumno.estado',
            ])
            ->with([
                'alumno' => fn ($q) => $q->select(array_map(fn ($columna) => 'alumno.'.$columna, $columnasAlumno)),
                'alumno.sexo:id_sexo,sexo_nombre',
                'membresia:id_mem,mem_nombre',
            ]);

        if ($filtros['alcance'] === self::ALCANCE_VENCEN) {
            $query->where('membresias_alumno.fecha_fin', '>=', $filtros['fecha_inicio'])
                ->where('membresias_alumno.fecha_fin', '<=', $filtros['fecha_fin']);
        } else {
            // Vigente al menos un día del periodo (incluye las que cruzan los límites).
            $query->where('membresias_alumno.fecha_inicio', '<=', $filtros['fecha_fin'])
                ->where('membresias_alumno.fecha_fin', '>=', $filtros['fecha_inicio']);
        }

        if ($user->hasRole('Administrador')) {
            if (! empty($filtros['sede']) || ! empty($filtros['registrador'])) {
                $query->whereHas('alumno', function ($q) use ($filtros) {
                    if (! empty($filtros['sede'])) {
                        $q->where('alumno.fksede', $filtros['sede']);
                    }
                    if (! empty($filtros['registrador'])) {
                        $q->where('alumno.fkuser', $filtros['registrador']);
                    }
                });
            }
        } else {
            // Local y Redes: solo alumnos registrados por su propio usuario, sin excepción.
            $query->whereHas('alumno', fn ($q) => $q->where('alumno.fkuser', $user->id));
        }

        return $query->orderBy('membresias_alumno.fecha_fin')->orderBy('membresias_alumno.id_membresia_alumno');
    }

    /**
     * Mapea una membresía a una fila con exactamente las columnas pedidas.
     */
    public function mapearFila(MembresiaAlumno|Alumno $membresia, array $columnas): array
    {
        $alumno = $membresia instanceof Alumno ? $membresia : $membresia->alumno;
        $fila = [];

        foreach ($columnas as $columna) {
            $fila[$columna] = match ($columna) {
                'codigo' => $alumno?->alum_codigo ?? '-',
                'dni' => $alumno?->alum_numDoc ?? '-',
                'nombres' => $alumno?->alum_nombre ?? '-',
                'apellidos' => $alumno?->alum_apellido ?? '-',
                'telefono' => $alumno?->alum_telefo ?? '-',
                'correo' => $alumno?->alum_correro ?? '-',
                'sexo' => $alumno?->sexo?->sexo_nombre ?? '-',
                'edad' => $alumno ? $this->edad($alumno) : '-',
                'fecha_registro' => $alumno?->created_at?->format('d/m/Y') ?? '-',
                'estado_alumno' => $alumno ? ($alumno->alum_estado ? 'Activo' : 'Inactivo') : '-',
                'plan' => $membresia->membresia?->mem_nombre ?? '-',
                'inicio' => $membresia->fecha_inicio ? Carbon::parse($membresia->fecha_inicio)->format('d/m/Y') : '-',
                'vencimiento' => $membresia->fecha_fin ? Carbon::parse($membresia->fecha_fin)->format('d/m/Y') : '-',
                'estado_membresia' => $membresia->estado_formato,
                default => '-',
            };
        }

        return $fila;
    }

    public function encabezados(array $columnas): array
    {
        return array_map(fn ($c) => self::COLUMNAS[$c] ?? $c, $columnas);
    }

    private function edad($alumno): int|string
    {
        if (empty($alumno->fecha_nac)) {
            return '-';
        }

        return Carbon::parse($alumno->fecha_nac)->age;
    }
}
