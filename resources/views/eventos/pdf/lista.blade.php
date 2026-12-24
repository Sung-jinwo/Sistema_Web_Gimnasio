<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Lista de asistencia - {{ $evento->event_nombre }}</title>
    <style>
        @page { margin: 14mm 12mm; }
        body { color: #1f2937; font-family: Arial, sans-serif; font-size: 10px; line-height: 1.35; }
        .header { border-bottom: 2px solid #E84B7A; padding-bottom: 10px; margin-bottom: 12px; }
        .header-table { width: 100%; border-collapse: collapse; }
        .header-table td { vertical-align: middle; }
        .logo { width: 55mm; height: auto; }
        .title { text-align: right; }
        .title h1 { color: #E84B7A; font-size: 18px; margin: 0 0 3px 0; }
        .title p { margin: 0; color: #6b7280; font-size: 10px; }
        .info-box { background-color: #fdf2f8; border-left: 4px solid #E84B7A; padding: 8px 10px; margin-bottom: 12px; }
        .info-box p { margin: 2px 0; }
        .info-box strong { color: #9d174d; }
        .summary { width: 100%; border-collapse: collapse; margin-bottom: 10px; }
        .summary td { border: 1px solid #e5e7eb; padding: 6px 8px; text-align: center; }
        .summary .label { background-color: #f9fafb; color: #6b7280; font-size: 9px; text-transform: uppercase; }
        .summary .value { font-size: 13px; font-weight: bold; }
        table.lista { width: 100%; border-collapse: collapse; }
        table.lista th { background-color: #E84B7A; color: #ffffff; font-size: 9px; text-transform: uppercase; padding: 6px 5px; border: 1px solid #E84B7A; }
        table.lista td { border: 1px solid #e5e7eb; padding: 5px; vertical-align: middle; }
        table.lista tr:nth-child(even) td { background-color: #f9fafb; }
        .center { text-align: center; }
        .right { text-align: right; }
        .badge { display: inline-block; padding: 2px 6px; border-radius: 8px; font-size: 8.5px; font-weight: bold; }
        .badge-ok { background-color: #dcfce7; color: #166534; }
        .badge-pend { background-color: #fef3c7; color: #92400e; }
        .checkbox { width: 13px; height: 13px; }
        .small { color: #6b7280; font-size: 8.5px; }
        .footer { margin-top: 16px; color: #6b7280; font-size: 8.5px; text-align: center; }
        .firmas { width: 100%; border-collapse: collapse; margin-top: 35px; }
        .firmas td { width: 50%; text-align: center; padding: 0 20px; }
        .firma-linea { border-top: 1px solid #374151; padding-top: 4px; font-size: 9px; color: #374151; }
    </style>
</head>
<body>
    <div class="header">
        <table class="header-table">
            <tr>
                <td style="width: 50%;"><img class="logo" src="{{ public_path('gym-logo.png') }}" alt="Ivonne Gym"></td>
                <td class="title" style="width: 50%;">
                    <h1>LISTA DE ASISTENCIA</h1>
                    <p>Evento / actividad</p>
                </td>
            </tr>
        </table>
    </div>

    <div class="info-box">
        <p><strong>Evento:</strong> {{ $evento->event_nombre }}</p>
        <p><strong>Fecha:</strong> {{ $evento->event_fecha->format('d/m/Y') }}
            @if($evento->sede) · <strong>Sede:</strong> {{ $evento->sede->sede_nombre }} @endif
            @if($evento->event_cupo) · <strong>Cupo:</strong> {{ $evento->event_cupo }} @endif
            · <strong>Precio:</strong> S/ {{ number_format($evento->event_precio, 2) }}
        </p>
        <p class="small">
            Filtro: {{ $soloPagados ? 'Solo pagados' : 'Todos los inscritos' }}
            · {{ $tipo === 'alumnos' ? 'Solo alumnos' : 'Alumnos y externos' }}
            · Generado: {{ now()->format('d/m/Y H:i') }}
        </p>
    </div>

    <table class="summary">
        <tr>
            <td class="label">Listados</td>
            <td class="label">Pagados</td>
            <td class="label">Pendientes</td>
            <td class="label">Asistieron</td>
        </tr>
        <tr>
            <td class="value">{{ $inscripciones->count() }}</td>
            <td class="value" style="color: #15803d;">{{ $inscripciones->where('insc_estado_pago', 'completo')->count() }}</td>
            <td class="value" style="color: #b45309;">{{ $inscripciones->where('insc_estado_pago', 'pendiente')->count() }}</td>
            <td class="value" style="color: #1d4ed8;">{{ $inscripciones->where('insc_asistio', true)->count() }}</td>
        </tr>
    </table>

    <table class="lista">
        <thead>
            <tr>
                <th style="width: 5%;">N°</th>
                <th style="width: 30%; text-align: left;">Asistente</th>
                <th style="width: 12%;">DNI</th>
                <th style="width: 14%;">Teléfono</th>
                <th style="width: 9%;">Monto</th>
                <th style="width: 16%;">Estado de pago</th>
                <th style="width: 14%;">Asistencia</th>
            </tr>
        </thead>
        <tbody>
            @forelse($inscripciones as $inscripcion)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>
                        {{ $inscripcion->nombre_asistente }}
                        <span class="small">({{ $inscripcion->fkalum ? 'Alumno' : 'Externo' }})</span>
                    </td>
                    <td class="center">{{ $inscripcion->alumno->alum_numDoc ?? '-' }}</td>
                    <td class="center">{{ $inscripcion->insc_telefono ?? $inscripcion->alumno->alum_telefo ?? '-' }}</td>
                    <td class="right">S/ {{ number_format($inscripcion->insc_monto, 2) }}</td>
                    <td class="center">
                        @if($inscripcion->insc_estado_pago === 'completo')
                            <span class="badge badge-ok">PAGADO</span>
                        @else
                            <span class="badge badge-pend">PENDIENTE</span>
                            @if($inscripcion->saldo_pendiente > 0)
                                <div class="small">Saldo: S/ {{ number_format($inscripcion->saldo_pendiente, 2) }}</div>
                            @endif
                        @endif
                    </td>
                    <td class="center">
                        <img class="checkbox" src="{{ public_path('gym-checkbox-'.($inscripcion->insc_asistio ? 'checked' : 'empty').'.png') }}" alt="{{ $inscripcion->insc_asistio ? 'Asistió' : 'No asistió' }}">
                    </td>
                </tr>
            @empty
                <tr>
                    <td colspan="7" class="center" style="padding: 14px; color: #6b7280;">No hay inscripciones para los filtros seleccionados.</td>
                </tr>
            @endforelse
        </tbody>
    </table>

    <table class="firmas">
        <tr>
            <td><div class="firma-linea">Responsable del evento</div></td>
            <td><div class="firma-linea">Administración / Recepción</div></td>
        </tr>
    </table>

    <div class="footer">
        Documento generado por SIGG · Sistema Integral de Gestión para Gimnasios
    </div>
</body>
</html>
