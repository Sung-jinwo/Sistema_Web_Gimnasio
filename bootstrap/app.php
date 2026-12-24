<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'guest' => \App\Http\Middleware\RedirectIfAuthenticated::class,
            'role' => \App\Http\Middleware\CheckRole::class,
            'permission' => \App\Http\Middleware\CheckPermission::class,
            'sede' => \App\Http\Middleware\CheckSedeAccess::class,
            'horario.ventas' => \App\Http\Middleware\CheckHorarioVentas::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (Response $response, Throwable $exception, Request $request) {
            if ($response->getStatusCode() !== 419 || $request->expectsJson()) {
                return $response;
            }

            // El envío rechazado no se repite. El login genera un formulario vigente.
            $email = $request->is('login') ? $request->input('email') : null;
            $input = is_string($email) && mb_strlen($email) <= 255 ? ['email' => $email] : [];

            return redirect()->route('login')
                ->with('error', 'Tu sesión expiró. Vuelve a ingresar.')
                ->withInput($input);
        });
    })->create();
