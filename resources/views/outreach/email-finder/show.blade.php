@extends('layouts.app')

@section('title', 'Email & Phone Finder Result')

@section('content')
@php
    $categorizedEmails = $result->categorized_emails ?? [];
    $categorizedPhones = $result->categorized_phones ?? [];
    $emailRows = collect($categorizedEmails)->flatMap(fn ($items) => $items)->values();
    $normalEmailRows = $emailRows->filter(fn ($email) => in_array('normal', $email['extraction_types'] ?? ['normal'], true))->values();
    $decodedEmailRows = $emailRows->filter(fn ($email) => in_array('obfuscated', $email['extraction_types'] ?? [], true))->values();
    $phoneRows = collect($categorizedPhones)->flatMap(fn ($items) => $items)->values();
    $counts = [
        'Total emails found' => count($result->found_emails ?? []),
        'HR/Career emails' => count($categorizedEmails['HR/Career'] ?? []),
        'Sales/Marketing emails' => count($categorizedEmails['Sales/Marketing'] ?? []),
        'Support emails' => count($categorizedEmails['Support'] ?? []),
        'General emails' => count($categorizedEmails['General'] ?? []),
    ];
@endphp

<div class="d-flex justify-content-between align-items-start gap-3 mb-3">
    <div>
        <h1 class="h4 mb-1">{{ $result->domain ?: $result->website_url }}</h1>
        <div class="text-muted">{{ $result->website_url }}</div>
        @if($result->best_email)
            <div class="mt-2">
                <span class="badge text-bg-success">Best: {{ $result->best_email }}</span>
                <span class="badge text-bg-secondary">{{ $result->best_email_type }}</span>
                <span class="badge text-bg-primary">{{ $result->confidence }}%</span>
            </div>
        @endif
    </div>
    <a class="btn btn-outline-secondary" href="{{ route('outreach.email-finder.index') }}">New Search</a>
</div>

@if($result->status === 'failed')
    <div class="alert alert-danger">{{ $result->error_message ?: 'Search failed.' }}</div>
@endif

<div class="alert alert-info">
    This tool checks public pages only. It may not find emails hidden inside images, PDFs, JavaScript-only content, captcha-protected pages, or login pages.
</div>

<div class="row g-3 mb-4">
    @foreach($counts as $label => $value)
        <div class="col-md">
            <div class="bg-white border rounded-2 p-3">
                <div class="text-muted small">{{ $label }}</div>
                <div class="fs-4 fw-semibold">{{ $value }}</div>
            </div>
        </div>
    @endforeach
    @if(! is_null($result->found_phones))
        <div class="col-md">
            <div class="bg-white border rounded-2 p-3">
                <div class="text-muted small">Total phones found</div>
                <div class="fs-4 fw-semibold">{{ count($result->found_phones ?? []) }}</div>
            </div>
        </div>
    @endif
</div>

<h2 class="h5">Scraped Public Emails</h2>
<div class="bg-white border rounded-2 table-responsive mb-4">
    <table class="table table-hover mb-0">
        <thead>
        <tr>
            <th>Email</th>
            <th>Category</th>
            <th>Confidence</th>
            <th>Source Page</th>
            <th>Official Domain</th>
            <th>Nearby Text</th>
            <th class="text-end">Action</th>
        </tr>
        </thead>
        <tbody>
        @forelse($normalEmailRows as $email)
            <tr>
                <td class="fw-semibold">{{ $email['email'] }}</td>
                <td>{{ $email['category'] }}</td>
                <td><span class="badge text-bg-{{ ($email['confidence'] ?? 0) >= 80 ? 'success' : (($email['confidence'] ?? 0) >= 55 ? 'primary' : 'secondary') }}">{{ $email['confidence'] ?? 0 }}%</span></td>
                <td class="small text-break">
                    @if(! empty($email['source_page']))
                        <a href="{{ $email['source_page'] }}" target="_blank" rel="noopener">{{ $email['source_page'] }}</a>
                    @else
                        -
                    @endif
                </td>
                <td>
                    <span class="badge text-bg-{{ ! empty($email['official_domain_match']) ? 'success' : 'warning' }}">
                        {{ ! empty($email['official_domain_match']) ? 'Yes' : 'No' }}
                    </span>
                </td>
                <td class="small text-muted">{{ $email['nearby_text'] ?? '-' }}</td>
                <td class="text-end">
                    <form method="post" action="{{ route('outreach.email-finder.save-lead') }}">
                        @csrf
                        <input type="hidden" name="result_id" value="{{ $result->id }}">
                        <input type="hidden" name="email" value="{{ $email['email'] }}">
                        <input type="hidden" name="category" value="{{ $email['category'] }}">
                        <button class="btn btn-sm btn-outline-primary">Save as Lead</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No public emails found.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<h2 class="h5">Obfuscated Emails Decoded From Public Pages</h2>
