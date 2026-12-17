<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Producto extends Model
{
    use HasFactory;

    const STOCK_CRITICO = 0;

    protected $table = 'productos';

    protected $primaryKey = 'id_productos';

    protected $guarded = [];

    public $timestamps = true;

    protected $casts = ['prod_estado' => 'boolean'];

    public function categoria()
    {
        return $this->belongsTo(Categoria::class, 'fkcategoria', 'id_categoria');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'fkusers', 'id');
    }

    public function isStockCritico($sedeId = null): bool
    {
        $stock = $sedeId === null
            ? $this->stocks->sum('stock')
            : $this->stockEn($sedeId);

        return $stock <= self::STOCK_CRITICO;
    }

    /**
     * Stock por sede (catálogo único).
     */
    public function stocks()
    {
        return $this->hasMany(ProductoSede::class, 'fkproducto', 'id_productos');
    }

    public function stockEn($sedeId): int
    {
        $cargados = $this->relationLoaded('stocks') ? $this->stocks : $this->stocks()->get();

        return (int) ($cargados->firstWhere('fksede', (int) $sedeId)->stock ?? 0);
    }
}
