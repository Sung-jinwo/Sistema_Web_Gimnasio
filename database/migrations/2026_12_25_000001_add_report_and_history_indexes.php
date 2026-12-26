<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    // Los índices por sede/empleado ya existen; estos cubren consultas globales
    // por fecha y los historiales de una sola ficha, sin duplicar esos índices.
    private const INDICES = [
        'ventas' => ['rpt_ventas_fecha' => ['created_at']],
        'comisiones' => ['rpt_comisiones_fecha' => ['created_at']],
        'cajas' => ['rpt_cajas_apertura' => ['fecha_apertura']],
        'abonos' => ['rpt_abonos_venta_fecha' => ['fkventa', 'fecha_abono', 'id_abono']],
        'membresias_alumno' => ['rpt_membresias_alumno_inicio' => ['fkalumno', 'fecha_inicio', 'id_membresia_alumno']],
    ];

    public function up(): void
    {
        foreach (self::INDICES as $tabla => $indices) {
            foreach ($indices as $nombre => $columnas) {
                if (! Schema::hasIndex($tabla, $nombre)) {
                    Schema::table($tabla, fn (Blueprint $table) => $table->index($columnas, $nombre));
                }
            }
        }
    }

    public function down(): void
    {
        foreach (self::INDICES as $tabla => $indices) {
            foreach (array_keys($indices) as $nombre) {
                if (Schema::hasIndex($tabla, $nombre)) {
                    Schema::table($tabla, fn (Blueprint $table) => $table->dropIndex($nombre));
                }
            }
        }
    }
};
