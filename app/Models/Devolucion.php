<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Devolucion extends Model
{
    protected $table = 'devoluciones';

    protected $primaryKey = 'id_devolucion';

    protected $guarded = [];

    public function gasto()
    {
        return $this->belongsTo(Gasto::class, 'fkgasto', 'id_gasto');
    }
}
