<?php

namespace App\Http\Controllers;

use App\Services\PlanLimitService;
use App\Services\TenantService;

class BillingController extends Controller
{
    public function plan(TenantService $tenantService, PlanLimitService $limits)
    {
        $tenant = $tenantService->current();

        return view('outreach.billing.plan', [
            'tenant' => $tenant,
            'usage' => $tenant ? $limits->getUsage($tenant) : [],
        ]);
    }
}
