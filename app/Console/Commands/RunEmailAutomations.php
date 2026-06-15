<?php

namespace App\Console\Commands;

use App\Mail\CampaignEmail;
use App\Models\LeadAutomation;
use App\Models\SmtpSetting;
use App\Models\Tenant;
use App\Services\AiTemplateService;
use App\Services\DynamicMailConfigService;
use App\Services\EmailTemplateService;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;

class RunEmailAutomations extends Command
{
    protected $signature = 'outreach:run-email-automations {--limit=100}';

    protected $description = 'Send due outreach automation follow-up emails.';

    public function handle(DynamicMailConfigService $mailConfig, AiTemplateService $ai, EmailTemplateService $templates, TenantService $tenantService): int
    {
        $totalSent = 0;

        foreach (Tenant::where('status', 'active')->get() as $tenant) {
            $tenantService->set($tenant);
            $smtp = SmtpSetting::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('is_active', true)->latest()->first();

            if (! $smtp) {
                continue;
            }

            $automations = LeadAutomation::withoutGlobalScopes()->with(['lead', 'campaign', 'sequence.steps'])
                ->where('tenant_id', $tenant->id)
                ->where('status', 'Active')
                ->whereNotNull('next_run_at')
                ->where('next_run_at', '<=', now())
                ->limit(min((int) $this->option('limit'), $smtp->daily_send_limit))
                ->get();

            foreach ($automations as $index => $automation) {
                if ($this->shouldStop($automation)) {
                    continue;
                }

                $nextOrder = $automation->current_step + 1;
                $step = $automation->sequence->steps->firstWhere('step_order', $nextOrder);

                if (! $step || $nextOrder > $automation->sequence->max_steps) {
                    $automation->update(['status' => 'Completed', 'next_run_at' => null]);
                    continue;
                }

                try {
                    if ($smtp->send_delay_seconds > 0 && $index > 0) {
                        sleep($smtp->send_delay_seconds);
                    }

                    $content = $this->contentForStep($automation, $step, $ai, $templates);

                    $mailConfig->apply($smtp);
                    Mail::to($automation->lead->email)->send(new CampaignEmail($content['subject'], $content['body']));

                    $nextStep = $automation->sequence->steps->firstWhere('step_order', $nextOrder + 1);
                    $automation->update([
                        'current_step' => $nextOrder,
                        'last_sent_at' => now(),
                        'next_run_at' => $nextStep ? now()->addDays($nextStep->delay_days) : null,
                        'status' => $nextStep ? 'Active' : 'Completed',
                    ]);

                    $automation->lead->update([
                        'status' => 'Follow Up Sent',
                        'last_contact_date' => today(),
                        'follow_up_date' => $nextStep ? today()->addDays($nextStep->delay_days) : null,
                    ]);

                    $totalSent++;
                } catch (\Throwable $e) {
                    $automation->update([
                        'status' => 'Failed',
                        'stopped_reason' => $e->getMessage(),
                    ]);
                }
            }
        }

        $this->info("Automation emails sent: {$totalSent}");
        return self::SUCCESS;
    }

    private function shouldStop(LeadAutomation $automation): bool
    {
        if (! $automation->lead || ! $automation->lead->email) {
            $automation->update(['status' => 'Stopped', 'stopped_reason' => 'Lead missing email']);
            return true;
        }

        if (in_array($automation->lead->status, ['Replied', 'Converted', 'Closed', 'Rejected', 'Unsubscribed'], true)) {
            $automation->update(['status' => 'Stopped', 'stopped_reason' => 'Lead status is ' . $automation->lead->status]);
            return true;
        }

        return false;
    }

    private function contentForStep(LeadAutomation $automation, $step, AiTemplateService $ai, EmailTemplateService $templates): array
    {
        $fallback = [
            'subject' => $step->subject ?: 'Following up',
            'body' => $step->body,
        ];

        if (! $step->use_ai) {
            return $fallback;
        }

        $lead = $automation->lead;

        try {
            $generated = $ai->generate([
                'type' => $step->template_type ?: 'follow_up',
                'mode' => 'ai',
                'company' => $lead->company,
                'leadName' => $lead->name,
                'leadTitle' => $lead->title,
                'service' => $automation->campaign?->type ?: 'follow-up',
                'tone' => 'professional',
                'language' => 'English',
                'extraContext' => "Automation step {$step->step_order}. Base subject: {$step->subject}. Base body: {$step->body}",
            ]);

            return [
                'subject' => $generated['subject'],
                'body' => $generated['body'],
            ];
        } catch (\Throwable $e) {
            return $fallback['body'] ? $fallback : $templates->generateFree([
                'type' => 'follow_up',
                'company' => $lead->company,
                'leadName' => $lead->name,
                'service' => $automation->campaign?->type ?: 'follow-up',
            ]);
        }
    }
}
