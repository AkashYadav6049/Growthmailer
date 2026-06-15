<?php

namespace App\Http\Controllers;

use App\Models\AutomationSequence;
use App\Models\Lead;
use App\Models\LeadAutomation;
use Illuminate\Http\Request;

class LeadAutomationController extends Controller
{
    public function start(Request $request, Lead $lead)
    {
        $data = $request->validate([
            'automation_sequence_id' => ['required', 'exists:automation_sequences,id'],
        ]);

        $sequence = AutomationSequence::with('steps')->findOrFail($data['automation_sequence_id']);
        $firstStep = $sequence->steps->firstWhere('step_order', 1);

        LeadAutomation::updateOrCreate([
            'lead_id' => $lead->id,
            'automation_sequence_id' => $sequence->id,
            'status' => 'Active',
        ], [
            'current_step' => 0,
            'last_sent_at' => null,
            'next_run_at' => now()->addDays($firstStep?->delay_days ?? 0),
            'stopped_reason' => null,
        ]);

        return back()->with('success', 'Automation started for lead.');
    }

    public function stop(Lead $lead)
    {
        $lead->automations()->where('status', 'Active')->update([
            'status' => 'Stopped',
            'stopped_reason' => 'Stopped manually',
        ]);

        return back()->with('success', 'Active automations stopped for lead.');
    }
}
