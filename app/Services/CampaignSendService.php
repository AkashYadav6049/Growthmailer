<?php

namespace App\Services;

use App\Jobs\SendCampaignEmailJob;
use App\Models\Campaign;
use App\Models\SmtpSetting;

class CampaignSendService
{
    public function queue(Campaign $campaign): int
    {
        $setting = SmtpSetting::where('is_active', true)->latest()->firstOrFail();
        $pending = $campaign->campaignLeads()
            ->where('status', 'Pending')
            ->whereNotNull('email')
            ->whereHas('lead', fn ($query) => $query->where('status', '!=', 'Unsubscribed'))
            ->limit($setting->daily_send_limit)
            ->get();

        foreach ($pending as $index => $campaignLead) {
            SendCampaignEmailJob::dispatch($campaignLead->id)->delay(now()->addSeconds($index * $setting->send_delay_seconds));
        }

        $campaign->update(['status' => 'Sending']);

        return $pending->count();
    }
}
