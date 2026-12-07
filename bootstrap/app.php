<?php

use App\Support\ApiResponse;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'check.status' => \App\Http\Middleware\CheckUserStatus::class,
            'pharmacy.approved' => \App\Http\Middleware\EnsurePharmacyIsApproved::class,
            'actor.role' => \App\Http\Middleware\EnsureActorRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {

        $exceptions->render(function (Throwable $e, Request $request) {
            if (! $request->is('api/*')) {
                return null; // صفحات الويب تبقى طبيعية
            }

            return match (true) {
                $e instanceof ValidationException => ApiResponse::error(
                    message: 'البيانات المُدخلة غير صحيحة',
                    errors: $e->errors(),
                    status: 422
                ),

                $e instanceof AuthenticationException => ApiResponse::error(
                    message: 'غير مصرح لك بالوصول',
                    status: 401
                ),

                $e instanceof ModelNotFoundException,
                $e instanceof NotFoundHttpException => ApiResponse::error(
                    message: 'العنصر المطلوب غير موجود',
                    status: 404
                ),

                $e instanceof \Symfony\Component\HttpKernel\Exception\HttpExceptionInterface => ApiResponse::error(
                    message: $e->getMessage() ?: 'غير مصرح لك بالوصول',
                    status: $e->getStatusCode()
                ),

                default => ApiResponse::error(
                    message: config('app.debug') ? $e->getMessage() : 'حدث خطأ غير متوقع',
                    status: 500
                ),
            };
        });
    })
    ->create();
