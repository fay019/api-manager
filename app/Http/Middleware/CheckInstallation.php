<?php

namespace App\Http\Middleware;

use App\Services\Installation\InstallationLock;
use Closure;
use Illuminate\Http\Request;

class CheckInstallation
{
    public function __construct(private InstallationLock $installationLock) {}

    public function handle(Request $request, Closure $next)
    {
        if ($this->installationLock->exists()) {
            return response('Application already installed', 403);
        }

        return $next($request);
    }
}
