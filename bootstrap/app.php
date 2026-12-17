<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->api(prepend: [\App\Http\Middleware\ForceJsonResponse::class]);

        // S1: en Railway la conexión llega desde el proxy de la plataforma, así que
        // REMOTE_ADDR sería la IP del proxy para todos los usuarios. Se confía en el
        // llamador para que Request::ip() devuelva la IP real desde X-Forwarded-For;
        // sin esto la componente IP del límite de login sería constante y un atacante
        // podría bloquear el login de cualquier cuenta. Riesgo asumido: si la app se
        // expusiera sin proxy delante, un cliente podría falsificar X-Forwarded-For.
        $middleware->trustProxies(at: '*');

        $middleware->alias([
            'role' => \App\Http\Middleware\RolMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(function (Request $request): bool {
            return $request->is('api/*');
        });
    })
    ->create();
