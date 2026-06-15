<?php

namespace App\Console\Commands;

use App\Models\CampaignLead;
use App\Models\ImapSetting;
use App\Models\IncomingEmail;
use App\Models\Lead;
use App\Models\Tenant;
use App\Services\TenantService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Str;
use Webklex\PHPIMAP\ClientManager;

class CheckIncomingReplies extends Command
{
    protected $signature = 'outreach:check-incoming-replies {--limit=50}';

    protected $description = 'Check the connected IMAP inbox for replies and bounce notices.';

    public function handle(TenantService $tenantService): int
    {
        $total = 0;

        foreach (Tenant::where('status', 'active')->get() as $tenant) {
            $tenantService->set($tenant);
            $setting = ImapSetting::withoutGlobalScopes()->where('tenant_id', $tenant->id)->where('is_active', true)->latest()->first();

            if (! $setting) {
                continue;
            }

            $client = (new ClientManager())->make([
                'host' => $setting->host,
                'port' => $setting->port,
                'encryption' => $setting->encryption,
                'validate_cert' => true,
                'username' => $setting->username,
                'password' => Crypt::decryptString($setting->password),
                'protocol' => 'imap',
            ]);

            try {
                $client->connect();
                $folder = $client->getFolder($setting->folder ?: 'INBOX');

                if (! $folder) {
                    continue;
                }

                $query = $folder->query()->leaveUnread()->limit((int) $this->option('limit'));
                $messages = $setting->last_checked_at
                    ? $query->since($setting->last_checked_at->format('d-M-Y'))->get()
                    : $query->unseen()->get();

                foreach ($messages as $message) {
                    $from = $message->getFrom()->first();
                    $fromEmail = strtolower((string) ($from?->mail ?? ''));
                    $subject = Str::limit((string) $message->getSubject(), 255, '');
                    $bodyText = strip_tags((string) $message->getTextBody());
                    $snippet = Str::limit($bodyText, 500);

                    if (! $fromEmail) {
                        continue;
                    }

                    $isBounce = $this->isBounceMessage($fromEmail, $subject, $bodyText);
                    $lead = $isBounce
                        ? $this->findBouncedLead($bodyText . "\n" . $subject)
                        : Lead::whereRaw('lower(email) = ?', [$fromEmail])->first();
                    $campaignId = $lead ? CampaignLead::where('lead_id', $lead->id)->latest()->value('campaign_id') : null;
                    $messageId = (string) ($message->getMessageId()?->first() ?: $message->getUid());

                    $incoming = IncomingEmail::firstOrCreate([
                        'message_id' => $messageId,
                    ], [
                        'from_email' => $fromEmail,
                        'from_name' => $from?->personal,
                        'subject' => $subject,
                        'received_at' => $message->getDate()?->first()?->toDateTimeString(),
                        'lead_id' => $lead?->id,
                        'campaign_id' => $campaignId,
                        'snippet' => $snippet,
                        'is_processed' => (bool) $lead,
                    ]);

                    if ($lead && $incoming->wasRecentlyCreated && $isBounce) {
                        $this->markLeadBounced($lead, $bodyText);
                    } elseif ($lead && $incoming->wasRecentlyCreated) {
                        $lead->update(['status' => 'Replied']);
                        $lead->automations()->where('status', 'Active')->update([
                            'status' => 'Stopped',
                            'stopped_reason' => 'Reply received',
                        ]);
                    }

                    $total++;
                }

                $setting->update(['last_checked_at' => now()]);
                $client->disconnect();
            } catch (\Throwable $e) {
                $this->warn("IMAP check failed for tenant {$tenant->id}: {$e->getMessage()}");
            }
        }

        $this->info("Incoming emails checked: {$total}");
        return self::SUCCESS;
    }

    private function isBounceMessage(string $fromEmail, string $subject, string $body): bool
    {
        $haystack = Str::lower($fromEmail . ' ' . $subject . ' ' . $body);

        return Str::contains($haystack, [
            'mailer-daemon',
            'postmaster',
            'delivery status notification',
            'delivery failure',
            'undeliverable',
            'returned mail',
            'mail delivery failed',
            'recipient address rejected',
            'user unknown',
            'no such user',
            'mailbox unavailable',
            'address not found',
            '550 5.1.1',
            '550-5.1.1',
        ]);
    }

    private function findBouncedLead(string $text): ?Lead
    {
        $lowerText = Str::lower($text);

        return Lead::whereNotNull('email')
            ->get()
            ->first(fn (Lead $lead) => $lead->email && Str::contains($lowerText, Str::lower($lead->email)));
    }

    private function markLeadBounced(Lead $lead, string $bodyText): void
    {
        $lead->update([
            'status' => 'No Email Found',
            'email_verification_status' => 'Bounced / Mailbox Failed',
            'notes' => trim(($lead->notes ? $lead->notes . "\n\n" : '') . 'Bounce detected via IMAP on ' . now()->format('Y-m-d H:i') . '.'),
        ]);

        $lead->automations()->where('status', 'Active')->update([
            'status' => 'Stopped',
            'stopped_reason' => 'Bounce received',
        ]);

        $campaignLead = CampaignLead::where('lead_id', $lead->id)
            ->latest()
            ->first();

        $campaignLead?->update([
                'status' => 'Failed',
                'error_message' => 'Bounce received: mailbox appears unavailable.',
        ]);
    }
}
