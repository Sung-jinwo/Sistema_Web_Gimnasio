<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventoInscripcion extends Model
{
    protected $table = 'evento_inscripciones';

    protected $primaryKey = 'id_inscripcion';

    protected $guarded = [];

    protected $casts = [
        'insc_monto' => 'decimal:2',
        'insc_asistio' => 'boolean',
        'fecha_asistencia' => 'datetime',
    ];

    public function evento(): BelongsTo
    {
        return $this->belongsTo(Evento::class, 'fk_evento', 'id_evento');
    }

    public function alumno(): BelongsTo
    {
        return $this->belongsTo(Alumno::class, 'fkalum', 'id_alumno');
    }

    public function metodo(): BelongsTo
    {
        return $this->belongsTo(MetodoPago::class, 'fkmetodo', 'id_metod');
    }

    public function registrador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fkuser', 'id');
    }

    public function venta(): BelongsTo
    {
        return $this->belongsTo(Venta::class, 'fkventa', 'id_venta');
    }

    public function getSaldoPendienteAttribute(): float
    {
        if ($this->cancelada) {
            return 0.0;
        }
        if ($this->venta) {
            return max(0, (float) $this->venta->saldo);
        }

        return $this->insc_estado_pago === 'completo' ? 0.0 : (float) $this->insc_monto;
    }

    public function getCanceladaAttribute(): bool
    {
        return $this->venta?->estado_venta === 'anulado';
    }

    public function getNombreAsistenteAttribute(): string
    {
        return $this->alumno?->nombreCompleto ?? $this->insc_nombre ?? 'Sin nombre';
    }
}
