<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('apoderado_documentos')) {
            Schema::create('apoderado_documentos', function (Blueprint $table) {
                $table->id('id_documento');
                $table->foreignId('fkapoderado')->constrained('apoderados_alumno', 'id_apoderado')->restrictOnDelete();
                $table->unsignedSmallInteger('orden');
                $table->string('ruta');
                $table->timestamps();
                $table->unique(['fkapoderado', 'orden'], 'apoderado_documentos_orden_unique');
            });
        }
        DB::transaction(function () {
            foreach (DB::table('apoderados_alumno')->orderBy('id_apoderado')->get() as $padre) {
                $paths = $padre->evidencias ? json_decode($padre->evidencias, true, 512, JSON_THROW_ON_ERROR) : [];
                $paths = $paths ?: ($padre->evidencia ? [$padre->evidencia] : []);
                if (! array_is_list($paths)) {
                    throw new RuntimeException('Lista inválida; no se altera la evidencia original.');
                }
                foreach ($paths as $indice => $path) {
                    if (! is_string($path) || $path === '' || strlen($path) > 255) {
                        throw new RuntimeException('Ruta inválida de documento.');
                    }
                    $existe = DB::table('apoderado_documentos')->where('fkapoderado', $padre->id_apoderado)->where('orden', $indice + 1)->first();
                    if ($existe && $existe->ruta !== $path) {
                        throw new RuntimeException('Conflicto de migración: se conserva el origen.');
                    }
                    if (! $existe) {
                        DB::table('apoderado_documentos')->insert(['fkapoderado' => $padre->id_apoderado, 'orden' => $indice + 1, 'ruta' => $path, 'created_at' => $padre->created_at, 'updated_at' => $padre->updated_at]);
                    }
                }
                $destino = DB::table('apoderado_documentos')->where('fkapoderado', $padre->id_apoderado)->orderBy('orden')->pluck('ruta')->all();
                if ($destino !== $paths) {
                    throw new RuntimeException('La copia de documentos no coincide con el origen.');
                }
            }
        });
    }

    public function down(): void
    {
        // Reversión sin perder autorizaciones cargadas después de la migración.
        DB::transaction(function () {
            foreach (DB::table('apoderados_alumno')->get() as $padre) {
                $paths = DB::table('apoderado_documentos')->where('fkapoderado', $padre->id_apoderado)->orderBy('orden')->pluck('ruta')->all();
                if ($paths) {
                    DB::table('apoderados_alumno')->where('id_apoderado', $padre->id_apoderado)->update(['evidencia' => $paths[0], 'evidencias' => json_encode($paths)]);
                }
            }
        });
        Schema::dropIfExists('apoderado_documentos');
    }
};
