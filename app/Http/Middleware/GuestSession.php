<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class GuestSession
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->session()->has('guest_email')) {
            if ($request->isMethod('get')) {
                $request->session()->put('guest_return', '/'.$request->path().($request->boolean('archive') ? '?archive=1' : ''));
            }

            return redirect()->route('guest.login');
        }
        $response = $next($request);
        $response->headers->set('Cache-Control', 'private, no-store');

        return $response;
    }
}
