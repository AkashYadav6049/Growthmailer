<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Campaign extends Model
{
    use BelongsToTenant;

    protected $fillable = [
        'name',
        'type',
        'automation_sequence_id',
        'subject',
        'body',
        'status',
        'header_asset_id',
        'total_recipients',
        'sent_count',
        'failed_count',
        'scheduled_at',
    ];

    protected $casts = [
        'scheduled_at' => 'datetime',
    ];

    public function campaignLeads(): HasMany
    {
        return $this->hasMany(CampaignLead::class);
    }

    public function automationSequence()
    {
        return $this->belongsTo(AutomationSequence::class);
    }

    public function headerAsset()
    {
        return $this->belongsTo(MarketingAsset::class, 'header_asset_id');
    }

    public function leads(): BelongsToMany
    {
        return $this->belongsToMany(Lead::class, 'campaign_leads')
            ->withPivot(['email', 'status', 'sent_at', 'follow_up_date', 'error_message'])
            ->withTimestamps();
    }
}
