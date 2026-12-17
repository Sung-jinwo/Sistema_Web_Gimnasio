<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('abonos', 'recargo')) {
            Schema::table('abonos', function (Blueprint $table) {
                $table->decimal('recargo', 10, 2)->default(0)->after('monto');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('abonos', 'recargo')) {
            Schema::table('abonos', function (Blueprint $table) {
                $table->dropColumn('recargo');
            });
        }
    }
};