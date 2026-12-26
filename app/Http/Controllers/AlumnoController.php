<?php

namespace App\Http\Controllers;

use App\Http\Requests\AlumnoRequest;
use App\Models\Alumno;
use App\Models\Sede;
use App\Models\Sexo;
use App\Services\AlumnoService;
use App\Services\AuditService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;

class AlumnoController extends Controller
{
    protected AlumnoService $alumnoService;

    protected AuditService $auditService;

    public function __construct(AlumnoService $alumnoService, AuditService $auditService)
    {
        $this->alumnoService = $alumnoService;
        $this->auditService = $auditService;
    }

    public function index(Request $request)
    {
        $this->authorize('viewAny', Alumno::class);

        $filtros = [
            'search' => $request->input('search'),
            'sede' => $request->input('sede'),
            'estado' => $request->input('estado'),
        ];

        $alumnos = $this->alumnoService->obtenerAlumnosConFiltros($filtros, auth()->user());
        $sedes = Sede::accesiblesPara($request->user())->where('sede_estado', true)->orderBy('sede_nombre')->get();
        $sexos = Sexo::orderBy('sexo_nombre')->get();
        $reporteColumnas = \App\Services\ReporteMensualService::columnas();
        $reporteAnios = app(\App\Services\ReporteMensualService::class)->aniosDisponibles();
        $registradores = auth()->user()->hasRole('Administrador') ? \App\Models\User::where('estado', true)->orderBy('name')->get(['id', 'name']) : collect();

        if ($request->expectsJson()) {
            return response()->json($alumnos);
        }

        return $this->renderizarVista('alumnos.index', compact('alumnos', 'sedes', 'sexos', 'reporteColumnas', 'reporteAnios', 'registradores'));
    }

