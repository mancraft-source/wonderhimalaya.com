<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Livewire\Features\SupportDisablingBackButtonCache\SupportDisablingBackButtonCache;
use Symfony\Component\HttpFoundation\Response;

/**
 * Livewire marks every page that holds a component "no-store", so Back and Forward reload it in full. Public content
 * pages show nothing personal, so visitors who are not signed in may get them back instantly from browser memory.
 */
class AllowInstantBack
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && ! $request->user()) {
            SupportDisablingBackButtonCache::$disableBackButtonCache = false;
        }

        return $response;
    }
}
