<?php

namespace App\Http\Controllers;

use App\Models\MarketingAsset;
use App\Services\MarketingAssetService;
use App\Services\PlanLimitService;
use App\Services\TenantService;
use Illuminate\Http\Request;

class MarketingAssetController extends Controller
{
    public function index()
    {
        return view('outreach.assets.index', [
            'assets' => MarketingAsset::latest()->paginate(15),
        ]);
    }

    public function create()
    {
        return view('outreach.assets.create', [
            'asset' => new MarketingAsset(['status' => 'active']),
            'types' => MarketingAsset::TYPES,
            'categories' => MarketingAsset::CATEGORIES,
        ]);
    }

    public function store(Request $request, MarketingAssetService $service, TenantService $tenantService, PlanLimitService $limits)
    {
        $data = $this->validated($request);
        $tenant = $tenantService->current();
        $storageUsedMb = MarketingAsset::where('tenant_id', $tenant?->id)->sum('file_size') / 1024 / 1024;

        if ($tenant?->plan?->storage_limit_mb && $storageUsedMb >= $tenant->plan->storage_limit_mb) {
            return back()->withInput()->with('error', 'Storage limit reached. Upgrade your plan to upload more assets.');
        }

        $service->store($data, $request->file('image'));

        return redirect()->route('outreach.assets.index')->with('success', 'Marketing asset uploaded.');
    }

    public function edit(MarketingAsset $asset)
    {
        return view('outreach.assets.edit', [
            'asset' => $asset,
            'types' => MarketingAsset::TYPES,
            'categories' => MarketingAsset::CATEGORIES,
        ]);
    }

    public function update(Request $request, MarketingAsset $asset, MarketingAssetService $service)
    {
        $data = $this->validated($request, true);
        $service->update($asset, $data, $request->file('image'));

        return redirect()->route('outreach.assets.index')->with('success', 'Marketing asset updated.');
    }

    public function destroy(MarketingAsset $asset, MarketingAssetService $service)
    {
        $service->delete($asset);

        return back()->with('success', 'Marketing asset deleted.');
    }

    private function validated(Request $request, bool $updating = false): array
    {
        return $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'image' => [$updating ? 'nullable' : 'required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'alt_text' => ['nullable', 'string', 'max:255'],
            'description' => ['nullable', 'string'],
            'tags' => ['nullable', 'string', 'max:1000'],
            'status' => ['required', 'in:active,inactive'],
        ]);
    }
}
