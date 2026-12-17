<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class MetodoPago extends Model
{
    use HasFactory;

    protected $table = 'metodos_pago';

    protected $primaryKey = 'id_metod';

    protected $guarded = [];

    protected $casts = [
        'es_efectivo' => 'boolean',
        'es_tarjeta' => 'boolean',
    ];
}
