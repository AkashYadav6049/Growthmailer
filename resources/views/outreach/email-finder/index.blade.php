@extends('layouts.app')

@section('title', 'Email & Phone Finder')

@section('content')
<div class="alert alert-warning">
    Only public pages are checked. Login/private pages are not accessed, and captcha or anti-bot protection is not bypassed.
    This tool may not find emails hidden inside images, PDFs, JavaScript-only content, captcha-protected pages, or login pages.
</div>

<ul class="nav nav-tabs mb-3" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" data-bs-toggle="tab" data-bs-target="#singleSearch" type="button" role="tab">Single Website Search</button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" data-bs-toggle="tab" data-bs-target="#bulkImport" type="button" role="tab">Bulk Import</button>
    </li>
</ul>

<div class="tab-content mb-4">
    <div class="tab-pane fade show active" id="singleSearch" role="tabpanel">
        <form method="post" action="{{ route('outreach.email-finder.search') }}" class="bg-white border rounded-2 p-3" id="emailFinderForm">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-lg-8">
                    <label class="form-label">Company Website URL</label>
                    <input type="url" name="website_url" class="form-control" value="{{ old('website_url') }}" placeholder="https://www.example.com/" required>
                    <div class="form-text">The finder checks public contact, career, about, support, sales, media, and policy pages.</div>
                </div>
                <div class="col-lg-2">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="include_phones" value="1" id="includePhones" @checked(old('include_phones'))>
                        <label class="form-check-label" for="includePhones">Also find phone numbers</label>
                    </div>
                </div>
                <div class="col-lg-2">
                    <button class="btn btn-primary w-100" id="emailFinderSubmit">Search</button>
                </div>
            </div>

            <div class="alert alert-info mt-3 mb-0 d-none" id="emailFinderProgress">
                <div class="d-flex align-items-center gap-3">
                    <div class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></div>
                    <div>
                        <div class="fw-semibold">Searching public pages...</div>
                        <div class="small">Elapsed: <span id="emailFinderTimer">0s</span></div>
                    </div>
                </div>
            </div>
        </form>
    </div>

    <div class="tab-pane fade" id="bulkImport" role="tabpanel">
        <form method="post" action="{{ route('outreach.email-finder.import') }}" enctype="multipart/form-data" class="bg-white border rounded-2 p-3" id="emailFinderBulkForm">
            @csrf
            <div class="row g-3 align-items-end">
                <div class="col-lg-7">
                    <label class="form-label">Upload CSV File</label>
                    <input type="file" name="import_file" class="form-control" accept=".csv,text/csv,.txt" required>
                    <div class="form-text">CSV must contain website_url column. company column is optional. Phase 1 sync mode checks max 20 websites.</div>
                </div>
                <div class="col-lg-2">
                    <div class="form-check mb-2">
                        <input class="form-check-input" type="checkbox" name="include_phones" value="1" id="bulkIncludePhones">
                        <label class="form-check-label" for="bulkIncludePhones">Also find phone numbers</label>
                    </div>
                </div>
                <div class="col-lg-3">
                    <div class="d-flex gap-2">
                        <a class="btn btn-outline-secondary" href="{{ route('outreach.email-finder.sample') }}">Sample CSV</a>
                        <button class="btn btn-primary flex-grow-1" id="emailFinderBulkSubmit">Import & Check</button>
                    </div>
                </div>
            </div>

            <div class="alert alert-info mt-3 mb-0 d-none" id="emailFinderBulkProgress">
                <div class="d-flex align-items-center gap-3">
                    <div class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></div>
                    <div>
                        <div class="fw-semibold">Importing and checking websites...</div>
                        <div class="small">Elapsed: <span id="emailFinderBulkTimer">0s</span></div>
                    </div>
                </div>
            </div>
        </form>
    </div>
</div>

<div class="bg-white border rounded-2 table-responsive">
    <table class="table table-hover mb-0">
        <thead>
        <tr>
            <th>Company</th>
            <th>Website</th>
            <th>Best Email</th>
            <th>Status</th>
            <th>Found</th>
            <th>Created</th>
            <th class="text-end">Action</th>
        </tr>
        </thead>
        <tbody>
        @forelse($recentResults as $recent)
            <tr>
                <td>{{ $recent->company ?: '-' }}</td>
                <td>
                    <div class="fw-semibold">{{ $recent->domain ?: $recent->website_url }}</div>
                    <div class="small text-muted">{{ $recent->website_url }}</div>
                    @if($recent->batch_id)
                        <a class="small" href="{{ route('outreach.email-finder.batch', $recent->batch_id) }}">Batch</a>
                    @endif
                </td>
                <td>
                    {{ $recent->best_email ?: 'None' }}
                    @if($recent->best_email_type)
                        <div class="small text-muted">{{ $recent->best_email_type }}</div>
                    @endif
                </td>
                <td><span class="badge text-bg-{{ $recent->status === 'completed' ? 'success' : ($recent->status === 'failed' ? 'danger' : 'secondary') }}">{{ ucfirst($recent->status) }}</span></td>
                <td>
                    {{ count($recent->found_emails ?? []) }} emails
                    @if(! is_null($recent->found_phones))
                        <span class="text-muted">/ {{ count($recent->found_phones ?? []) }} phones</span>
                    @endif
                </td>
                <td class="small text-muted">{{ optional($recent->created_at)->format('Y-m-d H:i') }}</td>
                <td class="text-end">
                    <a class="btn btn-sm btn-outline-primary" href="{{ route('outreach.email-finder.show', $recent) }}">Open</a>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No finder searches yet.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<script>
    document.addEventListener('DOMContentLoaded', function () {
        function attachProgress(formId, buttonId, progressId, timerId, label) {
            const form = document.getElementById(formId);
            const button = document.getElementById(buttonId);
            const progress = document.getElementById(progressId);
            const timer = document.getElementById(timerId);

            if (!form || !button || !progress || !timer) return;

            form.addEventListener('submit', function () {
                let seconds = 0;

                progress.classList.remove('d-none');
                button.disabled = true;
                button.innerText = label;
                timer.innerText = '0s';

                setInterval(function () {
                    seconds += 1;
                    timer.innerText = seconds + 's';
                }, 1000);
            });
        }

        attachProgress('emailFinderForm', 'emailFinderSubmit', 'emailFinderProgress', 'emailFinderTimer', 'Searching...');
        attachProgress('emailFinderBulkForm', 'emailFinderBulkSubmit', 'emailFinderBulkProgress', 'emailFinderBulkTimer', 'Checking...');
    });
</script>
@endsection
