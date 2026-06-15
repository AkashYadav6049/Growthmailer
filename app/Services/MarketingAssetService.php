<?php

namespace App\Services;

use App\Models\MarketingAsset;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class MarketingAssetService
{
    public function store(array $data, UploadedFile $file): MarketingAsset
    {
        $tenantId = app(TenantService::class)->id();
        $path = $file->store("tenants/{$tenantId}/marketing-assets", 'public');

        return MarketingAsset::create([
            ...$data,
            'tenant_id' => $tenantId,
            'file_path' => $path,
            'file_name' => $file->getClientOriginalName(),
            'mime_type' => $file->getMimeType(),
            'file_size' => $file->getSize(),
            'tags' => $this->parseTags($data['tags'] ?? null),
            'created_by' => Auth::id(),
        ]);
    }

    public function update(MarketingAsset $asset, array $data, ?UploadedFile $file = null): MarketingAsset
    {
        if ($file) {
            Storage::disk('public')->delete($asset->file_path);
            $data['file_path'] = $file->store("tenants/{$asset->tenant_id}/marketing-assets", 'public');
            $data['file_name'] = $file->getClientOriginalName();
            $data['mime_type'] = $file->getMimeType();
            $data['file_size'] = $file->getSize();
        }

        $data['tags'] = $this->parseTags($data['tags'] ?? null);
        $asset->update($data);

        return $asset;
    }

    public function delete(MarketingAsset $asset): void
    {
        Storage::disk('public')->delete($asset->file_path);
        $asset->delete();
    }

    private function parseTags(null|string|array $tags): array
    {
        if (is_array($tags)) {
            return $tags;
        }

        return collect(explode(',', (string) $tags))
            ->map(fn ($tag) => Str::of($tag)->trim()->toString())
            ->filter()
            ->values()
            ->all();
    }
}
