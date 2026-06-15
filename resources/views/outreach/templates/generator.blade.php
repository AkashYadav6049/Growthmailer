@extends('layouts.app')

@section('title', 'Template Generator')

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <form method="post" action="{{ route('outreach.templates.generate') }}" class="bg-white border rounded-2 p-3">
            @csrf
            <div class="row g-3">
                <div class="col-md-6">
                    <label class="form-label">Mode</label>
                    <select name="mode" class="form-select">
                        <option value="free" @selected(($input['mode'] ?? 'free') === 'free')>Free Template</option>
                        <option value="ai" @selected(($input['mode'] ?? '') === 'ai')>AI Template</option>
                    </select>
                    <div class="form-text">AI is optional. Free templates work without an API key.</div>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Active AI Provider</label>
                    <input class="form-control" value="{{ $activeAiSetting ? $activeAiSetting->provider . ' · ' . $activeAiSetting->model : 'No active AI setting' }}" readonly>
                </div>
                <div class="col-md-6">
                    <label class="form-label">Template Type</label>
                    <select name="type" class="form-select">
                        @foreach($types as $value => $label)
                            <option value="{{ $value }}" @selected(($input['type'] ?? request('type')) === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Tone</label>
                    <select name="tone" class="form-select">
                        @foreach($tones as $tone)
                            <option value="{{ $tone }}" @selected(($input['tone'] ?? 'professional') === $tone)>{{ ucfirst($tone) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Language</label>
                    <select name="language" class="form-select">
                        @foreach($languages as $language)
                            <option value="{{ $language }}" @selected(($input['language'] ?? 'English') === $language)>{{ $language }}</option>
                        @endforeach
                    </select>
                </div>
                @foreach(['senderName' => 'Sender Name', 'senderCompany' => 'Sender Company', 'leadName' => 'Lead Name', 'leadTitle' => 'Lead Title', 'company' => 'Lead Company', 'role' => 'Role', 'service' => 'Service', 'businessType' => 'Business Type'] as $field => $label)
                    <div class="col-md-6">
                        <label class="form-label">{{ $label }}</label>
                        <input class="form-control" name="{{ $field }}" value="{{ old($field, $input[$field] ?? request($field)) }}">
                    </div>
                @endforeach
                <div class="col-12">
                    <label class="form-label">Skills</label>
                    <textarea class="form-control" name="skills">{{ old('skills', $input['skills'] ?? request('skills')) }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Offer</label>
                    <textarea class="form-control" name="offer">{{ old('offer', $input['offer'] ?? request('offer')) }}</textarea>
                </div>
                <div class="col-12">
                    <label class="form-label">Extra Context</label>
                    <textarea class="form-control" name="extraContext">{{ old('extraContext', $input['extraContext'] ?? request('extraContext')) }}</textarea>
                </div>
            </div>
            <button class="btn btn-primary mt-3">Generate</button>
        </form>
    </div>
    <div class="col-lg-7">
        <div class="bg-white border rounded-2 p-3">
            <div class="d-flex justify-content-between align-items-center">
                <h2 class="h6 mb-0">Generated Email</h2>
                @if($template)
                    <span class="badge text-bg-{{ $template['mode'] === 'ai' ? 'success' : 'secondary' }}">
                        {{ strtoupper($template['mode']) }}{{ $template['provider'] ? ' · ' . $template['provider'] : '' }}
                    </span>
                @endif
            </div>
            @if($template)
                @if($template['warning'])
                    <div class="alert alert-warning mt-3 mb-0">{{ $template['warning'] }}</div>
                @endif
                <label class="form-label mt-3">Subject</label>
                <div class="input-group mb-3">
                    <input id="generatedSubject" class="form-control" value="{{ $template['subject'] }}" readonly>
                    <button type="button" class="btn btn-outline-secondary" onclick="copyGeneratedText('generatedSubject')">Copy Subject</button>
                </div>
                <label class="form-label">Body</label>
                <textarea id="generatedBody" class="form-control" rows="14" readonly>{{ $template['body'] }}</textarea>
                <div class="d-flex gap-2 mt-2">
                    <button type="button" class="btn btn-outline-secondary" onclick="copyGeneratedText('generatedBody')">Copy Body</button>
                    <button type="button" class="btn btn-outline-primary" data-bs-toggle="collapse" data-bs-target="#saveTemplateForm">Save as Template</button>
                </div>
                <div class="collapse mt-3" id="saveTemplateForm">
                    <form method="post" action="{{ route('outreach.templates.store') }}" class="border rounded-2 p-3">
                        @csrf
                        <input type="hidden" name="type" value="{{ $input['type'] ?? 'custom' }}">
                        <input type="hidden" name="subject" value="{{ $template['subject'] }}">
                        <input type="hidden" name="body" value="{{ $template['body'] }}">
                        <label class="form-label">Template Name</label>
                        <input class="form-control mb-2" name="name" value="{{ ($types[$input['type'] ?? 'custom'] ?? 'Custom') . ' Template' }}" required>
                        <button class="btn btn-primary">Save Template</button>
                    </form>
                </div>
            @else
                <p class="text-muted mb-0 mt-3">Generated subject and body will appear here.</p>
            @endif
        </div>
    </div>
</div>

<div class="bg-white border rounded-2 p-3 mt-3">
    <div class="d-flex justify-content-between align-items-center mb-3">
        <h2 class="h6 mb-0">Saved Templates</h2>
        <a class="btn btn-sm btn-outline-primary" href="{{ route('outreach.templates.index') }}">View All</a>
    </div>
    <div class="table-responsive">
        <table class="table table-sm align-middle mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Subject</th>
                    <th class="text-end">Copy</th>
                </tr>
            </thead>
            <tbody>
                @forelse($savedTemplates as $savedTemplate)
                    <tr>
                        <td class="fw-semibold">{{ $savedTemplate->name }}</td>
                        <td>{{ $types[$savedTemplate->type] ?? ucfirst((string) $savedTemplate->type) }}</td>
                        <td>{{ $savedTemplate->subject }}</td>
                        <td class="text-end">
                            <input type="hidden" id="savedTemplateSubject{{ $savedTemplate->id }}" value="{{ $savedTemplate->subject }}">
                            <textarea class="d-none" id="savedTemplateBody{{ $savedTemplate->id }}">{{ $savedTemplate->body }}</textarea>
                            <button class="btn btn-sm btn-outline-secondary" type="button" onclick="copyGeneratedText('savedTemplateSubject{{ $savedTemplate->id }}')">Subject</button>
                            <button class="btn btn-sm btn-outline-secondary" type="button" onclick="copyGeneratedText('savedTemplateBody{{ $savedTemplate->id }}')">Body</button>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="4" class="text-center text-muted py-3">No saved templates yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
