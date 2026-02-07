<?php

/**
 * ==========================================================
 * Bootstrap the Laravel Application
 * ==========================================================
 * This file creates and configures the Laravel application
 * instance for the Residential Association Management System.
 */

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        // Configure Sanctum for API authentication
        $middleware->statefulApi();

        // Alias common middleware
        $middleware->alias([
            'role' => \App\Http\Middleware\CheckRole::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Custom exception handling can go here
    })
    ->create();
