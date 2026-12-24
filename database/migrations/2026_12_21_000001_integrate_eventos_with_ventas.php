<?php

use Carbon\Carbon;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ventas', function (Blueprint $table) {
            $table->enum('tipo_venta', ['membresia', 'producto', 'rapida', 'evento'])->default('producto')->change();
            $table->unsignedBigInteger('fkmetodo')->nullable()->change();
        });

        Schema::table('evento_inscripciones', function (Blueprint $table) {
            $table->unsignedBigInteger('fkventa')->nullable()->unique()->after('fkuser');
            $table->foreign('fkventa')->references('id_venta')->on('ventas')->nullOnDelete();
        });

        // Las inscripciones pendientes existentes pasan a Cobranza como ventas de evento.
        DB::table('evento_inscripciones')
            ->where('insc_estado_pago', 'pendiente')
            ->whereNull('fkventa')
            ->where('insc_monto', '>', 0)
            ->orderBy('id_inscripcion')
            ->get()
            ->each(function ($inscripcion) {
                $evento = DB::table('eventos')->where('id_evento', $inscripcion->fk_evento)->first();
                if (! $evento) {
                    return;
                }

                $fkuser = $inscripcion->fkuser ?? $evento->fkuser ?? DB::table('users')->orderBy('id')->value('id');
                $fksede = $evento->fksede
                    ?? ($fkuser ? DB::table('users')->where('id', $fkuser)->value('fksede') : null)
                    ?? DB::table('sedes')->orderBy('id_sede')->value('id_sede');

                if (! $fkuser || ! $fksede) {
                    return;
                }

                $fechaEvento = $evento->event_fecha ? Carbon::parse($evento->event_fecha)->toDateString() : today()->toDateString();
                $fechaAcordada = $fechaEvento >= today()->toDateString() ? $fechaEvento : today()->toDateString();

                $ventaId = DB::table('ventas')->insertGetId([
                    'fkalum' => $inscripcion->fkalum,
                    'fkusers' => $fkuser,
                    'fksede' => $fksede,
                    'fkmetodo' => null,
                    'fkproducto' => null,
                    'fkmem' => null,
                    'tipo_venta' => 'evento',
                    'estado_venta' => 'completado',
                    'estado_pago' => 'pendiente',
                    'venta_total' => $inscripcion->insc_monto,
                    'venta_descuento' => 0,
                    'monto_pagado' => 0,
                    'saldo' => $inscripcion->insc_monto,
                    'fecha_acordada' => $fechaAcordada,
                    'venta_fecha' => today()->toDateString(),
                    'observacion' => 'Inscripción a evento: '.$evento->event_nombre,
                    'created_at' => $inscripcion->created_at ?? now(),
                    'updated_at' => now(),
                ]);

                DB::table('evento_inscripciones')
                    ->where('id_inscripcion', $inscripcion->id_inscripcion)
                    ->update(['fkventa' => $ventaId]);

                DB::table('cuotas')->insert([
                    'fkventa' => $ventaId,
                    'fkpago' => null,
                    'numero_cuota' => 1,
                    'monto' => $inscripcion->insc_monto,
                    'monto_pagado' => 0,
                    'saldo' => $inscripcion->insc_monto,
                    'fecha_acordada' => $fechaAcordada,
                    'estado' => 'pendiente',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            });
    }

    public function down(): void
    {
        Schema::table('evento_inscripciones', function (Blueprint $table) {
            $table->dropForeign(['fkventa']);
            $table->dropUnique(['fkventa']);
            $table->dropColumn('fkventa');
        });

        DB::table('ventas')->where('tipo_venta', 'evento')->update(['tipo_venta' => 'rapida']);
        $metodoId = DB::table('metodos_pago')->orderBy('id_metod')->value('id_metod');
        if ($metodoId) {
            DB::table('ventas')->whereNull('fkmetodo')->update(['fkmetodo' => $metodoId]);
        }

        Schema::table('ventas', function (Blueprint $table) {
            $table->unsignedBigInteger('fkmetodo')->nullable(false)->change();
            $table->enum('tipo_venta', ['membresia', 'producto', 'rapida'])->default('producto')->change();
        });
    }
};
