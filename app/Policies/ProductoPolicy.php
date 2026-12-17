<?php

namespace App\Policies;

use App\Models\Producto;
use App\Models\User;

class ProductoPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->can('productos.ver');
    }

    public function view(User $user, Producto $producto): bool
    {
        // El catálogo es global; el alcance por sede vive en el stock (producto_sede).
        return $user->can('productos.ver');
    }

    public function create(User $user): bool
    {
        return $user->hasRole('Administrador') && $user->can('productos.crear');
    }

    public function update(User $user, Producto $producto): bool
    {
        return $user->hasRole('Administrador') && $user->can('productos.editar');
    }

    public function delete(User $user, Producto $producto): bool
    {
        return $this->update($user, $producto);
    }

    public function ajustarStock(User $user, Producto $producto): bool
    {
        if ($user->hasRole('Administrador')) {
            return true;
        }

        return $user->can('productos.stock');
    }
}
