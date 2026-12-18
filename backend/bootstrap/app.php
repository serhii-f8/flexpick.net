<?php

use App\Http\Controllers\AnalyticsScriptController;
use App\Http\Controllers\HealthReadinessController;
use App\Http\Controllers\HealthResultsController;
use App\Http\Middleware\BlockedUser;
use App\Http\Middleware\Sitemapped;
use App\Http\Middleware\TrackCouponCode;
use App\Http\Middleware\TrackReferralCode;
use App\Http\Middleware\UpdateUserLastSeenAt;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Routing\Exceptions\InvalidSignatureException;
use Illuminate\Support\Facades\Route;
use Spatie\Permission\Middleware\PermissionMiddleware;
use Spatie\Permission\Middleware\RoleMiddleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
        then: function () {
            Route::get('/health/ready', HealthReadinessController::class)
                ->name('health.ready');

            Route::get('/health', HealthResultsController::class)
                ->name('health.results');

            // Outside the web group on purpose: the static landing page loads
            // this on every view, and it must not start a session or set
            // cookies. The consent cookie is unencrypted, so no
            // EncryptCookies is needed to read it.
            Route::get('/analytics.js', AnalyticsScriptController::class)
                ->name('analytics.script');
        },
    )
    ->withMiddleware(function (Middleware $middleware) {
        $middleware->appendToGroup('web', [
            BlockedUser::class,
            UpdateUserLastSeenAt::class,
            TrackReferralCode::class,
            TrackCouponCode::class,
        ]);

        $middleware->alias([
            'sitemapped' => Sitemapped::class,
            'role' => RoleMiddleware::class,
            'permission' => PermissionMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (InvalidSignatureException $e, Request $request) {
            $context = match (true) {
                $request->routeIs('reports.view') => 'report',
                $request->routeIs('audit-requests.verify') => 'verification',
                default => null,
            };

            if ($context === null) {
                return null;
            }

            // Laravel raises this one exception both for a signature whose
            // window has passed and for one that is missing, truncated or
            // altered — mail clients and corporate link rewriters do the
            // latter routinely. `expires` is a plain query parameter that
            // survives a damaged signature, so it, not the exception, is what
            // separates the two.
            $expires = $request->query('expires');

            return response()->view('reports.link-problem', [
                'context' => $context,
                'expired' => is_numeric($expires) && (int) $expires < now()->getTimestamp(),
            ], 403);
        });
    })->create();
