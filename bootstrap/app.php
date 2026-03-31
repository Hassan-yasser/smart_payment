<?php

use App\Helpers\ApiResponse;
use App\Http\Middleware\JWTMiddleware;
use App\Http\Middleware\RateLimitMiddleware;
use App\Http\Middleware\RoleMiddleware;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'jwt' => JWTMiddleware::class,
            'role' => RoleMiddleware::class,
            'rate.limit' => RateLimitMiddleware::class,
        ]);
    })
    ->withSchedule(function (Schedule $schedule): void {
        $schedule->command('smartpay:clean-expired-otps')->everyMinute();
        $schedule->command('smartpay:remind-pending-payments')->hourly();
        $schedule->command('smartpay:weekly-admin-report')->weeklyOn(1, '08:00');
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        
        $exceptions->render(function (ValidationException $exception, $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            $formattedErrors = collect($exception->errors())
                ->map(fn (array $messages) => $messages[0] ?? null)
                ->toArray();

            return ApiResponse::error(
                'messages.general.validation_failed',
                $formattedErrors,
                $exception->status
            );
        });

        
        $exceptions->render(function (HttpExceptionInterface $exception, $request) {
            if (!$request->is('api/*')) {
                return null;
            }

            return response()->json([
                'success' => false,
                'message' => $exception->getMessage() ?: 'Request failed.',
                'errors' => null,
            ], $exception->getStatusCode());
        });
    })->create();
