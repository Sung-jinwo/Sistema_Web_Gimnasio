<?php

namespace App\Http\Controllers;

use App\Http\Requests\MembresiaRequest;
use App\Models\Alumno;
use App\Models\Membresia;
use App\Models\MembresiaAlumno;
use App\Services\AuditService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class MembresiaController extends Controller
{
    public function index(Request $request)
    {
        $this->authorize('viewAny', Membresia::class);

        $query = Membresia::query();

        if ($request->has('mem_categoria') && $request->mem_categoria) {
            $query->where('mem_categoria', $request->mem_categoria);
        }

        if ($request->has('estado') && $request->estado !== '') {
            $query->where('estado', $request->estado);
        }

        $membresias = $query->orderByDesc('updated_at')->paginate(10)->withQueryString();

        if ($request->expectsJson()) {
            return response()->json($membresias);
        }

        return $this->renderizarVista('membresias.index', compact('membresias'));
    }

    public function store(MembresiaRequest $request)
    {
        $this->authorize('create', Membresia::class);

        $data = $request->validated();
        $data['comision'] = $data['comision'] ?? 0;
        $data['modalidad'] = $data['modalidad'] ?? 'por_meses';
        $data['estado'] = $data['estado'] ?? 'A';

        $membresia = Membresia::create($data);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Membresía creada exitosamente',
                'membresia' => $membresia,
            ], 201);
        }

        return redirect()->route('membresias.index')
            ->with('success', 'Membresía creada exitosamente');
    }

    public function edit($id)
    {
        $membresia = Membresia::findOrFail($id);
        $this->authorize('update', $membresia);

        if (request()->expectsJson()) {
            return response()->json($membresia);
        }

        return redirect()->route('membresias.index');
    }

    public function update(MembresiaRequest $request, $id)
    {
        $membresia = Membresia::findOrFail($id);
        $this->authorize('update', $membresia);
        $data = $request->validated();

        $membresia->update($data);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Membresía actualizada exitosamente',
                'membresia' => $membresia->fresh(),
            ]);
        }

        return redirect()->route('membresias.index')
            ->with('success', 'Membresía actualizada exitosamente');
    }

    public function destroy(Request $request, $id)
    {
        $membresia = Membresia::findOrFail($id);
        $this->authorize('delete', $membresia);
        $membresia->estado = $membresia->estado === 'A' ? 'I' : 'A';
        $membresia->save();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => $membresia->estado === 'A' ? 'Membresía activada exitosamente' : 'Membresía desactivada exitosamente',
            ]);
        }

        return redirect()->route('membresias.index')
            ->with('success', $membresia->estado === 'A' ? 'Membresía activada exitosamente' : 'Membresía desactivada exitosamente');
    }

    public function historial($alumnoId)
    {
        $alumno = Alumno::findOrFail($alumnoId);
        $this->authorize('view', $alumno);

        $membresias = MembresiaAlumno::with('membresia')
            ->where('fkalumno', $alumnoId)
            ->orderByDesc('fecha_inicio')
            ->paginate(10)->withQueryString();

        if (request()->expectsJson()) {
            return response()->json($membresias);
        }

        return view('membresias.historial', compact('alumno', 'membresias'));
    }

    public function transferir(Request $request, Alumno $alumno, MembresiaAlumno $membresiaAlumno)
    {
        $this->authorize('update', $alumno);

        $data = $request->validate([
            'alumno_destino_id' => 'required|exists:alumno,id_alumno',
        ]);

        if ($membresiaAlumno->fkalumno !== $alumno->id_alumno) {
            abort(404);
        }

        if ($membresiaAlumno->estado !== 'activa' || $membresiaAlumno->fecha_fin < now()->format('Y-m-d')) {
            return redirect()->route('alumnos.show', $alumno->id_alumno)
                ->with('error', 'Solo se pueden transferir membresías activas con días restantes.');
        }

        $destino = Alumno::findOrFail($data['alumno_destino_id']);

        if ($destino->id_alumno === $alumno->id_alumno) {
            return redirect()->route('alumnos.show', $alumno->id_alumno)
                ->with('error', 'El alumno destino no puede ser el mismo.');
        }

        DB::transaction(function () use ($destino, $membresiaAlumno) {
            app(\App\Services\GuardianService::class)->exigirAutorizacion($destino->id_alumno);
            $anteriores = $membresiaAlumno->toArray();

            $membresiaAlumno->update(['estado' => 'cancelada']);

            $nueva = MembresiaAlumno::create([
                'fkalumno' => $destino->id_alumno,
                'fkmem' => $membresiaAlumno->fkmem,
                'fecha_inicio' => today(),
                'fecha_fin' => $membresiaAlumno->fecha_fin,
                'precio_vendido' => 0,
                'comision_aplicada' => 0,
                'modalidad' => $membresiaAlumno->modalidad,
                'estado' => 'activa',
            ]);

            $auditService = app(AuditService::class);
            $auditService->registrarEdicion('membresia_alumno', 'MembresiaAlumno', $membresiaAlumno->id_membresia_alumno, $anteriores, $membresiaAlumno->fresh()->toArray());
            $auditService->registrarCreacion('membresia_alumno', 'MembresiaAlumno', $nueva->id_membresia_alumno, $nueva->toArray());
        });

        return redirect()->route('alumnos.show', $alumno->id_alumno)
            ->with('success', 'Membresía transferida exitosamente.');
    }
}