<div class="bg-white border rounded-2 table-responsive mb-4">
    <table class="table table-hover mb-0">
        <thead>
        <tr>
            <th>Email</th>
            <th>Category</th>
            <th>Confidence</th>
            <th>Source Page</th>
            <th>Official Domain</th>
            <th>Nearby Text</th>
            <th class="text-end">Action</th>
        </tr>
        </thead>
        <tbody>
        @forelse($decodedEmailRows as $email)
            <tr>
                <td class="fw-semibold">{{ $email['email'] }}</td>
                <td>{{ $email['category'] }}</td>
                <td><span class="badge text-bg-{{ ($email['confidence'] ?? 0) >= 80 ? 'success' : (($email['confidence'] ?? 0) >= 55 ? 'primary' : 'secondary') }}">{{ $email['confidence'] ?? 0 }}%</span></td>
                <td class="small text-break">
                    @if(! empty($email['source_page']))
                        <a href="{{ $email['source_page'] }}" target="_blank" rel="noopener">{{ $email['source_page'] }}</a>
                    @else
                        -
                    @endif
                </td>
                <td>
                    <span class="badge text-bg-{{ ! empty($email['official_domain_match']) ? 'success' : 'warning' }}">
                        {{ ! empty($email['official_domain_match']) ? 'Yes' : 'No' }}
                    </span>
                </td>
                <td class="small text-muted">{{ $email['nearby_text'] ?? '-' }}</td>
                <td class="text-end">
                    <form method="post" action="{{ route('outreach.email-finder.save-lead') }}">
                        @csrf
                        <input type="hidden" name="result_id" value="{{ $result->id }}">
                        <input type="hidden" name="email" value="{{ $email['email'] }}">
                        <input type="hidden" name="category" value="{{ $email['category'] }}">
                        <button class="btn btn-sm btn-outline-primary">Save as Lead</button>
                    </form>
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No obfuscated public emails decoded.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>

<div class="alert alert-light border">
    <strong>Possible role-based guesses:</strong>
    Not shown here. This result only lists emails actually scraped or decoded from public page content.
</div>

@if(! is_null($result->found_phones))
    <div class="bg-white border rounded-2 table-responsive mb-4">
        <table class="table table-hover mb-0">
            <thead>
            <tr>
                <th>Phone</th>
                <th>Category</th>
                <th>Confidence</th>
                <th>Source Page</th>
                <th>Nearby Text</th>
            </tr>
            </thead>
            <tbody>
            @forelse($phoneRows as $phone)
                <tr>
                    <td class="fw-semibold">{{ $phone['phone'] }}</td>
                    <td>{{ $phone['category'] }}</td>
                    <td><span class="badge text-bg-{{ ($phone['confidence'] ?? 0) >= 80 ? 'success' : (($phone['confidence'] ?? 0) >= 55 ? 'primary' : 'secondary') }}">{{ $phone['confidence'] ?? 0 }}%</span></td>
                    <td class="small text-break">
                        @if(! empty($phone['source_page']))
                            <a href="{{ $phone['source_page'] }}" target="_blank" rel="noopener">{{ $phone['source_page'] }}</a>
                        @else
                            -
                        @endif
                    </td>
                    <td class="small text-muted">{{ $phone['nearby_text'] ?? '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted py-4">No public phone numbers found.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
@endif

<div class="bg-white border rounded-2 table-responsive">
    <table class="table table-sm mb-0">
        <thead>
        <tr>
            <th>Crawled Page</th>
            <th>Status</th>
            <th>Content Type</th>
            <th>Bytes</th>
            <th>Emails Found</th>
            <th>Phones Found</th>
            <th>Details</th>
        </tr>
        </thead>
        <tbody>
        @forelse($result->crawled_pages ?? [] as $page)
            <tr>
                <td class="text-break">
                    <a href="{{ $page['final_url'] ?? $page['url'] }}" target="_blank" rel="noopener">{{ $page['url'] }}</a>
                </td>
                <td><span class="badge text-bg-secondary">{{ $page['status'] ?? '-' }}</span></td>
                <td class="small text-muted">{{ $page['content_type'] ?? '-' }}</td>
                <td class="small text-muted">{{ isset($page['bytes']) ? number_format($page['bytes']) : '-' }}</td>
                <td>
                    {{ $page['emails_found_count'] ?? count($page['unique_emails_found'] ?? []) }}
                    <div class="small text-muted">Normal {{ $page['normal_emails_found'] ?? 0 }} / Decoded {{ $page['obfuscated_emails_found'] ?? 0 }}</div>
                </td>
                <td>{{ $page['phones_found_count'] ?? count($page['unique_phones_found'] ?? []) }}</td>
                <td class="small text-break">
                    @forelse($page['unique_emails_found'] ?? [] as $pageEmail)
                        <div>{{ $pageEmail }}</div>
                    @empty
                        @if(! empty($page['error']))
                            <span class="text-danger">{{ $page['error'] }}</span>
                        @else
                            -
                        @endif
                    @endforelse
                    @if(! empty($page['unique_phones_found']))
                        <hr class="my-1">
                        @foreach($page['unique_phones_found'] as $pagePhone)
                            <div>{{ $pagePhone }}</div>
                        @endforeach
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="7" class="text-center text-muted py-4">No pages were crawled.</td></tr>
        @endforelse
        </tbody>
    </table>
</div>
@endsection
