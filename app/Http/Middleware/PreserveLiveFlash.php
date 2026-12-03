<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PreserveLiveFlash
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->isMethod('GET') && $request->headers->has('X-PClube-Live')
            && $request->routeIs('halls', 'booking', 'cabinet', 'management', 'management.bookings.notifications')) {
            $request->session()->reflash();
        }

        return $response;
    }
}
