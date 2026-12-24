<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SolicitudCancelacion extends Model
{
    protected $table = 'solicitudes_cancelacion';

    protected $primaryKey = 'id_solicitud';

    protected $guarded = [];

    protected $casts = ['monto_solicitado' => 'decimal:2', 'monto_aprobado' => 'decimal:2', 'revisado_at' => 'datetime'];

    public function venta()
    {
        return $this->belongsTo(Venta::class, 'fkventa', 'id_venta');
    }

    public function devolucion()
    {
        return $this->hasOne(Devolucion::class, 'fksolicitud', 'id_solicitud');
    }
}
