<?php

namespace App\Services;

use App\Models\Alumno;
use App\Models\User;

class AlumnoService
{
    public function buscarPorDni(string $dni): ?Alumno
    {
        return Alumno::where('alum_numDoc', $dni)->first();
    }

    public function buscarPorCodigo(string $codigo): ?Alumno
    {
        return Alumno::where('alum_codigo', $codigo)->first();
    }

    public function validarDniUnico(string $dni, ?int $id = null): bool
    {
        $query = Alumno::where('alum_numDoc', $dni);

        if ($id) {
            $query->where('id_alumno', '!=', $id);
        }

        return ! $query->exists();
    }

    public function validarCodigoUnico(string $codigo, ?int $id = null): bool
    {
        $query = Alumno::where('alum_codigo', $codigo);

        if ($id) {
            $query->where('id_alumno', '!=', $id);
        }

        return ! $query->exists();
    }

    public function obtenerFichaCompleta(int $alumnoId, User $usuario): array
    {
        $alumno = Alumno::with(['apoderado', 'sede'])->findOrFail($alumnoId);
        $asistencias = $alumno->asistencias()->with('sede')
            ->orderByDesc('visi_fecha')->orderByDesc('id_visi')
            ->paginate(15, ['*'], 'asistencias_page')->withQueryString()->appends(['tab' => 'asistencias'])
            ->through(fn ($asistencia) => [
                'fecha' => $asistencia->visi_fecha->format('d/m/Y'),
                'hora' => $asistencia->visi_fecha->format('H:i'),
                'sede' => $asistencia->sede->sede_nombre ?? 'N/A',
            ]);

        if (! $usuario->can('membresias.ver')) {
            $alumno->apoderado?->setVisible(['nombre', 'telefono', 'parentesco', 'autorizado']);

            return ['alumno' => $alumno, 'asistencias' => $asistencias,
                'membresias' => collect(), 'pagos' => collect(), 'vigencias' => collect()];
        }

        $membresias = $alumno->membresiasAlumno()->with('membresia')
            ->orderByDesc('fecha_inicio')->orderByDesc('id_membresia_alumno')
            ->paginate(15, ['*'], 'membresias_page')->withQueryString()->appends(['tab' => 'membresias'])
            ->through(fn ($membresiaAlumno) => [
                'id' => $membresiaAlumno->id_membresia_alumno,
                'plan' => $membresiaAlumno->membresia->mem_nombre ?? 'N/A',
                'inicio' => \Carbon\Carbon::parse($membresiaAlumno->fecha_inicio)->format('d/m/Y'),
                'vencimiento' => \Carbon\Carbon::parse($membresiaAlumno->fecha_fin)->format('d/m/Y'),
                'fecha_fin' => $membresiaAlumno->fecha_fin,
                'estado' => $membresiaAlumno->estado_formato,
                'estado_raw' => $membresiaAlumno->estado,
                'monto' => $membresiaAlumno->precio_vendido,
                'modalidad' => $membresiaAlumno->modalidad,
            ]);

        $pagos = \App\Models\Abono::whereHas('venta', fn ($query) => $query->where('fkalum', $alumnoId))
            ->with(['venta.membresiaAlumno.membresia', 'metodo'])
            ->orderByDesc('fecha_abono')->orderByDesc('id_abono')
            ->paginate(15, ['*'], 'pagos_page')->withQueryString()->appends(['tab' => 'pagos'])
            ->through(fn ($abono) => [
                'fecha' => $abono->fecha_abono,
                'concepto' => $abono->venta->tipo_venta === 'membresia'
                    ? ($abono->venta->membresiaAlumno?->membresia?->mem_nombre ?? 'Membresía')
                    : 'Venta de productos',
                'total' => $abono->monto,
                'pagado' => $abono->monto,
                'saldo' => $abono->venta->saldo,
                'estado' => $abono->venta->estado_pago,
                'metodo' => $abono->metodo->metod_nombre ?? 'N/A',
            ]);

        $vigencias = $alumno->membresiasAlumno()
            ->with(['membresia', 'congelamientos.registradoPor', 'ajustesVigencia.administrador'])
            ->orderByDesc('fecha_inicio')->orderByDesc('id_membresia_alumno')
            ->paginate(15, ['*'], 'vigencias_page')->withQueryString()->appends(['tab' => 'vigencia']);

        return compact('alumno', 'asistencias', 'membresias', 'pagos', 'vigencias');
    }

    public function obtenerAlumnosConFiltros(array $filtros, $usuario): \Illuminate\Contracts\Pagination\LengthAwarePaginator
    {
        $query = Alumno::with(['sede', 'membresiaActiva'])->visiblesPara($usuario);

        if (! empty($filtros['search'])) {
            $search = $filtros['search'];
            $query->where(function ($q) use ($search) {
                $q->where('alum_nombre', 'like', "%{$search}%")
                    ->orWhere('alum_apellido', 'like', "%{$search}%")
                    ->orWhere('alum_numDoc', 'like', "%{$search}%")
                    ->orWhere('alum_codigo', 'like', "%{$search}%");
            });
        }

        if (! empty($filtros['sede'])) {
            $query->where('fksede', $filtros['sede']);
        }

        if (isset($filtros['estado']) && $filtros['estado'] !== '') {
            $query->where('alum_estado', $filtros['estado']);
        }

        return $query->orderBy('alum_apellido')->orderBy('alum_nombre')->paginate(15)->withQueryString();
    }
}
