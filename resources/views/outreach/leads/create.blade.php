@extends('layouts.app')

@section('title', 'Create Lead')

@section('content')
<form method="post" action="{{ route('outreach.leads.store') }}" class="bg-white border rounded-2 p-3">
    @csrf
    @include('outreach.leads.form')
    <div class="mt-3">
        <button class="btn btn-primary">Save Lead</button>
        <a href="{{ route('outreach.leads.index') }}" class="btn btn-outline-secondary">Cancel</a>
    </div>
</form>
@endsection
