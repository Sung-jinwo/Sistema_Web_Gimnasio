<?php

namespace App\Http\Controllers;

use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

abstract class Controller
{
    use AuthorizesRequests;

    protected function renderizarVista(string $nombre, array $datos = [])
    {
        $vista = view($nombre, $datos);
        if (request()->header('X-SIGG-Fragment') === 'page-content') {
            return response($vista->fragment('page-content'))
                ->header('Cache-Control', 'private, no-store')
                ->header('Vary', 'X-SIGG-Fragment');
        }

        return $vista;
    }
}
