<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckHorarioVentas
{
    /**
     * Bloquea a empleados (Local) y Redes de registrar ventas/membresías
     * a partir de las 21:40 (hora de Lima).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ($user->hasRole('Local') || $user->hasRole('Redes'))) {
            $ahora = now(); // America/Lima (config app.timezone)

            // Hora de corte configurable (prod: 21:40). En tests se sobrescribe para no depender del reloj.
            $corteStr = env('VENTAS_HORA_CORTE', '21:40');
            [$h, $m] = array_pad(explode(':', $corteStr), 2, 0);
            $corte = $ahora->copy()->setTime((int) $h, (int) $m, 0);

            if ($ahora->greaterThanOrEqualTo($corte)) {
                $mensaje = 'No se pueden registrar ventas ni membresías a partir de las 9:40 p.m.';

                if ($request->expectsJson()) {
                    return response()->json(['success' => false, 'message' => $mensaje], 422);
                }

                return redirect()->back()->withErrors(['error' => $mensaje])->withInput();
            }
        }

        return $next($request);
    }
}
