<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApoderadoAlumno extends Model
{
    protected $table = 'apoderados_alumno';

    protected $primaryKey = 'id_apoderado';

    protected $guarded = [];

    protected $hidden = ['evidencia', 'evidencias'];

    protected $casts = ['autorizado' => 'boolean', 'autorizado_at' => 'datetime', 'revocado_at' => 'datetime', 'evidencias' => 'array'];

    public function archivosFirmados(): array
    {
        $normalizados = \Illuminate\Support\Facades\Schema::hasTable('apoderado_documentos')
            ? $this->documentos()->orderBy('orden')->pluck('ruta')->all() : [];

        return $normalizados ?: array_values($this->evidencias ?: ($this->evidencia ? [$this->evidencia] : []));
    }

    public function documentos()
    {
        return $this->hasMany(ApoderadoDocumento::class, 'fkapoderado', 'id_apoderado');
    }
}
