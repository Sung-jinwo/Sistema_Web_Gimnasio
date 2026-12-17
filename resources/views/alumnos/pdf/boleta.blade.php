<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>Boleta de inscripción</title>
    <style>
        @page { size: 80mm 120mm; margin: 3mm; }
        body { color: #111; font-family: Arial, sans-serif; font-size: 8pt; line-height: 1.2; }
        p { margin: 0 0 1.5mm; }
        .receipt { margin: 0 auto; width: 74mm; }
        .logo-wrap { margin-bottom: 2mm; text-align: center; }
        .logo { display: inline-block; height: auto; width: 40.64mm; }
        .business { font-size: 7.5pt; text-align: center; }
        .separator { border-top: 1px dashed #555; margin: 2mm auto; width: 65mm; }
        .date { margin: 1mm 0; text-align: center; }
        .details, .items { border-collapse: collapse; table-layout: fixed; width: 100%; }
        .details td { padding: 0 1mm 0 0; vertical-align: top; }
        .customer { margin: 1mm 0; }
        .customer td:first-child { width: 62%; }
        .customer td:last-child { width: 38%; }
        .items { margin: 1mm 0; }
        .items th, .items td { font-weight: normal; padding: 0; text-align: left; vertical-align: top; }
        .items th:first-child, .items td:first-child { width: 65%; }
        .items th:nth-child(2), .items td:nth-child(2) { text-align: center; width: 12%; }
        .items th:last-child, .items td:last-child { text-align: right; width: 23%; }
        .total { margin: 2mm 0 1mm 24mm; }
        .payment { margin-top: 1mm; }
        .payment td { width: 50%; }
        .footer { margin-top: 2mm; text-align: center; }
    </style>
</head>
<body>
    @php($membresia = $alumno->membresiasAlumno->sortByDesc('fecha_inicio')->first())
    @php($numero = 'NV 001- '.str_pad($alumno->id_alumno, 6, '0', STR_PAD_LEFT))

    <div class="receipt">
        <div class="logo-wrap"><img class="logo" src="{{ public_path('gym-logo.png') }}" alt="Ivonne Gym"></div>
        <p class="business">Leonidas Yerovi 399 – El Porvenir Trujillo – La Libertad</p>
        <p class="business">907543162</p>

        <div class="separator"></div>
        <p>Nota de Venta {{ $numero }}</p>
        <p class="date">FECHA: {{ now()->format('d/m/Y') }} &nbsp; HORA: {{ now()->format('H:i:s') }}</p>
        <div class="separator"></div>

        <table class="details customer">
            <tr>
                <td><strong>Cliente:</strong> {{ $alumno->nombreCompleto }}</td>
                <td><strong>Documento:</strong> {{ $alumno->alum_numDoc }}</td>
            </tr>
            <tr>
                <td colspan="2"><strong>Celular:</strong> {{ $alumno->alum_telefo ?? '-' }}</td>
            </tr>
        </table>

        <table class="items">
            <thead>
                <tr>
                    <th>MEMBRESÍA</th>
                    <th class="quantity">CANT.</th>
                    <th class="amount">IMPORTE</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>{{ $membresia?->membresia?->mem_nombre ?? 'Membresía' }}</td>
                    <td class="quantity">1</td>
                    <td class="amount">S/ {{ number_format($membresia?->precio_vendido ?? 0, 2) }}</td>
                </tr>
            </tbody>
        </table>
        <div class="separator"></div>

        <p class="total">TOTAL: S/ {{ number_format($membresia?->precio_vendido ?? 0, 2) }}</p>

        <div class="separator"></div>
        <table class="details payment">
            <tr>
                <td><strong>Lugar De Venta:</strong> {{ $alumno->sede->sede_nombre ?? '-' }}</td>
                <td><strong>Condición de Pago:</strong> {{ $membresia?->venta?->metodo?->metod_nombre ?? 'Efectivo' }}</td>
            </tr>
        </table>

        <div class="separator"></div>
        <div class="footer">
            GRACIAS POR SU COMPRA<br>
            No se aceptan cambios ni devoluciones<br>
            No hay devolución de dinero después de su compra<br>
            Síguenos en Nuestras Redes Sociales: Facebook - Instagram - TikTok
        </div>
    </div>
</body>
</html>