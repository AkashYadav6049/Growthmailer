<?php

namespace App\Http\Controllers;

use App\Models\AutomationSequence;
use App\Models\AutomationStep;
use Illuminate\Http\Request;

class AutomationSequenceController extends Controller
{
    public function index()
    {
        return view('outreach.automations.index', [
            'sequences' => AutomationSequence::withCount('steps')->latest()->paginate(15),
        ]);
    }

    public function create()
    {
        return view('outreach.automations.create', [
            'sequence' => new AutomationSequence(['status' => 'Active', 'max_steps' => 3, 'stop_on_reply' => true, 'stop_on_unsubscribe' => true]),
            'steps' => collect(range(1, 3))->map(fn ($order) => new AutomationStep(['step_order' => $order, 'delay_days' => $order === 1 ? 0 : 3])),
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $sequence = AutomationSequence::create($data['sequence']);
        $this->syncSteps($sequence, $data['steps']);

        return redirect()->route('outreach.automations.index')->with('success', 'Automation sequence created.');
    }

    public function edit(AutomationSequence $sequence)
    {
        $existing = $sequence->steps()->get()->keyBy('step_order');
        $steps = collect(range(1, max(3, $sequence->max_steps)))->map(function ($order) use ($existing) {
            return $existing->get($order) ?: new AutomationStep(['step_order' => $order, 'delay_days' => $order === 1 ? 0 : 3]);
        });

        return view('outreach.automations.edit', compact('sequence', 'steps'));
    }

    public function update(Request $request, AutomationSequence $sequence)
    {
        $data = $this->validated($request);
        $sequence->update($data['sequence']);
        $this->syncSteps($sequence, $data['steps']);

        return redirect()->route('outreach.automations.index')->with('success', 'Automation sequence updated.');
    }

    private function validated(Request $request): array
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'type' => ['nullable', 'string', 'max:255'],
            'status' => ['required', 'in:Active,Paused'],
            'max_steps' => ['required', 'integer', 'min:1', 'max:10'],
            'stop_on_reply' => ['nullable', 'boolean'],
            'stop_on_unsubscribe' => ['nullable', 'boolean'],
            'steps' => ['required', 'array'],
            'steps.*.step_order' => ['required', 'integer', 'min:1'],
            'steps.*.delay_days' => ['required', 'integer', 'min:0', 'max:365'],
            'steps.*.subject' => ['nullable', 'string', 'max:255'],
            'steps.*.body' => ['nullable', 'string'],
            'steps.*.template_type' => ['nullable', 'string', 'max:255'],
            'steps.*.use_ai' => ['nullable', 'boolean'],
        ]);

        return [
            'sequence' => [
                'name' => $validated['name'],
                'type' => $validated['type'] ?? null,
                'status' => $validated['status'],
                'max_steps' => $validated['max_steps'],
                'stop_on_reply' => $request->boolean('stop_on_reply'),
                'stop_on_unsubscribe' => $request->boolean('stop_on_unsubscribe'),
            ],
            'steps' => $validated['steps'],
        ];
    }

    private function syncSteps(AutomationSequence $sequence, array $steps): void
    {
        $kept = [];

        foreach ($steps as $step) {
            if ((int) $step['step_order'] > $sequence->max_steps || blank($step['subject']) && blank($step['body'])) {
                continue;
            }

            $model = AutomationStep::updateOrCreate([
                'automation_sequence_id' => $sequence->id,
                'step_order' => $step['step_order'],
            ], [
                'delay_days' => $step['delay_days'] ?? 3,
                'subject' => $step['subject'] ?: null,
                'body' => $step['body'] ?: 'Following up to see if this is relevant.',
                'template_type' => $step['template_type'] ?: null,
                'use_ai' => ! empty($step['use_ai']),
            ]);

            $kept[] = $model->id;
        }

        $sequence->steps()->whereNotIn('id', $kept)->delete();
    }
}
