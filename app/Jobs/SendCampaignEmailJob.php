<?php

namespace App\Jobs;

use App\Mail\CampaignEmail;
use App\Models\CampaignLead;
use App\Models\LeadAutomation;
use App\Models\SmtpSetting;
use App\Models\Tenant;
use App\Services\DynamicMailConfigService;
use App\Services\PlanLimitService;
use App\Services\TenantService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendCampaignEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $campaignLeadId)
    {
    }

    public function handle(DynamicMailConfigService $config, TenantService $tenantService, PlanLimitService $limits): void
    {
        $campaignLead = CampaignLead::withoutGlobalScopes()->with(['campaign', 'lead'])->findOrFail($this->campaignLeadId);
        $tenant = Tenant::find($campaignLead->tenant_id);

        if ($tenant) {
            $tenantService->set($tenant);
            if (! $limits->canSendEmail($tenant)) {
                $campaignLead->update(['status' => 'Failed', 'error_message' => 'Daily email limit reached.']);
                return;
            }
        }

        $setting = SmtpSetting::withoutGlobalScopes()
            ->where('tenant_id', $campaignLead->tenant_id)
            ->where('is_active', true)
            ->latest()
            ->firstOrFail();

        if (! $campaignLead->email || $campaignLead->lead->status === 'Unsubscribed') {
            $campaignLead->update(['status' => 'Skipped', 'error_message' => 'Missing email or unsubscribed lead.']);
            return;
        }

        try {
            $config->apply($setting);
            $campaignLead->loadMissing('campaign.headerAsset');
            Mail::to($campaignLead->email)->send(new CampaignEmail(
                $campaignLead->campaign->subject,
                $campaignLead->campaign->body,
                $campaignLead->campaign->headerAsset?->url
            ));

            $campaignLead->update([
                'status' => 'Sent',
                'sent_at' => now(),
                'follow_up_date' => today()->addDays(3),
                'error_message' => null,
            ]);

            $campaignLead->lead->update([
                'status' => 'Email Sent',
                'last_contact_date' => today(),
                'follow_up_date' => today()->addDays(3),
            ]);

            $campaignLead->campaign()->increment('sent_count');
            $setting->update([
                'sent_today' => $setting->last_sent_date?->isToday() ? $setting->sent_today + 1 : 1,
                'last_sent_date' => today(),
            ]);
            $this->startAutomation($campaignLead);
            $this->refreshCampaignStatus($campaignLead);
        } catch (\Throwable $e) {
            $campaignLead->update([
                'status' => 'Failed',
                'error_message' => $e->getMessage(),
            ]);
            $campaignLead->campaign()->increment('failed_count');
            $this->refreshCampaignStatus($campaignLead);

            throw $e;
        }
    }

    private function refreshCampaignStatus(CampaignLead $campaignLead): void
    {
        $campaign = $campaignLead->campaign()->first();
        $pending = $campaign->campaignLeads()->where('status', 'Pending')->count();

        if ($pending === 0) {
            $campaign->update(['status' => 'Sent']);
        }
    }

    private function startAutomation(CampaignLead $campaignLead): void
    {
        $campaign = $campaignLead->campaign()->with('automationSequence.steps')->first();
        $sequence = $campaign->automationSequence;

        if (! $sequence || $sequence->status !== 'Active') {
            return;
        }

        $nextStep = $sequence->steps->firstWhere('step_order', 2);

        if (! $nextStep) {
            return;
        }

        LeadAutomation::firstOrCreate([
            'lead_id' => $campaignLead->lead_id,
            'campaign_id' => $campaignLead->campaign_id,
            'automation_sequence_id' => $sequence->id,
        ], [
            'current_step' => 1,
            'status' => 'Active',
            'last_sent_at' => now(),
            'next_run_at' => now()->addDays($nextStep->delay_days),
        ]);
    }
}
