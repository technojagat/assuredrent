<?php

namespace App\Http\Middleware;

use App\Support\BackgroundRunner;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * add/update by tanmay das 24-10-26: runs the queue + scheduled income-verification work (App\Support\BackgroundRunner)
 * from normal site traffic, because the live server has no SSH / cron. terminate() runs after Laravel has sent the
 * response (fastcgi_finish_request / litespeed_finish_request), so visitors never wait for it. At most once per
 * minute however busy the site is.
 */
class RunBackgroundTasks
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        if (!BackgroundRunner::enabled()) {
            return;
        }

        try {
            if (!Cache::add('bg-runner:tick', 1, BackgroundRunner::TICK_SECONDS)) {
                return;
            }
            BackgroundRunner::tick();
        } catch (Throwable $e) {
            Log::error('Background runner tick failed', ['error' => $e->getMessage()]);
        }
    }
}
