<?php

namespace App\Http\Controllers;

use App\Models\Plan;
use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class TenantController extends Controller
{
    public function index()
    {
        return view('admin.saas.tenants.index', [
            'tenants' => Tenant::with('plan')->latest()->paginate(20),
        ]);
    }

    public function create()
    {
        return view('admin.saas.tenants.create', [
            'tenant' => new Tenant(['status' => 'active', 'subscription_status' => 'trial']),
            'plans' => Plan::where('is_active', true)->get(),
        ]);
    }

    public function store(Request $request)
    {
        Tenant::create($this->validated($request));

        return redirect()->route('admin.saas.tenants.index')->with('success', 'Tenant created.');
    }

    public function edit(Tenant $tenant)
    {
        return view('admin.saas.tenants.edit', [
            'tenant' => $tenant,
            'plans' => Plan::where('is_active', true)->get(),
        ]);
    }

    public function update(Request $request, Tenant $tenant)
    {
        $tenant->update($this->validated($request, $tenant));

        return redirect()->route('admin.saas.tenants.index')->with('success', 'Tenant updated.');
    }

    private function validated(Request $request, ?Tenant $tenant = null): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'slug' => ['nullable', 'string', 'max:255', 'unique:tenants,slug,' . ($tenant?->id ?: 'NULL')],
            'business_type' => ['nullable', 'string', 'max:255'],
            'owner_name' => ['nullable', 'string', 'max:255'],
            'owner_email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:active,inactive,suspended,trial,expired'],
            'plan_id' => ['nullable', 'exists:plans,id'],
            'subscription_status' => ['required', 'string', 'max:255'],
            'trial_ends_at' => ['nullable', 'date'],
        ]);

        $data['slug'] = $data['slug'] ?: Str::slug($data['name']);

        return $data;
    }
}
