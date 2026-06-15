@extends('layouts.app')

@section('title', 'SMTP Settings')

@section('content')
<div class="row g-3">
    <div class="col-lg-5">
        <form method="post" action="{{ route('outreach.settings.smtp.store') }}" class="bg-white border rounded-2 p-3">
            @csrf
            <h2 class="h6">Add SMTP Setting</h2>
            @include('outreach.settings.smtp-form', ['setting' => null, 'method' => 'post'])
            <button class="btn btn-primary">Save</button>
        </form>

        <form method="post" action="{{ route('outreach.settings.smtp.test') }}" class="bg-white border rounded-2 p-3 mt-3">
            @csrf
            <h2 class="h6">Test Email</h2>
            <label class="form-label">Test Email</label>
            <input type="email" class="form-control mb-3" name="test_email" required>
            <button class="btn btn-outline-primary">Send Test Email</button>
        </form>
    </div>
    <div class="col-lg-7">
        @foreach($settings as $setting)
            <form method="post" action="{{ route('outreach.settings.smtp.update', $setting) }}" class="bg-white border rounded-2 p-3 mb-3">
                @csrf
                @method('PUT')
                <div class="d-flex justify-content-between">
                    <h2 class="h6">{{ $setting->host }} · {{ $setting->from_address }}</h2>
                    @if($setting->is_active)
                        <span class="badge text-bg-success">Active</span>
                    @endif
                </div>
                @include('outreach.settings.smtp-form', ['setting' => $setting, 'method' => 'put'])
                <button class="btn btn-primary">Update</button>
            </form>
        @endforeach
    </div>
</div>
@endsection
