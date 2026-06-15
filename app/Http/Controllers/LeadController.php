<?php

namespace App\Http\Controllers;

use App\Models\Lead;
use App\Models\AutomationSequence;
use App\Services\EmailFinderService;
use Illuminate\Http\Request;

class LeadController extends Controller
{
    public function index(Request $request)
    {
        $leads = Lead::query()
            ->when($request->search, function ($query, $search) {
                $query->where(function ($inner) use ($search) {
                    $inner->where('name', 'like', "%{$search}%")
                        ->orWhere('company', 'like', "%{$search}%")
                        ->orWhere('email', 'like', "%{$search}%")
                        ->orWhere('category', 'like', "%{$search}%");
                });
            })
            ->when($request->status, fn ($query, $status) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('outreach.leads.index', [
            'leads' => $leads,
            'statuses' => Lead::STATUSES,
            'categories' => Lead::CATEGORIES,
            'automationSequences' => AutomationSequence::where('status', 'Active')->latest()->get(),
        ]);
    }

    public function create()
    {
        return view('outreach.leads.create', [
            'lead' => new Lead(['status' => 'New']),
            'statuses' => Lead::STATUSES,
            'categories' => Lead::CATEGORIES,
        ]);
    }

    public function store(Request $request)
    {
        Lead::create($this->validated($request));

        return redirect()->route('outreach.leads.index')->with('success', 'Lead created.');
    }

    public function edit(Lead $lead)
    {
        return view('outreach.leads.edit', [
            'lead' => $lead,
            'statuses' => Lead::STATUSES,
            'categories' => Lead::CATEGORIES,
        ]);
    }

    public function update(Request $request, Lead $lead)
    {
        $lead->update($this->validated($request));

        return redirect()->route('outreach.leads.index')->with('success', 'Lead updated.');
    }

    public function destroy(Lead $lead)
    {
        $lead->delete();

        return redirect()->route('outreach.leads.index')->with('success', 'Lead deleted.');
    }

    public function autoFindEmailFree(Lead $lead, EmailFinderService $finder)
    {
        $result = $finder->autoFind($lead->website ?: $lead->domain, request('type', 'general'));

        $lead->update([
            'domain' => $result['domain'],
            'email' => $result['selectedEmail'] ?: $lead->email,
            'email_verification_status' => $result['confidence'],
            'suggested_emails' => $result['suggestedEmails'],
            'status' => $result['selectedEmail'] ? 'Email Found' : 'No Email Found',
        ]);

        $count = count($result['suggestedEmails']);
        $message = $result['selectedEmail']
            ? "{$result['note']}. {$count} role-based email suggestions generated."
            : $result['note'];

        return back()->with($result['selectedEmail'] ? 'success' : 'error', $message);
    }

    public function useSuggestedEmail(Request $request, Lead $lead)
    {
        $data = $request->validate([
            'email' => ['required', 'email', 'max:255'],
        ]);

        abort_unless(in_array($data['email'], $lead->suggested_emails ?? [], true), 422, 'Email is not in this lead suggestion list.');

        $lead->update([
            'email' => $data['email'],
            'status' => 'Email Found',
        ]);

        return back()->with('success', 'Suggested email selected for this lead.');
    }

    public function markEmailSent(Lead $lead)
    {
        $lead->update([
            'status' => 'Email Sent',
            'last_contact_date' => today(),
            'follow_up_date' => today()->addDays(3),
        ]);

        return back()->with('success', 'Lead marked as email sent.');
    }

    public function markFollowUpSent(Lead $lead)
    {
        $lead->update([
            'status' => 'Follow Up Sent',
            'last_contact_date' => today(),
            'follow_up_date' => today()->addDays(5),
        ]);

        return back()->with('success', 'Lead marked as follow-up sent.');
    }

    public function markStatus(Lead $lead, string $status)
    {
        abort_unless(in_array($status, ['Replied', 'Closed', 'Unsubscribed'], true), 404);

        $lead->update(['status' => $status]);

        return back()->with('success', "Lead marked {$status}.");
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['nullable', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'title' => ['nullable', 'string', 'max:255'],
            'website' => ['nullable', 'string', 'max:255'],
            'domain' => ['nullable', 'string', 'max:255'],
            'linkedin_url' => ['nullable', 'url', 'max:255'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'string', 'max:255'],
            'source' => ['nullable', 'string', 'max:255'],
            'status' => ['nullable', 'string', 'max:255'],
            'last_contact_date' => ['nullable', 'date'],
            'follow_up_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ]);
    }
}
