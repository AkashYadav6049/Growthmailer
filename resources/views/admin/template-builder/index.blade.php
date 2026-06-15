@extends('layouts.app')

@section('title', 'Dynamic Template Builder')

@section('content')
<div class="d-flex justify-content-between align-items-center mb-3">
    <div>
        <h1 class="h4 mb-1">Dynamic Template Builder</h1>
        <p class="text-muted mb-0">Create business templates for email, WhatsApp, SMS, web pages, offers, reminders, feedback, and more.</p>
    </div>
    <a class="btn btn-primary" href="{{ route('admin.template-builder.create') }}">Create Template</a>
</div>

<div class="alert alert-info">
    Our platform can create any type of professional template for any business. Design, preview, edit, duplicate, and reuse templates from one dashboard.
</div>

<form class="bg-white border rounded-2 p-3 mb-3" method="get">
    <div class="row g-2 align-items-end">
        <div class="col-md-3">
            <label class="form-label">Search</label>
            <input class="form-control" name="search" value="{{ request('search') }}" placeholder="Name, heading, category">
        </div>
        <div class="col-md-3">
            <label class="form-label">Type</label>
            <select class="form-select" name="template_type">
                <option value="">All types</option>
                @foreach($types as $value => $label)
                    <option value="{{ $value }}" @selected(request('template_type') === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Channel</label>
            <select class="form-select" name="channel">
                <option value="">All</option>
                @foreach($channels as $channel)
                    <option value="{{ $channel }}" @selected(request('channel') === $channel)>{{ strtoupper($channel) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2">
            <label class="form-label">Status</label>
            <select class="form-select" name="status">
                <option value="">All</option>
                @foreach($statuses as $status)
                    <option value="{{ $status }}" @selected(request('status') === $status)>{{ ucfirst($status) }}</option>
                @endforeach
            </select>
        </div>
        <div class="col-md-2 d-flex gap-2">
            <button class="btn btn-outline-primary w-100">Filter</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.template-builder.index') }}">Reset</a>
        </div>
    </div>
</form>

<div class="bg-white border rounded-2">
    <div class="table-responsive">
        <table class="table table-hover mb-0">
            <thead>
                <tr>
                    <th>Template</th>
                    <th>Type</th>
                    <th>Category</th>
                    <th>Channel</th>
                    <th>Status</th>
                    <th>Created</th>
                    <th class="text-end">Actions</th>
                </tr>
            </thead>
            <tbody>
                @forelse($templates as $template)
                    <tr>
                        <td>
                            <div class="fw-semibold">{{ $template->template_name }}</div>
                            <div class="small text-muted">{{ $template->heading }}</div>
                        </td>
                        <td>{{ $types[$template->template_type] ?? $template->template_type }}</td>
                        <td>{{ $template->category ? ucfirst($template->category) : '-' }}</td>
                        <td><span class="badge text-bg-secondary">{{ strtoupper($template->channel) }}</span></td>
                        <td><span class="badge text-bg-{{ $template->status === 'active' ? 'success' : ($template->status === 'draft' ? 'warning' : 'secondary') }}">{{ ucfirst($template->status) }}</span></td>
                        <td>{{ $template->created_at?->format('d M Y') }}</td>
                        <td class="text-end">
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.template-builder.show', $template) }}">View</a>
                            <a class="btn btn-sm btn-outline-primary" href="{{ route('admin.template-builder.edit', $template) }}">Edit</a>
                            <a class="btn btn-sm btn-outline-secondary" href="{{ route('admin.template-builder.preview', $template) }}">Preview</a>
                            <form class="d-inline" method="post" action="{{ route('admin.template-builder.duplicate', $template) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-secondary">Duplicate</button>
                            </form>
                            <form class="d-inline" method="post" action="{{ route('admin.template-builder.toggle-status', $template) }}">
                                @csrf
                                <button class="btn btn-sm btn-outline-warning">{{ $template->status === 'active' ? 'Deactivate' : 'Activate' }}</button>
                            </form>
                            <form class="d-inline" method="post" action="{{ route('admin.template-builder.destroy', $template) }}" data-confirm="Delete this template?">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-sm btn-outline-danger">Delete</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="7" class="text-center text-muted py-4">No templates yet.</td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>

<div class="mt-3">{{ $templates->links() }}</div>
@endsection
