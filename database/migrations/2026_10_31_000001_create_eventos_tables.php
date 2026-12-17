<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('eventos', function (Blueprint $table) {
            $table->id('id_evento');
            $table->string('event_nombre', 150);
            $table->text('event_descripcion')->nullable();
            $table->date('event_fecha');
            $table->decimal('event_precio', 10, 2)->default(0);
            $table->unsignedInteger('event_cupo')->nullable();
            $table->unsignedBigInteger('fksede')->nullable();
            $table->unsignedBigInteger('fkuser');
            $table->char('event_estado', 1)->default('A');
            $table->timestamps();

            $table->foreign('fksede')->references('id_sede')->on('sedes')->nullOnDelete();
            $table->foreign('fkuser')->references('id')->on('users');
            $table->index('event_fecha');
        });

        Schema::create('evento_inscripciones', function (Blueprint $table) {
            $table->id('id_inscripcion');
            $table->unsignedBigInteger('fk_evento');
            $table->unsignedBigInteger('fkalum')->nullable();
            $table->string('insc_nombre', 150)->nullable();
            $table->string('insc_telefono', 20)->nullable();
            $table->decimal('insc_monto', 10, 2)->default(0);
            $table->enum('insc_estado_pago', ['completo', 'pendiente'])->default('completo');
            $table->unsignedBigInteger('fkmetodo')->nullable();
            $table->boolean('insc_asistio')->default(false);
            $table->dateTime('fecha_asistencia')->nullable();
            $table->unsignedBigInteger('fkuser')->nullable();
            $table->timestamps();

            $table->foreign('fk_evento')->references('id_evento')->on('eventos')->cascadeOnDelete();
            $table->foreign('fkalum')->references('id_alumno')->on('alumno')->nullOnDelete();
            $table->foreign('fkmetodo')->references('id_metod')->on('metodos_pago')->nullOnDelete();
            $table->foreign('fkuser')->references('id')->on('users')->nullOnDelete();
            $table->index('fk_evento');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('evento_inscripciones');
        Schema::dropIfExists('eventos');
    }
};