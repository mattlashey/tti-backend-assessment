<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                
                // 1. Check if the 404 was specifically caused by a missing Database Model
                if ($e->getPrevious() instanceof ModelNotFoundException) {
                    $modelName = class_basename($e->getPrevious()->getModel());
                    return response()->json([
                        'message' => "{$modelName} not found."
                    ], 404);
                }

                // 2. Fallback for a standard 404 (if someone types the wrong URL)
                return response()->json([
                    'message' => 'The requested endpoint was not found.'
                ], 404);
            }
        });
        
    })->create();