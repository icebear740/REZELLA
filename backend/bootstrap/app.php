<?php

use App\Http\Middleware\AttachRequestId;
use App\Http\Middleware\SecurityHeaders;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\ConflictHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->prepend(AttachRequestId::class);
        $middleware->append(SecurityHeaders::class);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $requestId = fn (Request $request): string => (string) $request->attributes->get('request_id', '');

        $exceptions->render(function (AuthenticationException $e, Request $request) use ($requestId) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'code' => 'UNAUTHENTICATED',
                'message' => 'Authentication is required.',
                'details' => null,
                'request_id' => $requestId($request),
            ], 401);
        });

        $exceptions->render(function (AuthorizationException|AccessDeniedHttpException $e, Request $request) use ($requestId) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'code' => 'FORBIDDEN',
                'message' => 'You are not authorized to perform this action.',
                'details' => null,
                'request_id' => $requestId($request),
            ], 403);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) use ($requestId) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'code' => 'NOT_FOUND',
                'message' => 'The requested resource was not found.',
                'details' => null,
                'request_id' => $requestId($request),
            ], 404);
        });

        $exceptions->render(function (ConflictHttpException $e, Request $request) use ($requestId) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'code' => 'CONFLICT',
                'message' => $e->getMessage() !== '' ? $e->getMessage() : 'Resource version conflict.',
                'details' => null,
                'request_id' => $requestId($request),
            ], 409);
        });

        $exceptions->render(function (ValidationException $e, Request $request) use ($requestId) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'code' => 'VALIDATION_ERROR',
                'message' => 'The given data was invalid.',
                'details' => $e->errors(),
                'request_id' => $requestId($request),
            ], 422);
        });

        $exceptions->render(function (ThrottleRequestsException $e, Request $request) use ($requestId) {
            if (! $request->is('api/*')) {
                return null;
            }

            return response()->json([
                'code' => 'RATE_LIMITED',
                'message' => 'Too many requests. Please try again later.',
                'details' => null,
                'request_id' => $requestId($request),
            ], 429);
        });

        $exceptions->render(function (Throwable $e, Request $request) use ($requestId) {
            if (! $request->is('api/*') || (bool) config('app.debug')) {
                return null;
            }

            return response()->json([
                'code' => 'INTERNAL_ERROR',
                'message' => 'An unexpected error occurred.',
                'details' => null,
                'request_id' => $requestId($request),
            ], 500);
        });
    })->create();
