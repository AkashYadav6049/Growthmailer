@extends('layouts.app')

@section('title', 'Edit Automation')

@section('content')
<form method="post" action="{{ route('outreach.automations.update', $sequence) }}" class="bg-white border rounded-2 p-3">
    @csrf
    @method('PUT')
    @include('outreach.automations.form')
    <button class="btn btn-primary mt-3">Update Sequence</button>
</form>
@endsection
