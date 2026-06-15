@extends('layouts.app')

@section('title', 'Create Campaign')

@section('content')
<div class="alert alert-warning">
    Send only to legitimate, public, or permission-based contacts. Avoid spam. Start with 20-50 emails per day.
</div>

<form method="get" class="bg-white border rounded-2 p-3 mb-3">
    <div class="row g-2">
        <div class="col-md-5">
            <select name="category" class="form-select">
                <option value="">All categories</option>
                @foreach($categories as $category)
                    <option value="{{ $category }}" @selected(request('category') === $category)>{{ $category }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-5">
            <select name="status" class="form-select">
                <option value="">All statuses</option>
                @foreach($statuses as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2"><button class="btn btn-outline-primary w-100">Filter Leads</button></div>
    </div>
</form>

<form method="post" action="{{ route('outreach.campaigns.store') }}" class="bg-white border rounded-2 p-3">
    @csrf
    <div class="row g-3">
        <div class="col-md-6">
            <label class="form-label">Campaign Name</label>
            <input class="form-control" name="name" value="{{ old('name') }}" required>
        </div>
        <div class="col-md-6">
            <label class="form-label">Type</label>
            <input class="form-control" name="type" value="{{ old('type') }}">
        </div>
        <div class="col-md-6">
            <label class="form-label">Automation Sequence</label>
            <select class="form-select" name="automation_sequence_id">
                <option value="">No automation</option>
                @foreach($automationSequences as $sequence)
                    <option value="{{ $sequence->id }}" @selected(old('automation_sequence_id') == $sequence->id)>{{ $sequence->name }}</option>
                @endforeach
            </select>
            <div class="form-text">Follow-ups stop when a lead replies, unsubscribes, closes, converts, or is rejected.</div>
        </div>
        <div class="col-md-6">
            <label class="form-label">Header Image / Marketing Asset</label>
            <select class="form-select" name="header_asset_id">
                <option value="">No header image</option>
                @foreach($marketingAssets as $asset)
                    <option value="{{ $asset->id }}" @selected(old('header_asset_id') == $asset->id)>{{ $asset->title }} · {{ $asset->type }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-12">
            <div class="d-flex justify-content-between align-items-center">
                <label class="form-label">Saved Template</label>
                <a class="small" href="{{ route('outreach.templates.generator') }}">Create new template</a>
            </div>
            <select class="form-select" name="template_id" id="campaignTemplateSelect">
                <option value="">Write subject/body manually</option>
                @foreach($emailTemplates as $emailTemplate)
                    <option
                        value="{{ $emailTemplate->id }}"
                        data-subject="{{ e($emailTemplate->subject) }}"
                        data-body="{{ e($emailTemplate->body) }}"
                        @selected(old('template_id') == $emailTemplate->id)
                    >
                        {{ $emailTemplate->name }} @if($emailTemplate->type) · {{ $emailTemplate->type }} @endif
                    </option>
                @endforeach
            </select>
            <div class="form-text">Select a saved template to auto-fill subject and body. You can edit both before saving.</div>
        </div>
        <div class="col-12">
            <label class="form-label">Subject</label>
            <input class="form-control" name="subject" id="campaignSubject" value="{{ old('subject') }}">
        </div>
        <div class="col-12">
            <label class="form-label">Body</label>
            <textarea class="form-control" name="body" id="campaignBody">{{ old('body') }}</textarea>
            <div class="form-text">The unsubscribe footer is added automatically to every campaign email.</div>
        </div>
    </div>

    <h2 class="h6 mt-4">Select Leads</h2>
    <div class="border rounded-2 p-2" style="max-height: 310px; overflow:auto;">
        @forelse($leads as $lead)
            <label class="d-flex gap-2 border-bottom py-2">
                <input type="checkbox" name="lead_ids[]" value="{{ $lead->id }}" class="form-check-input">
                <span>
                    <span class="fw-semibold">{{ $lead->name ?: $lead->email }}</span>
                    <span class="text-muted small">{{ $lead->company }} · {{ $lead->email }} · {{ $lead->status }}</span>
                </span>
            </label>
        @empty
            <p class="text-muted mb-0">No eligible leads with email addresses found.</p>
        @endforelse
    </div>

    <div class="mt-3 d-flex gap-2">
        <button class="btn btn-primary">Save Draft</button>
        <button class="btn btn-success" name="send_now" value="1" data-confirm="Queue this campaign for sending?">Send Campaign</button>
    </div>
</form>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        const templateSelect = document.getElementById('campaignTemplateSelect');
        const subjectInput = document.getElementById('campaignSubject');
        const bodyInput = document.getElementById('campaignBody');

        if (!templateSelect || !subjectInput || !bodyInput) return;

        templateSelect.addEventListener('change', function () {
            const selected = templateSelect.options[templateSelect.selectedIndex];
            if (!selected || !selected.value) return;

            subjectInput.value = selected.dataset.subject || subjectInput.value;
            bodyInput.value = selected.dataset.body || bodyInput.value;
        });

        if (templateSelect.value && (!subjectInput.value || !bodyInput.value)) {
            templateSelect.dispatchEvent(new Event('change'));
        }
    });
</script>
@endsection
