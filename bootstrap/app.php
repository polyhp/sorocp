<?php

use App\Http\Middleware\EnsureAccountIsActiveAndFresh;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;
use Spatie\Permission\Middleware\RoleOrPermissionMiddleware;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: env('TRUSTED_PROXIES', '*'));

        $middleware->alias([
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
            'role_or_permission' => RoleOrPermissionMiddleware::class,
        ]);

        $middleware->append(SecurityHeaders::class);

        $middleware->web(append: [
            EnsureAccountIsActiveAndFresh::class,
            EnsurePasswordChanged::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (HttpExceptionInterface $e, Request $request) {
            if ($e->getStatusCode() !== 403) {
                return null;
            }

            if ($request->header('X-Live-Fragment') === '1') {
                return response(
                    '<p class="px-6 py-10 text-center text-sm text-muted-foreground">Accès indisponible.</p>',
                    403
                );
            }

            if ($request->expectsJson()) {
                return response()->json(['message' => 'Accès indisponible.'], 403);
            }

            return null;
        });

        $exceptions->respond(function (Response $response, Throwable $e, Request $request): Response {
            if ($response->getStatusCode() === 403 && ! $request->attributes->get('audit_403_logged')) {
                $request->attributes->set('audit_403_logged', true);

                try {
                    activity('securite')
                        ->causedBy($request->user())
                        ->event('access_denied')
                        ->withProperties([
                            'url' => $request->fullUrl(),
                            'method' => $request->method(),
                            'route' => $request->route()?->getName(),
                        ])
                        ->log("Tentative d'accès refusé (403) sur /{$request->path()}");
                } catch (Throwable) {
                    // Ne jamais masquer une réponse 403 si le journal d'audit échoue.
                }
            }

            return $response;
        });
    })->create();
