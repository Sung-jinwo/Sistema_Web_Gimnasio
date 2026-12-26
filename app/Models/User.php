<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasFactory, HasRoles, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'rol',
        'fksede',
        'telefono',
        'estado',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    const ROL_ADMIN = 1;

    const ROL_EMPLEDO_LOCAL = 2;

    const ROL_ASISTENCIA = 4;

    const ROL_REDES = 3;

    const ROL_SPATIE_ADMIN = 'Administrador';

    const ROL_SPATIE_LOCAL = 'Local';

    const ROL_SPATIE_REDES = 'Redes';

    const ROL_SPATIE_ASISTENCIA = 'Asistencia';

    public function is($rol)
    {
        return $this->rol == $rol;
    }

    public function sede()
    {
        return $this->belongsTo(Sede::class, 'fksede', 'id_sede');
    }

    public function puedeAccederASede(?int $sedeId): bool
    {
        return $this->hasRole('Administrador')
            || ($this->fksede !== null && $sedeId !== null && (int) $this->fksede === $sedeId);
    }

    public static function withRolesAdminAndEmpleado()
    {
        return self::whereIn('rol', [self::ROL_ADMIN, self::ROL_EMPLEDO_LOCAL, self::ROL_REDES])->get();
    }

    public function getNombreRolAttribute(): ?string
    {
        if ($this->roles->isNotEmpty()) {
            return $this->roles->first()->name;
        }

        $arr = [
            self::ROL_ADMIN => 'Administrador',
            self::ROL_EMPLEDO_LOCAL => 'Empleado',
            self::ROL_ASISTENCIA => 'Asistencia',
            self::ROL_REDES => 'Asesor de ventas',
        ];

        return $arr[$this->rol] ?? null;
    }

    public function comisiones()
    {
        return $this->hasMany(Comision::class, 'fkuser');
    }
}
