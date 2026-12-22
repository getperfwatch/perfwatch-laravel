<?php

namespace PerfWatch\Laravel\Http;

use Closure;
use Illuminate\Http\Request;
use PerfWatch\Laravel\Access;
use Symfony\Component\HttpFoundation\Response;

/** Closed unless the app's "viewPerfWatch" gate says yes, and never kept by a shared cache. */
final class PrivatePage
{
    public function __construct(private readonly Access $access) {}

    public function handle(Request $request, Closure $next): Response
    {
        abort_unless($this->access->allowed(), 403);

        $response = $next($request);
        $response->headers->set('Cache-Control', 'no-store, private');
        $response->headers->set('X-Robots-Tag', 'noindex, nofollow');

        return $response;
    }
}
