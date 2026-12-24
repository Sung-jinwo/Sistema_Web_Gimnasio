<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('apoderados_alumno', function (Blueprint $t) {
            $t->id('id_apoderado');
            $t->foreignId('fkalumno')->constrained('alumno', 'id_alumno');
            $t->string('nombre', 150);
            $t->string('documento', 20);
            $t->string('telefono', 20);
            $t->string('parentesco', 30);
            $t->boolean('autorizado')->default(false);
            $t->string('evidencia')->nullable();
            $t->string('version', 30)->nullable();
            $t->date('nacimiento_autorizado')->nullable();
            $t->timestamp('autorizado_at')->nullable();
            $t->timestamp('revocado_at')->nullable();
            $t->string('motivo_revocacion', 500)->nullable();
            $t->foreignId('verificado_por')->nullable()->constrained('users');
            $t->timestamps();
        });
        Schema::create('solicitudes_cancelacion', function (Blueprint $t) {
            $t->id('id_solicitud');
            $t->foreignId('fkventa')->unique()->constrained('ventas', 'id_venta');
            $t->foreignId('solicitado_por')->constrained('users');
            $t->string('motivo', 500);
            $t->decimal('monto_solicitado', 12, 2)->default(0);
            $t->decimal('monto_aprobado', 12, 2)->default(0);
            $t->decimal('comision_por_regularizar', 12, 2)->default(0);
            $t->string('estado', 20)->default('pendiente');
            $t->string('observacion_revision', 500)->nullable();
            $t->foreignId('revisado_por')->nullable()->constrained('users');
            $t->timestamp('revisado_at')->nullable();
            $t->timestamps();
        });
        Schema::create('devoluciones', function (Blueprint $t) {
            $t->id('id_devolucion');
            $t->foreignId('fksolicitud')->unique()->constrained('solicitudes_cancelacion', 'id_solicitud');
            $t->foreignId('fkgasto')->unique()->constrained('gastos', 'id_gasto');
            $t->foreignId('registrado_por')->constrained('users');
            $t->decimal('monto', 12, 2);
            $t->string('destinatario', 150);
            $t->string('documento', 20);
            $t->string('referencia', 150);
            $t->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('devoluciones');
        Schema::dropIfExists('solicitudes_cancelacion');
        Schema::dropIfExists('apoderados_alumno');
    }
};
