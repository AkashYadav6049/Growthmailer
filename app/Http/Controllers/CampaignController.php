<?php

namespace App\Http\Controllers;

use App\Jobs\SendCampaignEmailJob;
use App\Models\AutomationSequence;
use App\Models\Campaign;
use App\Models\CampaignLead;
use App\Models\EmailTemplate;
use App\Models\Lead;
use App\Models\MarketingAsset;
use App\Models\SmtpSetting;
use Illuminate\Http\Request;

class CampaignController extends Controller
{
    public function index()
    {
        return view('outreach.campaigns.index', [
            'campaigns' => Campaign::latest()->paginate(15),
        ]);
    }

    public function create(Request $request)
    {
        $leads = Lead::query()
            ->when($request->category, fn ($query, $category) => $query->where('category', $category))
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->whereNotNull('email')
            ->where('status', '!=', 'Unsubscribed')
            ->latest()
            ->limit(200)
            ->get();

        return view('outreach.campaigns.create', [
            'leads' => $leads,
            'statuses' => Lead::STATUSES,
            'categories' => Lead::CATEGORIES,
            'automationSequences' => AutomationSequence::where('status', 'Active')->latest()->get(),
            'marketingAssets' => MarketingAsset::where('status', 'active')->latest()->get(),
            'emailTemplates' => EmailTemplate::where('is_active', true)->latest()->get(),
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'template_id' => ['nullable', 'exists:email_templates,id'],
            'automation_sequence_id' => ['nullable', 'exists:automation_sequences,id'],
            'header_asset_id' => ['nullable', 'exists:marketing_assets,id'],
            'subject' => ['nullable', 'string', 'max:255'],
            'body' => ['nullable', 'string'],
            'lead_ids' => ['nullable', 'array'],
            'lead_ids.*' => ['integer', 'exists:leads,id'],
            'send_now' => ['nullable', 'boolean'],
        ]);

        if (! filled($data['subject'] ?? null) || ! filled($data['body'] ?? null)) {
            $template = ! empty($data['template_id']) ? EmailTemplate::find($data['template_id']) : null;

            if ($template) {
                $data['subject'] = filled($data['subject'] ?? null) ? $data['subject'] : $template->subject;
                $data['body'] = filled($data['body'] ?? null) ? $data['body'] : $template->body;
            }
        }

        if (! filled($data['subject'] ?? null) || ! filled($data['body'] ?? null)) {
            return back()
                ->withInput()
                ->with('error', 'Please add a subject and body, or select a saved template.');
        }

        $campaign = Campaign::create([
            'name' => $data['name'],
            'type' => $data['type'] ?? null,
            'automation_sequence_id' => $data['automation_sequence_id'] ?? null,
            'header_asset_id' => $data['header_asset_id'] ?? null,
            'subject' => $data['subject'],
            'body' => $data['body'],
            'status' => 'Draft',
        ]);
        $this->attachLeads($campaign, $data['lead_ids'] ?? []);

        if ($request->boolean('send_now')) {
            return $this->send($campaign);
        }

        return redirect()->route('outreach.campaigns.show', $campaign)->with('success', 'Campaign draft saved.');
    }

    public function show(Campaign $campaign)
    {
        return view('outreach.campaigns.show', [
            'campaign' => $campaign->load(['campaignLeads.lead', 'automationSequence']),
            'availableLeads' => Lead::whereNotNull('email')->where('status', '!=', 'Unsubscribed')->latest()->limit(100)->get(),
        ]);
    }

    public function edit(Campaign $campaign)
    {
        return view('outreach.campaigns.edit', [
            'campaign' => $campaign,
            'automationSequences' => AutomationSequence::where('status', 'Active')->latest()->get(),
            'marketingAssets' => MarketingAsset::where('status', 'active')->latest()->get(),
        ]);
    }

    public function update(Request $request, Campaign $campaign)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'automation_sequence_id' => ['nullable', 'exists:automation_sequences,id'],
            'header_asset_id' => ['nullable', 'exists:marketing_assets,id'],
            'subject' => ['required', 'string', 'max:255'],
            'body' => ['required', 'string'],
            'scheduled_at' => ['nullable', 'date'],
        ]);

        $campaign->update($data);

        return redirect()->route('outreach.campaigns.show', $campaign)->with('success', 'Campaign updated.');
    }

    public function addLeads(Request $request, Campaign $campaign)
    {
        $data = $request->validate([
            'lead_ids' => ['required', 'array'],
            'lead_ids.*' => ['integer', 'exists:leads,id'],
        ]);

        $this->attachLeads($campaign, $data['lead_ids']);

        return back()->with('success', 'Leads added to campaign.');
    }

    public function send(Campaign $campaign)
    {
        $setting = SmtpSetting::where('is_active', true)->latest()->first();

        if (! $setting) {
            return back()->with('error', 'Add an active SMTP setting before sending.');
        }

        $pending = $campaign->campaignLeads()
            ->where('status', 'Pending')
            ->whereNotNull('email')
            ->whereHas('lead', fn ($query) => $query->where('status', '!=', 'Unsubscribed'))
            ->limit($setting->daily_send_limit)
            ->get();

        foreach ($pending as $index => $campaignLead) {
            SendCampaignEmailJob::dispatch($campaignLead->id)
                ->delay(now()->addSeconds($index * $setting->send_delay_seconds));
        }

        $campaign->update([
            'status' => 'Queued',
            'total_recipients' => $campaign->campaignLeads()->count(),
        ]);

        return redirect()->route('outreach.campaigns.show', $campaign)->with('success', "Queued {$pending->count()} campaign emails.");
    }

    public function pause(Campaign $campaign)
    {
        $campaign->update(['status' => 'Paused']);

        return back()->with('success', 'Campaign paused.');
    }

    public function resume(Campaign $campaign)
    {
        $campaign->update(['status' => 'Ready']);

        return back()->with('success', 'Campaign resumed.');
    }

    private function attachLeads(Campaign $campaign, array $leadIds): void
    {
        $leads = Lead::whereIn('id', $leadIds)->whereNotNull('email')->where('status', '!=', 'Unsubscribed')->get();

        foreach ($leads as $lead) {
            CampaignLead::firstOrCreate([
                'campaign_id' => $campaign->id,
                'lead_id' => $lead->id,
            ], [
                'email' => $lead->email,
                'status' => 'Pending',
            ]);
        }

        $campaign->update(['total_recipients' => $campaign->campaignLeads()->count()]);
    }
}
