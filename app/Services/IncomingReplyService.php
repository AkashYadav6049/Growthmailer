<?php

namespace App\Services;

use App\Models\IncomingEmail;
use App\Models\Lead;

class IncomingReplyService
{
    public function process(IncomingEmail $incomingEmail): void
    {
        $lead = $incomingEmail->lead ?: Lead::whereRaw('lower(email) = ?', [strtolower($incomingEmail->from_email)])->first();

        if (! $lead) {
            return;
        }

        $lead->update(['status' => 'Replied']);
        $lead->automations()->where('status', 'Active')->update([
            'status' => 'Stopped',
            'stopped_reason' => 'Reply received',
        ]);

        $incomingEmail->update([
            'lead_id' => $lead->id,
            'is_processed' => true,
        ]);
    }
}
