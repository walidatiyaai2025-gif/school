<?php
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(web: __DIR__.'/../routes/web.php', api: __DIR__.'/../routes/api.php', commands: __DIR__.'/../routes/console.php', health: '/up')
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias(['installed'=>\App\Http\Middleware\RequireInstalled::class, 'admin'=>\App\Http\Middleware\AdminOnly::class, 'teacher'=>\App\Http\Middleware\TeacherOnly::class]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->respond(function (\Symfony\Component\HttpFoundation\Response $response) {
            if (request()->is('api/v1/facts') && $response->getStatusCode() >= 400) {
                $response->headers->set('Cache-Control', 'private, no-store');
            }
            return $response;
        });
        $exceptions->render(function (\Illuminate\Http\Exceptions\ThrottleRequestsException $e, \Illuminate\Http\Request $request) {
            if ($request->expectsJson() || !$request->routeIs('admin.practice.import.preview','admin.practice.import.confirm')) return null;
            $seconds=max(1,(int)($e->getHeaders()['Retry-After']??60));
            $resume=$request->routeIs('admin.practice.import.confirm')?'admin.practice.import.review':'admin.practice.index';
            return response()->view('admin.public-practice-import-throttled',compact('seconds','resume'),429,$e->getHeaders());
        });
    })
    ->create();
