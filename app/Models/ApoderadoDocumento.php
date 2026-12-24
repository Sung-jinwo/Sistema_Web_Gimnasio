<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ApoderadoDocumento extends Model
{
    protected $table = 'apoderado_documentos';

    protected $primaryKey = 'id_documento';

    protected $guarded = [];

    protected $hidden = ['ruta'];

    public function apoderado()
    {
        return $this->belongsTo(ApoderadoAlumno::class, 'fkapoderado', 'id_apoderado');
    }
}
