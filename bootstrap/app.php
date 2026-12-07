<?php

declare(strict_types=1);

use App\Http\Middleware\AdminBasicAuth;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use Illuminate\Session\TokenMismatchException;
use Symfony\Component\HttpKernel\Exception\HttpException;

$isVercel = isset($_ENV['VERCEL']) || getenv('VERCEL') !== false;

if ($isVercel) {
    foreach (['/tmp/views', '/tmp/storage/framework/cache/data', '/tmp/storage/framework/sessions', '/tmp/storage/framework/views', '/tmp/storage/logs'] as $dir) {
        if (! is_dir($dir)) {
            @mkdir($dir, 0777, true);
        }
    }

    if (empty($_ENV['APP_KEY']) && empty(getenv('APP_KEY'))) {
        $seed = (string) (getenv('VERCEL_PROJECT_ID') ?: getenv('VERCEL_URL') ?: 'blush-and-bloom');
        $derivedKey = 'base64:' . base64_encode(hash('sha256', 'blush-and-bloom|' . $seed, true));
        $_ENV['APP_KEY'] = $derivedKey;
        $_SERVER['APP_KEY'] = $derivedKey;
        putenv('APP_KEY=' . $derivedKey);
    }

    if (empty($_ENV['DB_CONNECTION']) && empty(getenv('DB_CONNECTION'))) {
        if (! empty(getenv('DATABASE_URL')) || ! empty(getenv('POSTGRES_URL'))) {
            $url = (string) (getenv('DATABASE_URL') ?: getenv('POSTGRES_URL'));
            $_ENV['DB_CONNECTION'] = 'pgsql';
            $_ENV['DB_URL'] = $url;
            putenv('DB_CONNECTION=pgsql');
            putenv('DB_URL=' . $url);
        } else {
            $_ENV['DB_CONNECTION'] = 'sqlite';
            $_ENV['DB_DATABASE'] = '/tmp/database.sqlite';
            putenv('DB_CONNECTION=sqlite');
            putenv('DB_DATABASE=/tmp/database.sqlite');
        }
    } elseif ((getenv('DB_CONNECTION') ?: $_ENV['DB_CONNECTION'] ?? '') === 'sqlite' && empty(getenv('DB_DATABASE')) && empty($_ENV['DB_DATABASE'])) {
        $_ENV['DB_DATABASE'] = '/tmp/database.sqlite';
        putenv('DB_DATABASE=/tmp/database.sqlite');
    }
}

$app = Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'admin.auth' => AdminBasicAuth::class,
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request): bool => $request->is('api/*') || $request->expectsJson(),
        );

        $exceptions->render(function (TokenMismatchException|HttpException $e, Request $request) {
            $isCsrf = $e instanceof TokenMismatchException || ($e instanceof HttpException && $e->getStatusCode() === 419);
            if ($isCsrf) {
                if ($request->expectsJson()) {
                    return response()->json([
                        'error' => 'Your session expired. Refresh the page and try again.',
                    ], 419);
                }

                return response('Your session expired. Go back, refresh the page, and try again.', 419);
            }

            return null;
        });
    })->create();

if ($isVercel) {
    $app->useStoragePath('/tmp/storage');
}

return $app;
