<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ProductoSede extends Model
{
    protected $table = 'producto_sede';

    protected $primaryKey = 'id_prod_sede';

    protected $guarded = [];

    protected $casts = ['estado' => 'boolean'];

    public function producto()
    {
        return $this->belongsTo(Producto::class, 'fkproducto', 'id_productos');
    }

    public function sede()
    {
        return $this->belongsTo(Sede::class, 'fksede', 'id_sede');
    }

    public function scopeDeSede($query, $sedeId)
    {
        return $query->where('fksede', (int) $sedeId);
    }

    /**
     * Suma (o resta con delta negativo) stock al pivot de la sede,
     * creándolo en 0 si aún no existe (devoluciones y liberaciones).
     */
    public static function ajustarStock(int $productoId, $sedeId, int $delta): self
    {
        $pivot = self::firstOrCreate(
            ['fkproducto' => $productoId, 'fksede' => (int) $sedeId],
            ['stock' => 0, 'estado' => true]
        );

        if ($delta !== 0) {
            $pivot->increment('stock', $delta);
        }

        return $pivot->fresh();
    }
}
