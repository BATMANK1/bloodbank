<?php

use App\Http\Middleware\EnsureUserIsActive;
use App\Http\Middleware\SetApiLocale;
use App\Http\Middleware\SetLocale;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\TooManyRequestsHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        // SOAP (SPEC §7) is stateless like the API: no "web" group, so no session, cookies or CSRF.
        then: function (): void {
            Route::middleware(SetApiLocale::class)->group(base_path('routes/soap.php'));
        },
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->web(append: [
            EnsureUserIsActive::class,
            SetLocale::class,
        ]);

        $middleware->api(prepend: [
            SetApiLocale::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );

        /*
         * SPEC §6: every API error has the same JSON shape, {message, errors},
         * with the right status code and a translated message.
         */
        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*') || $e instanceof ValidationException) {
                return null; // validation errors already render as {message, errors} with 422
            }

            [$status, $message] = match (true) {
                $e instanceof AuthenticationException => [401, __('api.errors.unauthenticated')],
                $e instanceof AuthorizationException, $e instanceof AccessDeniedHttpException => [403, __('api.errors.forbidden')],
                $e instanceof ModelNotFoundException, $e instanceof NotFoundHttpException => [404, __('api.errors.not_found')],
                $e instanceof MethodNotAllowedHttpException => [405, __('api.errors.method_not_allowed')],
                $e instanceof ThrottleRequestsException, $e instanceof TooManyRequestsHttpException => [429, __('api.errors.too_many_requests')],
                $e instanceof HttpExceptionInterface => [$e->getStatusCode(), $e->getMessage() ?: __('api.errors.server_error')],
                default => [null, null],
            };

            if ($status === null) {
                return null; // other errors: Laravel's own JSON 500 (with details only in debug mode)
            }

            $headers = $e instanceof HttpExceptionInterface ? $e->getHeaders() : [];

            return response()->json(['message' => $message, 'errors' => (object) []], $status, $headers);
        });
    })->create();
