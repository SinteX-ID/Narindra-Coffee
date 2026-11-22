<?php

namespace App\Http\Middleware;

use App\Services\InstallerService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstallerAvailable
{
    public function handle(Request $request, Closure $next): Response
    {
        if (app(InstallerService::class)->isInstalled()) {
            abort(Response::HTTP_NOT_FOUND);
        }

        return $next($request);
    }
}
