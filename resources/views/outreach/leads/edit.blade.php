@extends('layouts.app')

@section('title', 'Edit Lead')

@section('content')
<form method="post" action="{{ route('outreach.leads.update', $lead) }}" class="bg-white border rounded-2 p-3">
    @csrf
    @method('PUT')
    @include('outreach.leads.form')
    <div class="mt-3">
        <button class="btn btn-primary">Update Lead</button>
        <a href="{{ route('outreach.leads.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
@endsection
