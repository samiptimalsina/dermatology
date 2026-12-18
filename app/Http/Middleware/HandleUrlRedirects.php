<?php

namespace App\Http\Middleware;

use App\Models\UrlRedirect;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

class HandleUrlRedirects
{
    /**
     * Redirect GET/HEAD requests whose path matches an active admin-managed redirect.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->isMethod('GET') && ! $request->isMethod('HEAD')) {
            return $next($request);
        }

        if ($request->is('admin', 'admin/*', 'up', 'build/*', 'storage/*')) {
            return $next($request);
        }

        try {
            $redirect = UrlRedirect::activeMap()[UrlRedirect::normalizePath($request->getPathInfo())] ?? null;
        } catch (Throwable $exception) {
            Log::warning('URL redirect lookup failed.', ['message' => $exception->getMessage()]);

            return $next($request);
        }

        if ($redirect === null) {
            return $next($request);
        }

        UrlRedirect::query()->whereKey($redirect['id'])->increment('hits');

        $destination = str_starts_with($redirect['to_url'], '/') ? url($redirect['to_url']) : $redirect['to_url'];

        if ($request->getQueryString() !== null && ! str_contains($destination, '?')) {
            $destination .= '?'.$request->getQueryString();
        }

        return redirect()->away($destination, $redirect['status_code']);
    }
}
