<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TrustCrmHost
{
    /**
     * Only the CRM host may reach this app. Requests to the CRM via a
     * path prefix (e.g. /crm/...) are redirected to the canonical host.
     */
    public function handle(Request $request, Closure $next): Response
    {
        $expected = config('wp-bridge.host', 'localhost');
        $host = $request->getHost();

        // Allow CLI and tests through
        if (app()->runningInConsole() || app()->environment('testing') || $expected === '*') {
            return $next($request);
        }

        if ($host !== $expected) {
            // Allow local development access (serve --host / port forward).
            if (in_array($host, ['localhost', '127.0.0.1'], true)) {
                return $next($request);
            }

            $uri = preg_replace('#^/crm(/|$)#', '/', $request->getRequestUri());

            return redirect('https://'.$expected.$uri, 301);
        }

        return $next($request);
    }
}
