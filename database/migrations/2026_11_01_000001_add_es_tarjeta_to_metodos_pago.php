<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('metodos_pago', 'es_tarjeta')) {
            Schema::table('metodos_pago', function (Blueprint $table) {
                $table->boolean('es_tarjeta')->default(false)->after('es_efectivo');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('metodos_pago', 'es_tarjeta')) {
            Schema::table('metodos_pago', function (Blueprint $table) {
                $table->dropColumn('es_tarjeta');
            });
        }
    }
};