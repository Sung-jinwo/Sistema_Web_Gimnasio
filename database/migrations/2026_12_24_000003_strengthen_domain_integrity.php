<?php

use App\Support\DatabaseIntegrityRules;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Primero verificar toda precondición; ningún registro se corrige a ciegas.
        foreach (DatabaseIntegrityRules::UNIQUES as $table => [$name, $cols]) {
            $query = DB::table($table);
            foreach ($cols as $column) {
                $query->whereNotNull($column);
            }
            if ($query->select($cols)->groupBy($cols)->havingRaw('COUNT(*) > 1')->exists()) {
                throw new RuntimeException('Duplicados en '.$table.'. Detener y resolver sin eliminar información.');
            }
        }
        foreach (DatabaseIntegrityRules::CHECKS as $table => [$name, $expression]) {
            if (DB::table($table)->whereRaw('NOT ('.$expression.')')->exists()) {
                throw new RuntimeException('Valores fuera del dominio en '.$table.'.');
            }
        }
        Schema::table('membresias', function (Blueprint $table) {
            $table->unsignedSmallInteger('mem_duracion')->nullable()->change();
            $table->decimal('comision', 10, 2)->default(0)->change();
        });
        foreach (DatabaseIntegrityRules::UNIQUES as $table => [$name, $cols]) {
            if (! Schema::hasIndex($table, $name)) {
                Schema::table($table, fn (Blueprint $t) => $t->unique($cols, $name));
            }
        }
        if (! Schema::hasIndex('apoderados_alumno', 'aud_apoderado_alumno_ultimo')) {
            Schema::table('apoderados_alumno', fn (Blueprint $t) => $t->index(['fkalumno', 'id_apoderado'], 'aud_apoderado_alumno_ultimo'));
        }
        foreach (['ventas', 'abonos'] as $table) {
            $name = 'aud_'.$table.'_pago_legacy_fk';
            if (! collect(Schema::getForeignKeys($table))->contains('name', $name)) {
                Schema::table($table, fn (Blueprint $t) => $t->foreign('legacy_pago_id', $name)->references('id_pag')->on('pagos')->restrictOnDelete());
            }
        }
        // SQLite no permite ALTER TABLE ADD CHECK. La suite MySQL verifica estas reglas.
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach (DatabaseIntegrityRules::CHECKS as $table => [$name, $expression]) {
                $exists = DB::table('information_schema.TABLE_CONSTRAINTS')->where('CONSTRAINT_SCHEMA', DB::getDatabaseName())->where('TABLE_NAME', $table)->where('CONSTRAINT_NAME', $name)->exists();
                if (! $exists) {
                    DB::statement('ALTER TABLE `'.$table.'` ADD CONSTRAINT `'.$name.'` CHECK ('.$expression.')');
                }
            }
        }
    }

    public function down(): void
    {
        if (in_array(DB::getDriverName(), ['mysql', 'mariadb'], true)) {
            foreach (DatabaseIntegrityRules::CHECKS as $table => [$name]) {
                DB::statement('ALTER TABLE `'.$table.'` DROP CONSTRAINT `'.$name.'`');
            }
        }
        foreach (['ventas', 'abonos'] as $table) {
            Schema::table($table, fn (Blueprint $t) => $t->dropForeign('aud_'.$table.'_pago_legacy_fk'));
        }
        foreach (DatabaseIntegrityRules::UNIQUES as $table => [$name]) {
            Schema::table($table, fn (Blueprint $t) => $t->dropUnique($name));
        }
        Schema::table('apoderados_alumno', fn (Blueprint $t) => $t->dropIndex('aud_apoderado_alumno_ultimo'));
        // No estrechar duraciones/precisión: podría truncar datos válidos nuevos.
    }
};
