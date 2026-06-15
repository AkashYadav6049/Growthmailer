<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CampaignLead extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'campaign_id',
        'lead_id',
        'email',
        'status',
        'sent_at',
        'follow_up_date',
        'error_message',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'follow_up_date' => 'date',
    ];

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }
}
