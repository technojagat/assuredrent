<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class PreventBackHistory
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @return mixed
     */
    public function handle(Request $request, Closure $next)
    {
        $response = $next($request);

        // add/update by tanmay das 01-08-26: was only checking for StreamedResponse, but
        // BinaryFileResponse (file downloads via response()->download(), e.g. the database
        // backup) is a different Symfony response subtype that also has no ->header()
        // method -- check by capability instead of enumerating every subtype that lacks it.
        if (! method_exists($response, 'header')) {
            return $response;
        }

        return $response->header('Cache-Control', 'no-store, no-cache, must-revalidate, max-age=0')
                        ->header('Pragma', 'no-cache')
                        ->header('Expires', 'Sat, 01 Jan 2000 00:00:00 GMT');
    }
}