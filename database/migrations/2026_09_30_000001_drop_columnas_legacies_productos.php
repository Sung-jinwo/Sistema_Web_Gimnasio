<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Elimina las columnas legacy fksede y prod_cantidad de productos.
     * Requisito: todo el código ya debe leer el stock de producto_sede
     * (servicios, controladores, reportes y UI migrados previamente).
     */
    public function up(): void
    {
        if (DB::getDriverName() === 'sqlite') {
            $this->rebuildSinLegacies();

            return;
        }

        Schema::table('productos', function (Blueprint $table) {
            $table->dropForeign(['fksede']);
        });
        Schema::table('productos', function (Blueprint $table) {
            $table->dropColumn(['fksede', 'prod_cantidad']);
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->unsignedBigInteger('fksede')->nullable();
            $table->integer('prod_cantidad')->default(0);
        });
    }

    /**
     * SQLite no puede alterar la tabla mientras la FK fksede exista:
     * se reconstruye sin esas columnas (los datos ya viven en producto_sede).
     */
    private function rebuildSinLegacies(): void
    {
        $columnas = 'id_productos, prod_codigo, prod_nombre, prod_precio, comision, '
            .'prod_marca, prod_stock_minimo, prod_imagen, fkcategoria, fkusers, '
            .'prod_estado, created_at, updated_at';

        DB::statement('PRAGMA foreign_keys=OFF');
        DB::statement('CREATE TABLE productos_new (
            id_productos INTEGER PRIMARY KEY AUTOINCREMENT NOT NULL,
            prod_codigo VARCHAR(20) NULL,
            prod_nombre VARCHAR(100) NOT NULL,
            prod_precio NUMERIC(10, 2) NOT NULL,
            comision NUMERIC(10, 2) NOT NULL DEFAULT 0,
            prod_marca VARCHAR(50) NULL,
            prod_stock_minimo INTEGER NOT NULL DEFAULT 5,
            prod_imagen VARCHAR(255) NULL,
            fkcategoria BIGINT UNSIGNED NOT NULL,
            fkusers BIGINT UNSIGNED NOT NULL,
            prod_estado TINYINT(1) NOT NULL DEFAULT 1,
            created_at DATETIME NULL,
            updated_at DATETIME NULL,
            UNIQUE (prod_codigo),
            FOREIGN KEY (fkcategoria) REFERENCES categorias (id_categoria),
            FOREIGN KEY (fkusers) REFERENCES users (id)
        )');
        DB::statement("INSERT INTO productos_new ({$columnas}) SELECT {$columnas} FROM productos");
        DB::statement('DROP TABLE productos');
        DB::statement('ALTER TABLE productos_new RENAME TO productos');
        DB::statement('CREATE INDEX productos_prod_nombre_index ON productos (prod_nombre)');
        DB::statement('PRAGMA foreign_keys=ON');
    }
};
