<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('apoderados_alumno', function (Blueprint $table) {
            $table->char('identidad_autorizada', 64)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('apoderados_alumno', fn (Blueprint $table) => $table->dropColumn('identidad_autorizada'));
    }
};
