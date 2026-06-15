<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class AiSetting extends Model
{
    use BelongsToTenant;

    public const PROVIDERS = ['openai', 'gemini', 'claude', 'custom'];

    protected $fillable = [
        'tenant_id',
        'provider',
        'api_key',
        'model',
        'base_url',
        'is_active',
        'daily_request_limit',
        'used_today',
        'last_used_date',
        'temperature',
        'max_tokens',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'daily_request_limit' => 'integer',
        'used_today' => 'integer',
        'last_used_date' => 'date',
        'temperature' => 'decimal:2',
        'max_tokens' => 'integer',
    ];
}
