<?php

namespace App\Http\Controllers;

use App\Models\Alumno;
use App\Models\Evento;
use App\Models\EventoInscripcion;
use App\Models\MetodoPago;
use App\Models\Sede;
use App\Services\CashClosingService;
use App\Services\EventoService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class EventoController extends Controller
{
    public function __construct(
        private readonly EventoService $eventoService,
        private readonly CashClosingService $cashClosingService,
    ) {}

    public function index(Request $request)
    {

        $estado = $request->input('estado', 'A'); // A, I, todos
        $verPasados = $request->boolean('ver_pasados');

        $query = Evento::with(['sede', 'creador'])
            ->withCount(['inscripciones as pagados_count' => fn ($q) => $q->where('insc_estado_pago', 'completo'),
                'inscripciones as asistieron_count' => fn ($q) => $q->where('insc_asistio', true)]);

        if ($estado === 'A' || $estado === 'I') {
            $query->where('event_estado', $estado);
        }
        if (! $verPasados) {
            $query->whereDate('event_fecha', '>=', today());
        }

        $eventos = $query->orderBy('event_fecha')->paginate(15)->appends($request->query());

        $sedes = Sede::where('sede_estado', true)->orderBy('sede_nombre')->get();
        $metodos = MetodoPago::orderBy('metod_nombre')->get();
        $eventosDisponibles = Evento::where('event_estado', 'A')
            ->whereDate('event_fecha', '>=', today())
            ->orderBy('event_fecha')
            ->get();

        return $this->renderizarVista('eventos.index', compact('eventos', 'sedes', 'metodos', 'estado', 'verPasados', 'eventosDisponibles'));
    }

    public function store(Request $request)
    {

        $request->merge(['fksede' => $request->input('fksede') ?: null]);

        $base = $request->validate([
            'event_nombre' => 'required|string|max:150',
            'event_descripcion' => 'nullable|string',
            'event_precio' => 'required|numeric|min:0',
            'event_cupo' => 'nullable|integer|min:1',
            'fksede' => 'nullable|exists:sedes,id_sede',
            'modo' => 'required|in:unico,serie',
            'event_fecha' => 'nullable|date',
            'fecha_inicio' => 'nullable|date',
            'semanas' => 'nullable|integer|min:1|max:52',
            'dias' => 'nullable|array',
            'dias.*' => 'integer|min:1|max:7',
        ]);

        $fechas = [];

        if ($base['modo'] === 'unico') {
            if (empty($base['event_fecha'])) {
                return back()->withErrors(['event_fecha' => 'Indique la fecha del evento.'])->withInput();
            }
            $fechas[] = $base['event_fecha'];
        } else {
            if (empty($base['fecha_inicio']) || empty($base['semanas']) || empty($base['dias'])) {
                return back()->withErrors(['serie' => 'Indique fecha de inicio, semanas a repetir y al menos un día.'])->withInput();
            }
            $inicio = \Carbon\Carbon::parse($base['fecha_inicio']);
            $diasSemana = array_map('intval', $base['dias']);
            $semanas = (int) $base['semanas'];
            $fin = $inicio->copy()->addWeeks($semanas)->subDay();
            $cursor = $inicio->copy();
            while ($cursor->lte($fin)) {
                $dow = $cursor->dayOfWeek === 0 ? 7 : $cursor->dayOfWeek;
                if (in_array($dow, $diasSemana, true)) {
                    $fechas[] = $cursor->format('Y-m-d');
                }
                $cursor->addDay();
            }
            if (empty($fechas)) {
                return back()->withErrors(['serie' => 'No hay fechas que coincidan con los días seleccionados.'])->withInput();
            }
        }

        $creados = 0;
        foreach ($fechas as $fecha) {
            Evento::create([
                'event_nombre' => $base['event_nombre'],
                'event_descripcion' => $base['event_descripcion'] ?? null,
                'event_fecha' => $fecha,
                'event_precio' => $base['event_precio'],
                'event_cupo' => $base['event_cupo'] ?? null,
                'fksede' => $base['fksede'] ?? null,
                'fkuser' => auth()->id(),
                'event_estado' => 'A',
            ]);
            $creados++;
        }

        $msg = $creados === 1
            ? 'Evento creado exitosamente.'
            : "{$creados} eventos creados exitosamente.";

        return back()->with('success', $msg);
    }

    public function show(Evento $evento)
    {

        $evento->load([
            'sede', 'creador',
            'inscripciones.alumno', 'inscripciones.metodo', 'inscripciones.registrador', 'inscripciones.venta.caja',
        ]);
        $evento->loadCount([
            'inscripciones as pagados_count' => fn ($q) => $q->where('insc_estado_pago', 'completo'),
            'inscripciones as asistieron_count' => fn ($q) => $q->where('insc_asistio', true),
        ]);
        $metodos = MetodoPago::orderBy('metod_nombre')->get();
        $alumnos = Alumno::where('alum_estado', true)->orderBy('alum_nombre')->get();
        $cajaAbierta = (bool) $this->cashClosingService->cajaOperativaDe(auth()->id());

        return $this->renderizarVista('eventos.show', compact('evento', 'metodos', 'alumnos', 'cajaAbierta'));
    }

    public function update(Request $request, Evento $evento)
    {
        $request->merge(['fksede' => $request->input('fksede') ?: null]);

        $data = $request->validate([
            'event_nombre' => 'required|string|max:150',
            'event_descripcion' => 'nullable|string',
            'event_fecha' => 'required|date',
            'event_precio' => 'required|numeric|min:0',
            'event_cupo' => 'nullable|integer|min:1',
            'fksede' => 'nullable|exists:sedes,id_sede',
            'event_estado' => 'nullable|in:A,I',
        ]);

        $evento->update($data);

        return back()->with('success', 'Evento actualizado exitosamente.');
    }

    public function toggle(Evento $evento)
    {
        $evento->update(['event_estado' => $evento->event_estado === 'A' ? 'I' : 'A']);

        return back()->with('success', $evento->event_estado === 'A' ? 'Evento activado.' : 'Evento desactivado.');
    }

    public function destroy(Evento $evento)
    {
        try {
            $this->eventoService->eliminarEvento($evento);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return redirect()->route('eventos.index')->with('success', 'Evento eliminado.');
    }

    public function inscribir(Request $request, Evento $evento)
    {
        if ($evento->event_estado !== 'A') {
            return back()->withErrors(['evento' => 'No se puede inscribir en un evento inactivo.'])->withInput();
        }

        $data = $request->validate([
            'fkalum' => 'nullable|exists:alumno,id_alumno',
            'insc_nombre' => 'nullable|string|max:150',
            'insc_telefono' => 'nullable|string|max:20',
            'insc_monto' => 'required|numeric|min:0',
            'insc_estado_pago' => 'required|in:completo,pendiente',
            'fkmetodo' => 'nullable|exists:metodos_pago,id_metod',
        ]);

        $this->eventoService->inscribir($evento, $data, auth()->id());

        return back()->with('success', 'Inscripción registrada.');
    }

    public function registrarPago(Request $request, EventoInscripcion $inscripcion)
    {
        $data = $request->validate([
            'monto' => ['required', 'numeric', 'min:0.01'],
            'fkmetodo' => ['required', 'exists:metodos_pago,id_metod'],
            'fecha_abono' => ['nullable', 'date', 'before_or_equal:today'],
            'num_comprobante' => ['nullable', 'string', 'max:50'],
            'observacion' => ['nullable', 'string', 'max:500'],
        ]);

        $this->eventoService->registrarPago($inscripcion, $data, auth()->id());

        return back()->with('success', 'Pago registrado. La inscripción quedó actualizada.');
    }

    public function marcarAsistencia(EventoInscripcion $inscripcion)
    {
        if ($inscripcion->cancelada) {
            throw \Illuminate\Validation\ValidationException::withMessages(['inscripcion' => 'La inscripción está cancelada.']);
        }
        app(\App\Services\GuardianService::class)->exigirAutorizacion($inscripcion->fkalum);
        $nuevo = ! (bool) $inscripcion->insc_asistio;
        $inscripcion->update([
            'insc_asistio' => $nuevo,
            'fecha_asistencia' => $nuevo ? now() : null,
        ]);

        if (request()->expectsJson()) {
            return response()->json([
                'success' => true,
                'asistio' => $nuevo,
                'message' => $nuevo ? 'Asistencia marcada.' : 'Asistencia desmarcada.',
            ]);
        }

        return back()->with('success', $nuevo ? 'Asistencia marcada.' : 'Asistencia desmarcada.');
    }

    public function eliminarInscripcion(EventoInscripcion $inscripcion)
    {
        try {
            $this->eventoService->eliminarInscripcion($inscripcion);
        } catch (ValidationException $e) {
            return back()->withErrors($e->errors());
        }

        return back()->with('success', 'Inscripción eliminada.');
    }

    public function inscribirMasivo(Request $request)
    {
        $data = $request->validate([
            'fkalum' => 'nullable|exists:alumno,id_alumno',
            'insc_nombre' => 'required|string|max:150',
            'insc_telefono' => 'nullable|string|max:20',
            'eventos' => 'required|array|min:1',
            'eventos.*' => 'exists:eventos,id_evento',
            'insc_estado_pago' => 'required|in:completo,pendiente',
            'fkmetodo' => 'nullable|exists:metodos_pago,id_metod',
        ]);

        $alumno = $data['fkalum'] ? Alumno::find($data['fkalum']) : null;
        $nombre = $alumno?->nombreCompleto ?? $data['insc_nombre'];
        $telefono = $alumno?->alum_telefo ?? ($data['insc_telefono'] ?? null);

        $creados = 0;
        $omitidos = 0;
        $errores = [];

        foreach ($data['eventos'] as $eventoId) {
            $evento = Evento::find($eventoId);
            if (! $evento || $evento->event_estado !== 'A') {
                $omitidos++;

                continue;
            }
            if ($evento->event_cupo && $evento->inscripciones()->count() >= $evento->event_cupo) {
                $omitidos++;

                continue;
            }
            if ($alumno) {
                $yaInscrito = EventoInscripcion::where('fk_evento', $evento->id_evento)
                    ->where('fkalum', $alumno->id_alumno)
                    ->exists();
                if ($yaInscrito) {
                    $omitidos++;

                    continue;
                }
            }

            try {
                $this->eventoService->inscribir($evento, [
                    'fkalum' => $alumno?->id_alumno,
                    'insc_nombre' => $nombre,
                    'insc_telefono' => $telefono,
                    'insc_monto' => $evento->event_precio,
                    'insc_estado_pago' => $data['insc_estado_pago'],
                    'fkmetodo' => $data['fkmetodo'] ?? null,
                ], auth()->id());
                $creados++;
            } catch (ValidationException $e) {
                $errores[] = $evento->event_nombre.': '.collect($e->errors())->flatten()->first();
            }
        }

        if ($creados === 0 && ! empty($errores)) {
            return back()->withErrors($errores)->withInput();
        }

        $msg = "Se inscribieron {$creados} evento(s).";
        if ($omitidos > 0) {
            $msg .= " {$omitidos} omitido(s) (ya inscrito, cupo lleno o inactivo).";
        }
        if (! empty($errores)) {
            $msg .= ' No se pudo inscribir en: '.implode(' | ', array_slice($errores, 0, 3));
        }

        return back()->with('success', $msg);
    }

    public function listaPdf(Request $request, Evento $evento)
    {
        $soloPagados = $request->boolean('solo_pagados');
        $tipo = $request->input('tipo') === 'alumnos' ? 'alumnos' : 'todos';

        $evento->load(['sede', 'inscripciones.alumno', 'inscripciones.metodo', 'inscripciones.venta']);

        $inscripciones = $evento->inscripciones
            ->when($soloPagados, fn ($coleccion) => $coleccion->where('insc_estado_pago', 'completo'))
            ->when($tipo === 'alumnos', fn ($coleccion) => $coleccion->whereNotNull('fkalum'))
            ->sortBy(fn ($inscripcion) => mb_strtolower($inscripcion->nombre_asistente))
            ->values();

        $pdf = Pdf::loadView('eventos.pdf.lista', compact('evento', 'inscripciones', 'soloPagados', 'tipo'));
        $filename = 'lista_asistencia_'.$evento->id_evento.'_'.date('Y-m-d').'.pdf';

        if ($request->boolean('preview')) {
            return response()->stream(function () use ($pdf) {
                echo $pdf->output();
            }, 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
                'X-Frame-Options' => 'SAMEORIGIN',
                'Content-Security-Policy' => "frame-ancestors 'self'",
            ]);
        }

        return response()->streamDownload(function () use ($pdf) {
            echo $pdf->output();
        }, $filename, ['Content-Type' => 'application/pdf']);
    }
}
