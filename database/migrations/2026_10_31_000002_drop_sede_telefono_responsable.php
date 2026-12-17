<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasColumn('sedes', 'sede_telefono') || Schema::hasColumn('sedes', 'sede_responsable')) {
            Schema::table('sedes', function (Blueprint $table) {
                if (Schema::hasColumn('sedes', 'sede_telefono')) {
                    $table->dropColumn('sede_telefono');
                }
                if (Schema::hasColumn('sedes', 'sede_responsable')) {
                    $table->dropColumn('sede_responsable');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('sedes', function (Blueprint $table) {
            if (! Schema::hasColumn('sedes', 'sede_telefono')) {
                $table->string('sede_telefono', 20)->nullable();
            }
            if (! Schema::hasColumn('sedes', 'sede_responsable')) {
                $table->string('sede_responsable', 100)->nullable();
            }
        });
    }
};
