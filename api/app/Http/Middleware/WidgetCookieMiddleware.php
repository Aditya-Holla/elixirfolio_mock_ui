<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Str;
use URL;

class WidgetCookieMiddleware
{
    public function handle(Request $request, Closure $next)
    {
        $referer = $request->header('referer');

        $path = parse_url($referer, PHP_URL_PATH);

        if (Str::startsWith($path, '/widgets/')) {
            config(['session.same_site' => 'none']);
            config(['session.secure' => true]);
        }

        return $next($request);
    }
}
