<?php

namespace App\Services;

use App\Models\Tenant;
use App\Models\TenantUser;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class TenantService
{
    private ?Tenant $tenant = null;

    public function resolve(?Request $request = null): ?Tenant
    {
        if ($this->tenant) {
            return $this->tenant;
        }

        $request ??= request();
        $tenantId = $request->header('x-tenant-id') ?: session('tenant_id');

        if (! $tenantId && Auth::check()) {
            $tenantId = TenantUser::where('user_id', Auth::id())->where('status', 'active')->value('tenant_id');
        }

        if (! $tenantId) {
            $host = $request->getHost();
            $parts = explode('.', $host);
            if (count($parts) > 2) {
                $tenantId = Tenant::where('slug', $parts[0])->value('id');
            }
        }

        if (! $tenantId) {
            $tenantId = Tenant::where('slug', 'default')->value('id');
        }

        $this->tenant = $tenantId ? Tenant::with('plan')->find($tenantId) : null;

        if ($this->tenant) {
            session(['tenant_id' => $this->tenant->id]);
        }

        return $this->tenant;
    }

    public function set(Tenant $tenant): void
    {
        $this->tenant = $tenant;
        session(['tenant_id' => $tenant->id]);
    }

    public function current(): ?Tenant
    {
        return $this->resolve();
    }

    public function id(): ?int
    {
        return $this->current()?->id;
    }
}