    public function store(AlumnoRequest $request)
    {
        $this->authorize('create', Alumno::class);

        $validatedData = $request->validated();
        $validatedData['fkuser'] = auth()->id();
        $validatedData['alum_estado'] = true;

        $alumno = \Illuminate\Support\Facades\DB::transaction(function () use ($validatedData) {
            $guardian = app(\App\Services\GuardianService::class);
            $alumno = Alumno::create($guardian->datosAlumno($validatedData));
            $guardian->guardar($alumno, $validatedData);

            return $alumno;
        });

        $this->auditService->registrarCreacion(
            'alumnos',
            'Alumno',
            $alumno->id_alumno,
            $alumno->toArray()
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Alumno creado exitosamente',
                'alumno' => $alumno,
                'siguiente_url' => app(\App\Services\GuardianService::class)->esMenor($alumno) ? route('alumnos.show', $alumno).'#apoderado' : null,
            ], 201);
        }

        return redirect()->to(app(\App\Services\GuardianService::class)->esMenor($alumno) ? route('alumnos.show', $alumno).'#apoderado' : route('alumnos.index'))
            ->with('success', 'Alumno creado exitosamente');
    }

    public function show($id)
    {
        $alumno = Alumno::with('apoderado')->findOrFail($id);
        $this->authorize('view', $alumno);

        $ficha = $this->alumnoService->obtenerFichaCompleta($id, request()->user());

        if (request()->expectsJson()) {
            return response()->json(request()->user()->can('membresias.ver')
                ? $ficha
                : ['alumno' => $ficha['alumno'], 'asistencias' => $ficha['asistencias']]);
        }

        if (request()->user()->can('update', $alumno)) {
            $ficha['sedes'] = Sede::accesiblesPara(request()->user())->where('sede_estado', true)->orderBy('sede_nombre')->get();
            $ficha['sexos'] = Sexo::orderBy('sexo_nombre')->get();
        }

        $ficha['alumnosTransferencia'] = collect();

        return $this->renderizarVista('alumnos.show', $ficha);
    }

    public function candidatosTransferencia(Request $request, Alumno $alumno)
    {
        abort_unless($request->user()->hasRole('Administrador'), 403);
        $this->authorize('view', $alumno);
        $datos = $request->validate(['q' => ['required', 'string', 'min:2', 'max:100']]);
        $busqueda = $datos['q'];
        $alumnos = Alumno::where('alum_estado', true)->whereKeyNot($alumno->getKey())
            ->where(function ($query) use ($busqueda) {
                $query->where('alum_nombre', 'like', "%{$busqueda}%")
                    ->orWhere('alum_apellido', 'like', "%{$busqueda}%")
                    ->orWhere('alum_numDoc', 'like', "%{$busqueda}%");
            })->orderBy('alum_apellido')->orderBy('id_alumno')
            ->limit(20)->get(['id_alumno', 'alum_nombre', 'alum_apellido', 'alum_numDoc']);

        return response()->json($alumnos);
    }

    public function edit($id)
    {
        $alumno = Alumno::with('apoderado')->findOrFail($id);
        $this->authorize('update', $alumno);

        if (request()->expectsJson()) {
            return response()->json($alumno);
        }

        return redirect()->route('alumnos.show', [
            'alumno' => $alumno->id_alumno,
            'editar' => 1,
        ]);
    }

    public function update(AlumnoRequest $request, $id)
    {
        $alumno = Alumno::findOrFail($id);
        $this->authorize('update', $alumno);

        $valoresAntiguos = $alumno->toArray();

        $validatedData = $request->validated();

        if (! isset($validatedData['fkuser'])) {
            $validatedData['fkuser'] = $alumno->fkuser ?? auth()->id();
        }

        if ($request->exists('alum_estado')) {
            $validatedData['alum_estado'] = $request->boolean('alum_estado');
        }

        \Illuminate\Support\Facades\DB::transaction(function () use ($alumno, $validatedData) {
            $alumno = Alumno::lockForUpdate()->findOrFail($alumno->id_alumno);
            $guardian = app(\App\Services\GuardianService::class);
            $alumno->update($guardian->datosAlumno($validatedData));
            $guardian->guardar($alumno, $validatedData);
        });

        $this->auditService->registrarEdicion(
            'alumnos',
            'Alumno',
            $alumno->id_alumno,
            $valoresAntiguos,
            $alumno->fresh()->toArray()
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Alumno actualizado exitosamente',
                'alumno' => $alumno->fresh('apoderado'),
            ]);
        }

        return redirect()->route('alumnos.index')
            ->with('success', 'Alumno actualizado exitosamente');
    }

    public function destroy(Request $request, $id)
    {
        $alumno = Alumno::findOrFail($id);
        $this->authorize('delete', $alumno);

        $valoresAntiguos = $alumno->toArray();

        $this->auditService->registrarEliminacion(
            'alumnos',
            'Alumno',
            $alumno->id_alumno,
            $valoresAntiguos
        );

        $alumno->delete();

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'message' => 'Alumno eliminado exitosamente',
            ]);
        }

        return redirect()->route('alumnos.index')
            ->with('success', 'Alumno eliminado exitosamente');
    }

    public function boleta(Alumno $alumno)
    {
        $this->authorize('view', $alumno);
        $alumno->load('sede', 'padres', 'membresiasAlumno.membresia', 'membresiasAlumno.venta.metodo');

        $pdf = Pdf::loadView('alumnos.pdf.boleta', compact('alumno'));

        if (request()->boolean('preview')) {
            return response()->stream(function () use ($pdf) {
                echo $pdf->output();
            }, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="boleta_'.$alumno->id_alumno.'.pdf"',
                'X-Frame-Options' => 'SAMEORIGIN',
                'Content-Security-Policy' => "frame-ancestors 'self'",
            ]);
        }

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'boleta_'.$alumno->id_alumno.'.pdf', ['Content-Type' => 'application/pdf']);
    }

    public function contrato(Alumno $alumno)
    {
        $this->authorize('view', $alumno);
        $alumno->load('sede', 'padres', 'membresiasAlumno.membresia', 'membresiasAlumno.venta.metodo');

        $pdf = Pdf::loadView('alumnos.pdf.contrato', compact('alumno'));

        if (request()->boolean('preview')) {
            return response()->stream(function () use ($pdf) {
                echo $pdf->output();
            }, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="contrato_'.$alumno->id_alumno.'.pdf"',
                'X-Frame-Options' => 'SAMEORIGIN',
                'Content-Security-Policy' => "frame-ancestors 'self'",
            ]);
        }

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, 'contrato_'.$alumno->id_alumno.'.pdf', ['Content-Type' => 'application/pdf']);
    }
}
