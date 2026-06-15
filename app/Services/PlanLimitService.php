<?php

namespace App\Services;

use App\Models\AiSetting;
use App\Models\Campaign;
use App\Models\Lead;
use App\Models\SmtpSetting;
use App\Models\Tenant;

class PlanLimitService
{
    public function canCreateLead(Tenant $tenant): bool
    {
        return $this->underLimit($tenant->plan?->max_leads, Lead::where('tenant_id', $tenant->id)->count());
    }

    public function canCreateCampaign(Tenant $tenant): bool
    {
        $count = Campaign::where('tenant_id', $tenant->id)
            ->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])
            ->count();

        return $this->underLimit($tenant->plan?->max_campaigns_per_month, $count);
    }

    public function canSendEmail(Tenant $tenant): bool
    {
        $smtp = SmtpSetting::where('tenant_id', $tenant->id)->where('is_active', true)->latest()->first();
        $sentToday = $smtp?->last_sent_date?->isToday() ? $smtp->sent_today : 0;
        $planLimit = $tenant->plan?->max_emails_per_day;
        $smtpLimit = $smtp?->daily_send_limit;
        $limit = collect([$planLimit, $smtpLimit])->filter(fn ($value) => $value !== null)->min();

        return $this->underLimit($limit, $sentToday);
    }

    public function canUseAi(Tenant $tenant): bool
    {
        $used = AiSetting::where('tenant_id', $tenant->id)->sum('used_today');

        return $this->underLimit($tenant->plan?->max_ai_requests_per_month, $used);
    }

    public function getUsage(Tenant $tenant): array
    {
        return [
            'leads' => Lead::where('tenant_id', $tenant->id)->count(),
            'campaigns_this_month' => Campaign::where('tenant_id', $tenant->id)->whereBetween('created_at', [now()->startOfMonth(), now()->endOfMonth()])->count(),
            'emails_sent_today' => SmtpSetting::where('tenant_id', $tenant->id)->sum('sent_today'),
            'ai_used_today' => AiSetting::where('tenant_id', $tenant->id)->sum('used_today'),
            'plan' => $tenant->plan,
        ];
    }

    private function underLimit(?int $limit, int $used): bool
    {
        return $limit === null || $used < $limit;
    }
}
