<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;

class SmtpSetting extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'mailer',
        'host',
        'port',
        'username',
        'password',
        'encryption',
        'from_address',
        'from_name',
        'is_active',
        'daily_send_limit',
        'send_delay_seconds',
        'sent_today',
        'last_sent_date',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'daily_send_limit' => 'integer',
        'send_delay_seconds' => 'integer',
        'sent_today' => 'integer',
        'last_sent_date' => 'date',
    ];
}
