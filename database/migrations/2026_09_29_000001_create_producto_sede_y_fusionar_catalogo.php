<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Catálogo único de productos + stock por sede.
     * - Crea la tabla producto_sede (stock y estado por sede).
     * - Fusiona filas duplicadas (mismo prod_codigo; si es null, mismo nombre+categoría):
     *   la canónica es la de updated_at más reciente (desempate: id menor).
     * - Cada fila del grupo aporta su (fksede, prod_cantidad, prod_estado) al pivot.
     * - Re-apunta detalle_ventas.fkproducto y ventas.fkproducto de las eliminadas a la canónica.
     * - NO elimina las columnas viejas (fksede, prod_cantidad): eso se hace cuando el
     *   código ya lea el stock del pivot (ver incremento 3).
     */
    public function up(): void
    {
        Schema::create('producto_sede', function (Blueprint $table) {
            $table->id('id_prod_sede');
            $table->unsignedBigInteger('fkproducto');
            $table->unsignedBigInteger('fksede');
            $table->integer('stock')->default(0);
            $table->boolean('estado')->default(true);
            $table->timestamps();

            $table->foreign('fkproducto')->references('id_productos')->on('productos')->cascadeOnDelete();
            $table->foreign('fksede')->references('id_sede')->on('sedes')->cascadeOnDelete();
            $table->unique(['fkproducto', 'fksede'], 'producto_sede_unique');
            $table->index('fksede');
        });

        $this->fusionarCatalogo();
    }

    public function down(): void
    {
        Schema::dropIfExists('producto_sede');
    }

    public function fusionarCatalogo(): void
    {
        $filas = DB::table('productos')->orderBy('id_productos')->get();
        if ($filas->isEmpty()) {
            return;
        }

        $grupos = [];
        foreach ($filas as $fila) {
            $grupos[$this->claveGrupo($fila)][] = $fila;
        }

        foreach ($grupos as $grupo) {
            $canonica = $this->elegirCanonico($grupo);

            foreach ($grupo as $fila) {
                $this->registrarStock($canonica->id_productos, $fila);

                if ($fila->id_productos !== $canonica->id_productos) {
                    DB::table('detalle_ventas')
                        ->where('fkproducto', $fila->id_productos)
                        ->update(['fkproducto' => $canonica->id_productos]);
                    DB::table('ventas')
                        ->where('fkproducto', $fila->id_productos)
                        ->update(['fkproducto' => $canonica->id_productos]);
                    DB::table('productos')->where('id_productos', $fila->id_productos)->delete();
                }
            }
        }
    }

    private function claveGrupo(object $fila): string
    {
        if (! empty($fila->prod_codigo)) {
            return 'COD:'.mb_strtolower(trim($fila->prod_codigo));
        }

        return 'NOM:'.mb_strtolower(trim($fila->prod_nombre ?? '')).'|CAT:'.($fila->fkcategoria ?? 'x');
    }

    private function elegirCanonico(array $grupo): object
    {
        usort($grupo, function ($a, $b) {
            $fechaA = $a->updated_at ?? $a->created_at ?? '';
            $fechaB = $b->updated_at ?? $b->created_at ?? '';

            if ($fechaA === $fechaB) {
                return $a->id_productos <=> $b->id_productos;
            }

            // Más recientemente actualizada primero.
            return $fechaB <=> $fechaA;
        });

        return $grupo[0];
    }

    private function registrarStock(int $canonicoId, object $fila): void
    {
        if ($fila->fksede === null) {
            return;
        }

        $existente = DB::table('producto_sede')
            ->where('fkproducto', $canonicoId)
            ->where('fksede', $fila->fksede)
            ->first();

        if ($existente) {
            DB::table('producto_sede')->where('id_prod_sede', $existente->id_prod_sede)->update([
                'stock' => $existente->stock + (int) ($fila->prod_cantidad ?? 0),
                'estado' => $existente->estado && (bool) ($fila->prod_estado ?? true),
                'updated_at' => now(),
            ]);

            return;
        }

        DB::table('producto_sede')->insert([
            'fkproducto' => $canonicoId,
            'fksede' => $fila->fksede,
            'stock' => (int) ($fila->prod_cantidad ?? 0),
            'estado' => (bool) ($fila->prod_estado ?? true),
            'created_at' => now(),
            'updated_at' => now(),
        ]);
    }
};
