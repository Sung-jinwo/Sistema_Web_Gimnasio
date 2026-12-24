<?php

namespace App\Support;

class DatabaseIntegrityRules
{
    public const UNIQUES = [
        'alumno' => ['aud_alumno_documento_unique', ['alum_numDoc']],
        'comisiones' => ['aud_comision_venta_unique', ['fkventa']],
        'cuotas' => ['aud_cuota_venta_numero_unique', ['fkventa', 'numero_cuota']],
        'liquidacion_comision_detalles' => ['aud_liquidacion_comision_unique', ['fkcomision']],
    ];

    public const CHECKS = [
        'abonos' => ['aud_abonos_importes', 'monto >= 0 AND recargo >= 0'],
        'ventas' => ['aud_ventas_importes', 'venta_total >= 0 AND venta_descuento >= 0 AND monto_pagado >= 0 AND saldo >= 0'],
        'cuotas' => ['aud_cuotas_importes', 'numero_cuota > 0 AND monto >= 0 AND monto_pagado >= 0 AND saldo >= 0'],
        'detalle_ventas' => ['aud_detalle_importes', 'cantidad > 0 AND precio_unitario >= 0 AND subtotal >= 0'],
        'comisiones' => ['aud_comisiones_importes', 'monto >= 0 AND comision_base >= 0 AND penalizacion >= 0 AND comision_final >= 0'],
        'producto_sede' => ['aud_stock_no_negativo', 'stock >= 0'],
        'productos' => ['aud_productos_importes', 'prod_precio >= 0 AND comision >= 0 AND prod_stock_minimo >= 0'],
        'membresias' => ['aud_membresias_dominio', 'mem_precio >= 0 AND comision >= 0 AND (mem_duracion IS NULL OR mem_duracion > 0) AND (fecha_inicio_fija IS NULL OR fecha_fin_fija IS NULL OR fecha_fin_fija >= fecha_inicio_fija)'],
        'membresias_alumno' => ['aud_asignacion_dominio', 'fecha_fin >= fecha_inicio AND precio_vendido >= 0 AND comision_aplicada >= 0'],
        'gastos' => ['aud_gastos_importes', 'gas_monto >= 0'],
        'eventos' => ['aud_eventos_importes', 'event_precio >= 0'],
        'evento_inscripciones' => ['aud_inscripcion_importes', 'insc_monto >= 0'],
        'devoluciones' => ['aud_devolucion_positiva', 'monto > 0'],
        'solicitudes_cancelacion' => ['aud_cancelacion_importes', "monto_solicitado >= 0 AND monto_aprobado >= 0 AND monto_aprobado <= monto_solicitado AND comision_por_regularizar >= 0 AND estado IN ('pendiente','aprobada','rechazada')"],
        'apoderado_documentos' => ['aud_documento_orden', 'orden BETWEEN 1 AND 10 AND LENGTH(ruta) > 0'],
    ];
}
