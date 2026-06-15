<?php

namespace App\Jobs;

use App\Mail\ReplyDraftEmail;
use App\Models\ReplyDraft;
use App\Models\SmtpSetting;
use App\Models\Tenant;
use App\Services\DynamicMailConfigService;
use App\Services\TenantService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Mail;

class SendReplyDraftEmailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(public int $replyDraftId)
    {
    }

    public function handle(DynamicMailConfigService $mailConfig, TenantService $tenantService): void
    {
        $draft = ReplyDraft::withoutGlobalScopes()->with(['lead', 'incomingEmail'])->findOrFail($this->replyDraftId);
        $tenant = Tenant::find($draft->tenant_id);

        if ($tenant) {
            $tenantService->set($tenant);
        }

        $setting = SmtpSetting::withoutGlobalScopes()->where('tenant_id', $draft->tenant_id)->where('is_active', true)->latest()->firstOrFail();
        $to = $draft->lead?->email ?: $draft->incomingEmail->from_email;

        $mailConfig->apply($setting);
        Mail::to($to)->send(new ReplyDraftEmail($draft));

        $draft->update(['status' => 'Sent', 'sent_at' => now()]);
        $draft->lead?->update(['last_contact_date' => today()]);
    }
}
