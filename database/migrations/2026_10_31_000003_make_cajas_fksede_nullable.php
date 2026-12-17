<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('cajas', function (Blueprint $table) {
            $table->unsignedBigInteger('fksede')->nullable()->change();
        });
    }

    public function down(): void
    {
        if (DB::table('cajas')->whereNull('fksede')->exists()) {
            throw new RuntimeException('No se puede exigir una sede en cajas porque existen cajas de empleados sin sede.');
        }

        Schema::table('cajas', function (Blueprint $table) {
            $table->unsignedBigInteger('fksede')->nullable(false)->change();
        });
    }
};
