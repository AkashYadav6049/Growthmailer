<?php

namespace App\Models;

use App\Models\Concerns\BelongsToTenant;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LeadAutomation extends Model
{
    use BelongsToTenant;

    public const STATUSES = ['Active', 'Paused', 'Completed', 'Stopped', 'Failed'];

    protected $fillable = [
        'lead_id',
        'campaign_id',
        'automation_sequence_id',
        'current_step',
        'status',
        'last_sent_at',
        'next_run_at',
        'stopped_reason',
    ];

    protected $casts = [
        'current_step' => 'integer',
        'last_sent_at' => 'datetime',
        'next_run_at' => 'datetime',
    ];

    public function lead(): BelongsTo
    {
        return $this->belongsTo(Lead::class);
    }

    public function campaign(): BelongsTo
    {
        return $this->belongsTo(Campaign::class);
    }

    public function sequence(): BelongsTo
    {
        return $this->belongsTo(AutomationSequence::class, 'automation_sequence_id');
    }
}
