<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tenant extends Model
{
    public const BUSINESS_TYPES = [
        'agency',
        'hr_recruitment',
        'restaurant',
        'clinic',
        'real_estate',
        'ecommerce',
        'education',
        'consulting',
        'local_business',
        'other',
    ];

    protected $fillable = [
        'name',
        'slug',
        'business_type',
        'owner_name',
        'owner_email',
        'phone',
        'website',
        'logo',
        'status',
        'plan_id',
        'trial_ends_at',
        'subscription_status',
        'settings',
    ];

    protected $casts = [
        'settings' => 'array',
        'trial_ends_at' => 'datetime',
    ];

    public function plan(): BelongsTo
    {
        return $this->belongsTo(Plan::class);
    }

    public function users(): HasMany
    {
        return $this->hasMany(TenantUser::class);
    }
}
