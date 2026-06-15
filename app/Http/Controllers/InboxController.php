<?php

namespace App\Http\Controllers;

use App\Mail\CampaignEmail;
use App\Models\IncomingEmail;
use App\Models\ReplyDraft;
use App\Models\SmtpSetting;
use App\Services\AiTemplateService;
use App\Services\DynamicMailConfigService;
use App\Services\EmailTemplateService;
use Illuminate\Support\Facades\Mail;

class InboxController extends Controller
{
    public function index()
    {
        return view('outreach.inbox.index', [
            'incomingEmails' => IncomingEmail::with(['lead', 'campaign', 'replyDrafts'])->latest('received_at')->paginate(20),
        ]);
    }

    public function markReplied(IncomingEmail $incomingEmail)
    {
        if ($incomingEmail->lead) {
            $incomingEmail->lead->update(['status' => 'Replied']);
            $incomingEmail->lead->automations()->where('status', 'Active')->update([
                'status' => 'Stopped',
                'stopped_reason' => 'Marked replied from inbox',
            ]);
        }

        $incomingEmail->update(['is_processed' => true]);

        return back()->with('success', 'Incoming email marked as replied.');
    }

    public function generateReplyDraft(IncomingEmail $incomingEmail, AiTemplateService $ai, EmailTemplateService $templates)
    {
        $lead = $incomingEmail->lead;
        $leadName = $lead?->name ?: $incomingEmail->from_name ?: 'there';
        $senderName = config('mail.from.name', 'Your Team');
        $data = [
            'type' => 'custom',
            'senderName' => $senderName,
            'company' => $lead?->company,
            'leadName' => $leadName,
            'service' => 'a helpful reply to the incoming email',
            'tone' => 'professional',
            'language' => 'English',
            'extraContext' => "Incoming subject: {$incomingEmail->subject}\nIncoming message snippet: {$incomingEmail->snippet}\nGenerate a helpful reply draft. Do not send automatically.",
        ];

        try {
            $generated = $ai->generate($data);
        } catch (\Throwable $e) {
            $generated = $templates->fallbackResponse($data, 'AI unavailable, generated a simple reply draft.');
            $generated['subject'] = 'Re: ' . ($incomingEmail->subject ?: 'Your message');
            $generated['body'] = "Hi {$leadName},\n\nThank you for your reply. I appreciate you getting back to me. I will review your message and follow up with the right details shortly.\n\nBest regards,\n{$senderName}";
        }

        ReplyDraft::create([
            'incoming_email_id' => $incomingEmail->id,
            'lead_id' => $lead?->id,
            'subject' => $generated['subject'],
            'body' => $generated['body'],
            'status' => 'Draft',
        ]);

        return back()->with('success', 'Reply draft generated for review.');
    }

    public function sendReplyDraft(ReplyDraft $replyDraft, DynamicMailConfigService $mailConfig)
    {
        $setting = SmtpSetting::where('is_active', true)->latest()->first();

        if (! $setting) {
            return back()->with('error', 'Add an active SMTP setting before sending replies.');
        }

        $replyDraft->load(['lead', 'incomingEmail']);
        $to = $replyDraft->lead?->email ?: $replyDraft->incomingEmail->from_email;

        try {
            $mailConfig->apply($setting);
            Mail::to($to)->send(new CampaignEmail($replyDraft->subject, $replyDraft->body));
        } catch (\Throwable $e) {
            return back()->with('error', 'Reply send failed: ' . $e->getMessage());
        }

        $replyDraft->update([
            'status' => 'Sent',
            'sent_at' => now(),
        ]);

        if ($replyDraft->lead) {
            $replyDraft->lead->update(['last_contact_date' => today()]);
        }

        return back()->with('success', 'Reply sent.');
    }
}
