<?php

namespace App\Services;

use App\Models\AutomationSequence;
use App\Models\Lead;
use App\Models\LeadAutomation;

class AutomationService
{
    public function start(Lead $lead, AutomationSequence $sequence, ?int $campaignId = null): LeadAutomation
    {
        $firstStep = $sequence->steps()->orderBy('step_order')->first();

        return LeadAutomation::updateOrCreate([
            'lead_id' => $lead->id,
            'automation_sequence_id' => $sequence->id,
            'campaign_id' => $campaignId,
        ], [
            'current_step' => 0,
            'status' => 'Active',
            'next_run_at' => now()->addDays($firstStep?->delay_days ?? 0),
            'stopped_reason' => null,
        ]);
    }
}
