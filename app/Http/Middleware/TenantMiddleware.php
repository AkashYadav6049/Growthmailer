<?php

namespace App\Http\Middleware;

use App\Services\TenantService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class TenantMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        $tenant = app(TenantService::class)->resolve($request);

        abort_if(! $tenant, 403, 'No tenant selected.');
        abort_if(in_array($tenant->status, ['inactive', 'suspended', 'expired'], true), 403, 'Tenant is not active.');

        view()->share('currentTenant', $tenant);

        return $next($request);
    }
}
