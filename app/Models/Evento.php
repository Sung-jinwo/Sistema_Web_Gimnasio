<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Evento extends Model
{
    protected $table = 'eventos';
    protected $primaryKey = 'id_evento';
    protected $guarded = [];

    protected $casts = [
        'event_fecha' => 'date',
        'event_precio' => 'decimal:2',
        'event_cupo' => 'integer',
    ];

    public function sede(): BelongsTo
    {
        return $this->belongsTo(Sede::class, 'fksede', 'id_sede');
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'fkuser', 'id');
    }

    public function inscripciones(): HasMany
    {
        return $this->hasMany(EventoInscripcion::class, 'fk_evento', 'id_evento');
    }

    public function getPaidCountAttribute(): int
    {
        return $this->inscripciones()->where('insc_estado_pago', 'completo')->count();
    }

    public function getAttendedCountAttribute(): int
    {
        return $this->inscripciones()->where('insc_asistio', true)->count();
    }

    public function getEstadoLabelAttribute(): string
    {
        return $this->event_estado === 'A' ? 'Activo' : 'Inactivo';
    }
}
