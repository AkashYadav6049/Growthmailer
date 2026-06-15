@extends('layouts.app')

@section('title', 'Create Automation')

@section('content')
<form method="post" action="{{ route('outreach.automations.store') }}" class="bg-white border rounded-2 p-3">
    @csrf
    @include('outreach.automations.form')
    <button class="btn btn-primary mt-3">Save Sequence</button>
</form>
@endsection
