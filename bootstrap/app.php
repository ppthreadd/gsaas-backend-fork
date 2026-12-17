<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\QueryException;
use Illuminate\Validation\ValidationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Illuminate\Support\Facades\Log;
use Illuminate\Http\Request;
use App\Http\Middleware\AdminPermission;
use App\Http\Middleware\CheckPermission;
use App\Http\Middleware\CheckGPMCPermission;
use App\Http\Middleware\TrackTokenUsage;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Custom middleware
        $middleware->alias([
            'admin.only' => AdminPermission::class,
            'check-permission' => CheckPermission::class,
            'check-gpmc-permission' => CheckGPMCPermission::class,
        ]);
        
        $middleware->append(\App\Http\Middleware\TrackTokenUsage::class);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->report(function (Throwable $e) {
            if ($e instanceof \Exception && !($e instanceof ValidationException)) {
                Log::error('API Error: ' . $e->getMessage(), [
                    'url'     => request()->fullUrl(),
                    'method'  => request()->method(),
                    'user_id' => auth()->id(),
                    'input'   => request()->except(['password', 'file', 'documents']),
                ]);
            }
        });

        $exceptions->render(function (AuthenticationException $e, Request $request) {
            return response()->json([
                'status'  => 'error',
                'message' => 'Unauthenticated or invalid token provided.',
            ], 401);
        });

        $exceptions->render(function (ValidationException $e, Request $request) {
            return response()->json([
                'status'  => 'error',
                'message' => 'The given data was invalid.',
                'errors'  => $e->errors(),
            ], 422);
        });

        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            return response()->json([
                'status'  => 'error',
                'message' => 'The requested resource or endpoint was not found.',
            ], 404);
        });

        $exceptions->render(function (AccessDeniedHttpException $e, Request $request) {
            return response()->json([
                'status'  => 'error',
                'message' => $e->getMessage() ?: 'You are not authorized to perform this action.',
            ], 403);
        });

        $exceptions->render(function (PostTooLargeException $e, Request $request) {
            return response()->json([
                'status'  => 'error',
                'message' => 'The uploaded file exceeds the maximum allowed size of 2MB.',
                'errors'  => [
                    'file' => ['The file may not be greater than 2048 kilobytes.']
                ]
            ], 422);
        });

        $exceptions->render(function (Throwable $e, Request $request) {
            if ($request->is('api/*')) {
                return response()->json([
                    'status'  => 'error',
                    'message' => 'An unexpected server error occurred.',

                    'debug'   => config('app.debug') ? [
                        'message' => $e->getMessage(),
                        'file'    => $e->getFile(),
                        'line'    => $e->getLine()
                    ] : null,
                ], 500);
            }
        });
    })->create();