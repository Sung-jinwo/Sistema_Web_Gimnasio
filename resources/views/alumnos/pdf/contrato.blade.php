<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Contrato de membresía</title>
    <style>
        @page { size: letter; margin: 23.28mm 6.35mm 4.94mm; }
        body { color: #111; font-family: Arial, sans-serif; font-size: 8pt; line-height: 1.28; }
        p { margin: 0 0 1.2mm; }
        .contract-title { font-size: 12pt; font-weight: bold; margin: 0 0 3mm; text-align: center; text-decoration: underline; }
        .section-heading { margin: 1.5mm 0 1mm; }
        .section-heading span { background: #000; color: #fff; font-weight: bold; padding: 0 1mm; }
        .field { text-decoration: underline; }
        .check { height: 8px; vertical-align: -1px; width: 8px; }
        .separator { border-top: 1px solid #222; margin: 2mm auto; width: 127mm; }
        .intro { margin: 2mm 0; text-align: justify; }
        .clause { margin: 0 0 1.5mm; text-align: justify; }
        .contract-logo-wrap { margin-bottom: 2mm; text-align: center; }
        .contract-logo { display: inline-block; height: auto; width: 40mm; }
        .signature-area { page-break-inside: avoid; margin-top: 10mm; }
        .signatures { border-collapse: separate; border-spacing: 12mm 0; margin: 0 auto; table-layout: fixed; width: 140mm; }
        .signatures td { text-align: center; vertical-align: top; width: 64mm; }
        .signature-line { border-bottom: 1px solid #111; height: 18mm; }
        .signature-label { margin-top: 2mm; text-align: center; }
    </style>
</head>
<body>
    @php($m = $alumno->membresiasAlumno->sortByDesc('fecha_inicio')->first())
    @php($venta = $m?->venta)
    @php($nombrePlan = $m?->membresia?->mem_nombre ?? '')
    @php($planNormalizado = mb_strtolower($nombrePlan))
    @php($tipoPlan = preg_match('/\b1\s*mes\b|mensual/', $planNormalizado) ? '1 mes' : (preg_match('/\b3\s*mes(?:es)?\b|trimestral/', $planNormalizado) ? '3 meses' : (preg_match('/\b6\s*mes(?:es)?\b|semestral/', $planNormalizado) ? '6 meses' : (preg_match('/\b1\s*a(?:ñ|n)o\b|anual/', $planNormalizado) ? '1 año' : 'otros'))))
    @php($metodoNormalizado = mb_strtolower($venta?->metodo?->metod_nombre ?? ''))
    @php($metodoSeleccionado = str_contains($metodoNormalizado, 'yape') ? 'yape' : (str_contains($metodoNormalizado, 'tarj') ? 'tarjeta' : (str_contains($metodoNormalizado, 'efect') ? 'efectivo' : 'otros')))
    @php($tipoDocumento = mb_strtoupper($alumno->alum_documento ?? ''))
    @php($montoAcordado = $venta?->venta_total ?? $m?->precio_vendido ?? 0)
    @php($montoPagado = $venta?->monto_pagado ?? $montoAcordado)
    @php($saldoPendiente = $venta?->saldo ?? 0)
    @php($fechaCancelacion = $venta?->pagada_at?->format('d/m/Y') ?? $venta?->venta_fecha?->format('d/m/Y') ?? now()->format('d/m/Y'))
    @php($fechaLimite = $venta?->fecha_acordada ? \Carbon\Carbon::parse($venta->fecha_acordada)->format('d/m/Y') : ($m?->fecha_fin ? \Carbon\Carbon::parse($m->fecha_fin)->format('d/m/Y') : '-'))
    @php($casillaVacia = public_path('gym-checkbox-empty.png'))
    @php($casillaMarcada = public_path('gym-checkbox-checked.png'))

    <div class="contract-logo-wrap"><img class="contract-logo" src="{{ public_path('gym-logo.png') }}" alt="Ivonne Gym"></div>
    <h1 class="contract-title">ACUERDO DE PRESTACION DE SERVICIOS</h1>

    <p class="section-heading"><span>INFORMACION DEL CLIENTE</span></p>
    <p>Nombres y Apellidos: <span class="field">{{ $alumno->nombreCompleto }}</span></p>
    <p>
        DNI <img class="check" src="{{ str_contains($tipoDocumento, 'DNI') && !str_contains($tipoDocumento, 'DNIE') ? $casillaMarcada : $casillaVacia }}">
        DNIE <img class="check" src="{{ str_contains($tipoDocumento, 'DNIE') ? $casillaMarcada : $casillaVacia }}">
        PASS <img class="check" src="{{ str_contains($tipoDocumento, 'PASS') || str_contains($tipoDocumento, 'PASAPORTE') ? $casillaMarcada : $casillaVacia }}">
        CE <img class="check" src="{{ str_contains($tipoDocumento, 'CE') || str_contains($tipoDocumento, 'EXTRANJER') ? $casillaMarcada : $casillaVacia }}">
        : <span class="field">{{ $alumno->alum_numDoc }}</span>
    </p>
    <p>
        Fecha de Nac: <span class="field">{{ $alumno->fecha_nac ? \Carbon\Carbon::parse($alumno->fecha_nac)->format('d/m/Y') : '' }}</span>
        &nbsp; Dirección: <span class="field">{{ $alumno->alum_direccion ?? '' }}</span>
        &nbsp; Celular: <span class="field">{{ $alumno->alum_telefo ?? '' }}</span>
        &nbsp; Email: <span class="field">{{ $alumno->alum_correro ?? '' }}</span>
    </p>
    <p>
        Plan:
        <img class="check" src="{{ $tipoPlan === '1 mes' ? $casillaMarcada : $casillaVacia }}"> 1 mes
        <img class="check" src="{{ $tipoPlan === '3 meses' ? $casillaMarcada : $casillaVacia }}"> 3 meses
        <img class="check" src="{{ $tipoPlan === '6 meses' ? $casillaMarcada : $casillaVacia }}"> 6 meses
        <img class="check" src="{{ $tipoPlan === '1 año' ? $casillaMarcada : $casillaVacia }}"> 1 año
        <img class="check" src="{{ $tipoPlan === 'otros' ? $casillaMarcada : $casillaVacia }}"> otros
        &nbsp; <span class="field">{{ $nombrePlan ?: '-' }}</span>
        &nbsp; Fecha de inicio del contrato del plan:
        <span class="field">{{ $m?->fecha_inicio ? \Carbon\Carbon::parse($m->fecha_inicio)->format('d/m/Y') : '' }}</span>
        hasta el <span class="field">{{ $m?->fecha_fin ? \Carbon\Carbon::parse($m->fecha_fin)->format('d/m/Y') : '' }}</span>
    </p>

    <p class="section-heading"><span>¿PADECE DE ALGUNA ENFERMEDAD QUE PONGA EN RIESGO SU SALUD?</span></p>
    <p>________________________________________________________________________________________________________________</p>

    <p class="section-heading"><span>CONTACTO DE EMERGENCIA</span></p>
    <p>Celular: <span class="field">{{ $alumno->padres->first()?->padre_telefono ?? '' }}</span></p>

    <div class="separator"></div>
    <p>
        Cantidad acordada &nbsp; S/ <span class="field">{{ number_format($montoAcordado, 2) }}</span>
        &nbsp; <img class="check" src="{{ $metodoSeleccionado === 'yape' ? $casillaMarcada : $casillaVacia }}"> yape
        &nbsp; <img class="check" src="{{ $metodoSeleccionado === 'tarjeta' ? $casillaMarcada : $casillaVacia }}"> tarjeta
        &nbsp; <img class="check" src="{{ $metodoSeleccionado === 'efectivo' ? $casillaMarcada : $casillaVacia }}"> efectivo
        &nbsp; <img class="check" src="{{ $metodoSeleccionado === 'otros' ? $casillaMarcada : $casillaVacia }}"> otros
    </p>
    <p>
        Cantidad pagada S/ <span class="field">{{ number_format($montoPagado, 2) }}</span>
        &nbsp; Fecha de cancelación <span class="field">{{ $fechaCancelacion }}</span>
        &nbsp; Cantidad pendiente S/ <span class="field">{{ number_format($saldoPendiente, 2) }}</span>
        &nbsp; Fecha de Limite de cancelación <span class="field">{{ $fechaLimite }}</span>
    </p>

    <p class="intro">
        A quien en adelante se le denominará "EL CLIENTE", hemos celebrado el presente contrato de prestación de servicios (en adelante, el "CONTRATO") que se regirá por los siguientes términos y condiciones:
    </p>

    <p class="section-heading"><span>CLAUSULAS:</span></p>
    <div>
        <p class="clause"><strong>Primera.</strong> - IVONNE GYM, pondrá a disposición de los clientes las instalaciones, adecuándose plenamente al tipo de membresía elegida y al reglamento interno de esta institución deportiva, asimismo recibirá la asesoría de un plan de ejercicios diseñado por un entrenador.</p>
        <p class="clause"><strong>Segunda.</strong> - El derecho de membresía es intransferible, solo es para el uso del cliente que solicita el servicio.</p>
        <p class="clause"><strong>Tercera.</strong> - El cliente permitirá y cederá el uso de sus datos para la formación de un expediente, el cual se mantendrá en confidencialidad. A su vez el usuario permite ser fotografiado o grabado dentro de las instalaciones de IVONNE GYM, para "solo" uso de publicidad en las distintas plataformas o redes sociales.</p>
        <p class="clause"><strong>Cuarta.</strong> - El cliente acepta plenamente al leer y firmar este contrato que IVONNE GYM, NO REEMBOLSARÁ cuotas de inscripción ya pagadas en el plan mensual, trimestral, semestral, anual entre otros.</p>
        <p class="clause"><strong>Quinta.</strong> - El cliente tendrá que respetar los horarios de atención y de clases grupales, los mismos que podrán ser cambiados a discreción del gimnasio, tendrá que seguir las instrucciones dadas por los trabajadores del gimnasio. Seguirá las normas implementadas por el gimnasio en las diferentes áreas.</p>
        <p class="clause"><strong>Sexta.</strong> - El cliente puede realizar transferencia de los días que le quedan de plan, antes de 30 días de terminado este contrato; puede ser a otro cliente sumándole al tiempo actual o a uno cliente, entregando el tiempo respectivo. El importe de traspaso es de S/50.00 soles. No se admite congelamiento de planes.</p>
        <p class="clause"><strong>Séptima.</strong> - las pertenencias de cada cliente son responsabilidad de si mismos, por esta razón, el gimnasio no se hace responsable por ninguna perdida de objetos personales. Se recomienda no traer objetos de valor a los clientes. La responsabilidad de lo dejado en los lockers es del cliente; el uso de lockers disponibles es diario, al terminar cada día, se abrirán y se guardarán las pertenencias encontradas durante dos semanas, de no ser reclamadas previa acreditación de propiedad serán obsequiadas a una entidad de beneficiencia.</p>
        <p class="clause"><strong>Octava.</strong> - Está prohibido hacer uso de las instalaciones con ropa que no sea deportiva como: jeans, short drill o cualquier otro material que pueda deteriorar el tapiz de las máquinas, entrenar sin polo o prenda que haga sus veces. Se debe entrenar con ropa deportiva adecuada a la práctica de los ejercicios, así mismo se prohíbe entrenar con anillos, collares, pulseras que puedan dañar las máquinas y/o instalaciones del gimnasio.</p>
        <p class="clause"><strong>Novena.</strong> - Está prohibida la comercialización de cualquier producto dentro de las instalaciones; utilizar dentro del gimnasio sustancias que atenten contra la buena salud o ingresar en estado de embriaguez o bajo el efecto de sustancias alucinógenas.</p>
        <p class="clause"><strong>Décimo.</strong> - Durante el entrenamiento se prohíbe portar artículos, celular u otros objetos que puedan atentar la integridad física y mental de los alumnos.</p>
        <p class="clause"><strong>Décimo primero.</strong> - Está prohibido el ingreso a las instalaciones y hacer uso de los servicios portando armas de fuego, explosivos y/o instrumentos punzocortantes. Décimo segundo. - cualquier comportamiento que note irrespeto e intolerancia entre los alumnos o contra los empleados, será evaluado y sancionado por la administración, quien a su vez definirá la sanción a imponer. Las sanciones pueden ser las siguientes: 15 días menos de su membresía, 1 mes menos de su membresía, expulsión del gimnasio y pérdida de la connotación de alumno. Se precisa que las sanciones a imponer quedan a criterio de la administración del gimnasio.</p>
        <p class="clause"><strong>Décimo tercero.</strong> - De no cancelar el saldo en la fecha estipulada automáticamente el sistema tomará el importe cancelado por el cliente en la membresía regular más cercana.</p>
        <p class="clause"><strong>Décimo cuarto.</strong> - Los alumnos que deseen solicitar un Entrenador personalizado, se le informa que está totalmente prohibido este servicio, solamente Ivonne Rodríguez brinda entrenamiento personalizado.</p>
        <p class="clause"><strong>Décimo quinto.</strong> - La fecha de inicio o termino de la membresía deberán ser respetados estrictamente según lo estipulado en el contrato.</p>
        <p class="clause"><strong>Décimo sexto.</strong> - Las clases grupales empezaran con un mínimo de 10 alumnos, el alumno deberá respetar las ubicaciones y las indicaciones del instructor y asesor de sede.</p>
        <p class="clause"><strong>Décimo séptimo.</strong> - La inscripción de los alumnos a las clases grupales será 30 minutos antes, es personal y presencial (no es válido inscribir a otra persona ni tampoco hacerlo de manera virtual). De no cumplir con las normas y después de haber recibido 3 llamadas de atención al cliente, se le descontará 15 días de su membresía.</p>
        <p class="clause"><strong>Décimo octavo.</strong> - Por seguridad, se prohíbe el ingreso de niños u otros acompañantes dentro de las instalaciones.</p>
        <p class="clause"><strong>Décimo noveno.</strong> - Cualquier daño y/o avería causada por el alumno en las instalaciones o equipos del gimnasio será responsabilidad del cliente y deberá hacerse cargo del costo que implique la reposición o reparación del daño causado, de lo contrario se suspenderá su membresía.</p>
        <p class="clause"><strong>Vigésimo.</strong> - el gimnasio no se responsabiliza por cualquier tipo de lesión, accidente u incidente que se suscite dentro de las instalaciones, quedando en potestad del usuario su propio cuidado. Ante cualquier acontecimiento no estipulado en el presente contrato, el alumno queda sujeto a lo decidido por la administración del gimnasio.</p>
        <p class="clause"><strong>Vigésimo primero.</strong> - La recesión de este contrato se causará por incumplimiento de cualquiera de las clausulas establecidas o por fallas graves del reglamento.</p>
        <p class="clause"><strong>Vigésimo segundo.</strong> - Debe solicitar a la brevedad posible la copia de su contrato y su carnet en el área de recepción, de lo contrario se restringe la entrada al gimnasio hasta no cumplir con dicha cláusula.</p>
        <p class="clause">El presente contrato inicia en el momento que se acepta las clausulas anteriormente expuestas, el día {{ now()->format('d') }} de {{ now()->locale('es')->translatedFormat('F') }} del {{ now()->format('Y') }}.</p>
    </div>

    <div class="signature-area">
        <table class="signatures">
            <tr>
                <td>
                    <div class="signature-line"></div>
                    <p class="signature-label">GIMNASIO IVONNE GYM</p>
                </td>
                <td>
                    <div class="signature-line"></div>
                    <p class="signature-label">FIRMA DEL CLIENTE<br>DNI {{ $alumno->alum_numDoc }}</p>
                </td>
            </tr>
        </table>
    </div>
</body>
</html>