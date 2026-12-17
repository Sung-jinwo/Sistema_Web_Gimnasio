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

    public function getNombreAsistenteAttribute(): string
    {
        return $this->alumno?->nombreCompleto ?? $this->insc_nombre ?? 'Sin nombre';
    }
}
