<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Auth\Middleware\Authenticate;
use Symfony\Component\HttpFoundation\Response;
use Laravel\Sanctum\Http\Middleware\CheckAbilities;

class AuthorizeOptimizationWithUserToken
{
    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $routeName = Route::currentRouteName();

        $routes = [
            'execute-optimizer' => ['abilities' => 'execute-optimizer'],
            'view-optimizer-results' => ['abilities' => 'view-optimizer-results'],
        ];

        if (!$routeName || !array_key_exists($routeName, $routes)) {
            return $next($request);
        }

        $abilities = $routes[$routeName]['abilities'];

        if ($request->bearerToken()) {
            return app(Authenticate::class)->handle($request, function ($request) use ($next, $abilities) {
                return app(CheckAbilities::class)->handle($request, function ($request) use ($next) {
                    return $next($request);
                }, $abilities);
            }, 'sanctum');
        }
        return $next($request);
    }
}
