<?php

namespace App\Models\Concerns;

use App\Services\TenantService;
use Illuminate\Database\Eloquent\Builder;

trait BelongsToTenant
{
    protected static function bootBelongsToTenant(): void
    {
        static::creating(function ($model) {
            if (! $model->tenant_id) {
                $model->tenant_id = app(TenantService::class)->id();
            }
        });

        static::addGlobalScope('tenant', function (Builder $builder) {
            if ($tenantId = app(TenantService::class)->id()) {
                $builder->where($builder->getModel()->getTable() . '.tenant_id', $tenantId);
            }
        });
    }

    public function initializeBelongsToTenant(): void
    {
        if (! in_array('tenant_id', $this->fillable, true)) {
            $this->fillable[] = 'tenant_id';
        }
    }
}
