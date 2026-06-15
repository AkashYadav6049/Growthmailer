@extends('layouts.app')

@section('title', 'Dashboard')

@section('content')
@php
    $cards = [
        'Total Leads' => $totalLeads,
        'Email Found' => $emailFound,
        'No Email Found' => $noEmailFound,
        'Emails Sent' => $emailsSent,
        'Follow-Ups Due' => $followUpsDue,
        'Replies' => $replies,
        'Converted' => $converted,
        'Campaigns Sent' => $campaignsSent,
    ];
@endphp

<div class="row g-3 mb-4">
    @foreach($cards as $label => $value)
        <div class="col-md-3">
            <div class="bg-white border rounded-2 p-3">
                <div class="text-muted small">{{ $label }}</div>
                <div class="fs-3 fw-semibold">{{ $value }}</div>
            </div>
        </div>
    @endforeach
</div>

<div class="bg-white border rounded-2 p-3 mb-4">
    <div class="d-flex justify-content-between align-items-center gap-3">
        <div>
            <h2 class="h5 mb-1">Dynamic Template Builder</h2>
            <p class="text-muted mb-0">Create any type of business template — email, WhatsApp, SMS, ads, offers, reminders, feedback, real estate, restaurant, ecommerce, SaaS, and more.</p>
        </div>
        <a class="btn btn-primary" href="{{ route('admin.template-builder.index') }}">Manage Templates</a>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="bg-white border rounded-2 p-3">
            <h2 class="h6">Recent Leads</h2>
            @forelse($recentLeads as $lead)
                <div class="border-top py-2">
                    <div class="fw-semibold">{{ $lead->name ?: 'Unnamed lead' }}</div>
                    <div class="small text-muted">{{ $lead->company }} · {{ $lead->status }}</div>
                </div>
            @empty
                <p class="text-muted mb-0">No leads yet.</p>
            @endforelse
        </div>
    </div>
    <div class="col-lg-4">
        <div class="bg-white border rounded-2 p-3">
            <h2 class="h6">Due Follow-Ups</h2>
            @forelse($dueFollowUps as $lead)
                <div class="border-top py-2">
                    <div class="fw-semibold">{{ $lead->name ?: $lead->email }}</div>
                    <div class="small text-muted">{{ optional($lead->follow_up_date)->format('Y-m-d') }} · {{ $lead->company }}</div>
                </div>
            @empty
                <p class="text-muted mb-0">Nothing due.</p>
            @endforelse
        </div>
    </div>
    <div class="col-lg-4">
        <div class="bg-white border rounded-2 p-3">
            <h2 class="h6">Recent Campaigns</h2>
            @forelse($recentCampaigns as $campaign)
                <div class="border-top py-2">
                    <div class="fw-semibold">{{ $campaign->name }}</div>
                    <div class="small text-muted">{{ $campaign->status }} · Sent {{ $campaign->sent_count }} · Failed {{ $campaign->failed_count }}</div>
                </div>
            @empty
                <p class="text-muted mb-0">No campaigns yet.</p>
            @endforelse
        </div>
    </div>
</div>
@endsection
