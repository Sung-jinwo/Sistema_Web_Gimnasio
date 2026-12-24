<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Services\AuditService;
use App\Services\GuardianService;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class GuardianController extends Controller
{
    public function authorizeGuardian(Request $request, Alumno $alumno)
    {
        $this->authorize('update', $alumno);
        $request->validate([
            'documento_firmado' => 'required_without:documentos_firmados|prohibits:documentos_firmados|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'documentos_firmados' => 'required_without:documento_firmado|array|min:1|max:10',
            'documentos_firmados.*' => 'required|file|mimes:pdf,jpg,jpeg,png|max:5120',
            'confirmar' => 'accepted',
        ], [
            'documentos_firmados.required_without' => 'Selecciona las fotos o el PDF del documento firmado.',
            'documentos_firmados.max' => 'Puedes subir hasta 10 archivos por autorización.',
            'documentos_firmados.*.mimes' => 'Cada archivo debe ser una foto JPG/PNG o un PDF.',
            'documentos_firmados.*.max' => 'Cada archivo puede pesar hasta 5 MB.',
        ]);
        $archivos = $request->file('documentos_firmados') ?? [$request->file('documento_firmado')];
        if (array_sum(array_map(fn ($archivo) => $archivo->getSize(), $archivos)) > 20 * 1024 * 1024) {
            throw ValidationException::withMessages(['documentos_firmados' => 'El conjunto de archivos no puede superar 20 MB.']);
        }
        $paths = [];
        try {
            foreach ($archivos as $archivo) {
                $path = $archivo->store('autorizaciones', 'local');
                if (! $path) {
                    abort(500, 'No se pudo guardar uno de los archivos.');
                }
                $paths[] = $path;
            }
            DB::transaction(function () use ($alumno, $paths) {
                $alumno = Alumno::lockForUpdate()->findOrFail($alumno->id_alumno);
                if (! app(GuardianService::class)->esMenor($alumno) || ! $alumno->apoderado) {
                    throw ValidationException::withMessages(['apoderado' => 'Registra primero los datos del apoderado del menor.']);
                }
                $p = $alumno->apoderado;
                $antes = $p->toArray();
                // Cada autorización conserva su propia evidencia y datos del firmante.
                $nuevo = $p->replicate();
                $nuevo->identidad_autorizada = app(GuardianService::class)->identidad($alumno);
                $nuevo->fill(['autorizado' => true, 'evidencia' => $paths[0], 'evidencias' => $paths, 'version' => 'autorizacion-menor-v1', 'nacimiento_autorizado' => Carbon::parse($alumno->fecha_nac)->toDateString(), 'autorizado_at' => now(), 'verificado_por' => auth()->id(), 'revocado_at' => null, 'motivo_revocacion' => null]);
                $nuevo->save();
                if (\Illuminate\Support\Facades\Schema::hasTable('apoderado_documentos')) {
                    foreach ($paths as $indice => $path) {
                        $nuevo->documentos()->create(['orden' => $indice + 1, 'ruta' => $path]);
                    }
                }
                app(AuditService::class)->registrarEdicion('alumnos', 'ApoderadoAlumno', $nuevo->id_apoderado, $antes, $nuevo->toArray());
            });
        } catch (\Throwable $e) {
            Storage::disk('local')->delete($paths);
            throw $e;
        }

        return back()->with('success', 'Autorización del apoderado verificada. Ya se pueden contratar servicios para el menor.');
    }

    public function revoke(Request $request, Alumno $alumno)
    {
        $this->authorize('update', $alumno);
        $data = $request->validate(['motivo' => 'required|string|max:500']);
        DB::transaction(function () use ($alumno, $data) {
            $alumno = Alumno::lockForUpdate()->findOrFail($alumno->id_alumno);
            $p = $alumno->apoderado;
            abort_unless($p, 404);
            $antes = $p->toArray();
            $p->update(['autorizado' => false, 'revocado_at' => now(), 'motivo_revocacion' => $data['motivo']]);
            app(AuditService::class)->registrarEdicion('alumnos', 'ApoderadoAlumno', $p->id_apoderado, $antes, $p->fresh()->toArray());
        });

        return back()->with('success', 'Autorización revocada. Se bloquean nuevos cobros y el ingreso. Si corresponde, solicita la cancelación y devolución de la venta.');
    }

    public function document(Request $request, Alumno $alumno)
    {
        $this->authorize('update', $alumno);
        $data = $request->validate(['hoja' => 'sometimes|integer|min:1']);
        $paths = $alumno->apoderado?->archivosFirmados() ?? [];
        $path = $paths[($data['hoja'] ?? 1) - 1] ?? null;
        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, null, [
            'Cache-Control' => 'private, no-store',
            'X-Content-Type-Options' => 'nosniff',
        ], $request->boolean('descargar') ? 'attachment' : 'inline');
    }
}
