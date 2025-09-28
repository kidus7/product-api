<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Request;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware) {
        //
    })
    ->withExceptions(function (Exceptions $exceptions) {
        // Handle direct model not found (rarely bubbles up unwrapped)
        $exceptions->render(function (ModelNotFoundException $e, Request $request) {
            if ($request->is('api/*')) {
                $model = class_basename($e->getModel());
                return response()->json(['message' => "{$model} not found"], 404);
            }
        });

        // Handle the common wrapper: NotFoundHttpException -> ModelNotFoundException
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/*')) {
                $prev = $e->getPrevious();
                if ($prev instanceof ModelNotFoundException) {
                    $model = class_basename($prev->getModel());
                    return response()->json(['message' => "{$model} not found"], 404);
                }
                // Generic API 404 (wrong route, etc.)
                return response()->json(['message' => 'Not found'], 404);
            }
        });
    })
    ->create();
