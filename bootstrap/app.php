<?php

use App\Http\Middleware\EnsureAsesiWebsite;
use App\Http\Middleware\EnsureMukRole;
use App\Http\Middleware\PastikanPenggunaCms;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Spatie\Permission\Middleware\RoleMiddleware;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'muk.role' => EnsureMukRole::class,
            'asesi.website' => EnsureAsesiWebsite::class,
            // CMS: hanya admin/super-admin; menu operasional & pengguna khusus super-admin (role:super-admin).
            'cms' => PastikanPenggunaCms::class,
            'role' => RoleMiddleware::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        // API MUK: 404 tanpa nama model/ID (pesan default "No query results for model [App\Models\...]").
        $exceptions->render(function (NotFoundHttpException $e, Request $request) {
            if ($request->is('api/muk/*')) {
                return response()->json(['message' => 'Data tidak ditemukan.'], 404);
            }
        });
    })->create();
