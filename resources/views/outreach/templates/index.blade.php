@extends('layouts.app')

@section('title', 'Template List')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h4 mb-1">Template List</h1>
        <p class="text-muted mb-0">Saved outreach templates for campaigns, follow-ups, and manual replies.</p>
    </div>
    <a class="btn btn-primary" href="{{ route('outreach.templates.generator') }}">Generate Template</a>
</div>

<form class="bg-white border rounded-2 p-3 mb-3" method="get">
    <div class="row g-2 align-items-end">
        <div class="col-md-5">
            <label class="form-label">Search</label>
            <input class="form-control" name="search" value="{{ request('search') }}" placeholder="Name, type, or subject">
        </div>
        <div class="col-md-4">
            <label class="form-label">Type</label>
            <select class="form-select" name="type">
                <option value="">All types</option>
                @foreach($types as $value => $label)
                    <option value="{{ $value }}" @selected(request('type') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-3 d-flex gap-2">
            <button class="btn btn-outline-primary w-100">Filter</button>
            <a class="btn btn-outline-secondary" href="{{ route('outreach.templates.index') }}">Reset</a>
        </div>
    </div>
</form>

<div class="bg-white border rounded-2">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Name</th>
                    <th>Type</th>
                    <th>Subject</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($templates as $template)
                    <tr>
                        <td class="fw-semibold">{{ $template->name }}</td>
                        <td>{{ $types[$template->type] ?? ucfirst((string) $template->type) }}</td>
                        <td>{{ $template->subject }}</td>
                        <td>
                            <span class="badge text-bg-{{ $template->is_active ? 'success' : 'secondary' }}">
                                {{ $template->is_active ? 'Active' : 'Inactive' }}
                            </span>
                        </td>
                        <td>{{ $template->created_at?->format('d M Y') }}</td>
                        <td class="text-end">
                            <button class="btn btn-sm btn-outline-secondary" type="button" data-bs-toggle="modal" data-bs-target="#templateModal{{ $template->id }}">View</button>
                            <form method="post" action="{{ route('outreach.templates.destroy', $template) }}" class="d-inline" data-confirm="Delete this template?">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="6" class="text-center text-muted py-4">
                            No templates saved yet. Generate one and click Save as Template.
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">
    {{ $templates->links() }}
</div>

@foreach($templates as $template)
    <div class="modal fade" id="templateModal{{ $template->id }}" tabindex="-1" aria-hidden="true">
        <div class="modal-dialog modal-lg modal-dialog-scrollable">
            <div class="modal-content">
                <div class="modal-header">
                    <div>
                        <h2 class="modal-title h5">{{ $template->name }}</h2>
                        <div class="text-muted small">{{ $types[$template->type] ?? $template->type }}</div>
                    </div>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <label class="form-label">Subject</label>
                    <div class="input-group mb-3">
                        <input id="templateSubject{{ $template->id }}" class="form-control" value="{{ $template->subject }}" readonly>
                        <button class="btn btn-outline-secondary" type="button" onclick="copyGeneratedText('templateSubject{{ $template->id }}')">Copy</button>
                    </div>
                    <label class="form-label">Body</label>
                    <textarea id="templateBody{{ $template->id }}" class="form-control" rows="12" readonly>{{ $template->body }}</textarea>
                </div>
                <div class="modal-footer">
                    <button class="btn btn-outline-secondary" type="button" onclick="copyGeneratedText('templateBody{{ $template->id }}')">Copy Body</button>
                    <button type="button" class="btn btn-primary" data-bs-dismiss="modal">Done</button>
                </div>
            </div>
        </div>
    </div>
@endforeach
@endsection
