<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class ImapSetting extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'host',
        'port',
        'encryption',
        'username',
        'password',
        'folder',
        'is_active',
        'sync_limit',
        'last_checked_at',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sync_limit' => 'integer',
        'last_checked_at' => 'datetime',
    ];
}
