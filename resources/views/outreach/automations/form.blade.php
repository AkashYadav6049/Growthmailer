<div class="alert alert-warning">
    Keep follow-ups limited and relevant. Every automated email uses the global unsubscribe footer.
</div>

<div class="row g-3">
    <div class="col-md-5">
        <label class="form-label">Sequence Name</label>
        <input class="form-control" name="name" value="{{ old('name', $sequence->name) }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Type</label>
        <input class="form-control" name="type" value="{{ old('type', $sequence->type) }}">
    </div>
    <div class="col-md-2">
        <label class="form-label">Status</label>
        <select class="form-select" name="status">
            <option value="Active" @selected(old('status', $sequence->status) === 'Active')>Active</option>
            <option value="Paused" @selected(old('status', $sequence->status) === 'Paused')>Paused</option>
        </select>
    </div>
    <div class="col-md-2">
        <label class="form-label">Max Steps</label>
        <input type="number" class="form-control" name="max_steps" value="{{ old('max_steps', $sequence->max_steps ?: 3) }}" min="1" max="10" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Stop on Reply</label>
        <select class="form-select" name="stop_on_reply">
            <option value="1" @selected(old('stop_on_reply', $sequence->stop_on_reply ?? true))>Yes</option>
            <option value="0" @selected(! old('stop_on_reply', $sequence->stop_on_reply ?? true))>No</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label">Stop on Unsubscribe</label>
        <select class="form-select" name="stop_on_unsubscribe">
            <option value="1" @selected(old('stop_on_unsubscribe', $sequence->stop_on_unsubscribe ?? true))>Yes</option>
            <option value="0" @selected(! old('stop_on_unsubscribe', $sequence->stop_on_unsubscribe ?? true))>No</option>
        </select>
    </div>
</div>

@foreach($steps as $index => $step)
    <div class="border rounded-2 p-3 mt-3">
        <h2 class="h6">Step {{ $step->step_order }}</h2>
        <input type="hidden" name="steps[{{ $index }}][step_order]" value="{{ $step->step_order }}">
        <div class="row g-3">
            <div class="col-md-2">
                <label class="form-label">Delay Days</label>
                <input type="number" class="form-control" name="steps[{{ $index }}][delay_days]" value="{{ old("steps.$index.delay_days", $step->delay_days) }}" min="0" required>
            </div>
            <div class="col-md-4">
                <label class="form-label">Subject</label>
                <input class="form-control" name="steps[{{ $index }}][subject]" value="{{ old("steps.$index.subject", $step->subject) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Template Type</label>
                <input class="form-control" name="steps[{{ $index }}][template_type]" value="{{ old("steps.$index.template_type", $step->template_type) }}">
            </div>
            <div class="col-md-3">
                <label class="form-label">Use AI Template</label>
                <select class="form-select" name="steps[{{ $index }}][use_ai]">
                    <option value="0" @selected(! old("steps.$index.use_ai", $step->use_ai))>No</option>
                    <option value="1" @selected(old("steps.$index.use_ai", $step->use_ai))>Yes</option>
                </select>
            </div>
            <div class="col-12">
                <label class="form-label">Body</label>
                <textarea class="form-control" name="steps[{{ $index }}][body]">{{ old("steps.$index.body", $step->body) }}</textarea>
            </div>
        </div>
    </div>
@endforeach
