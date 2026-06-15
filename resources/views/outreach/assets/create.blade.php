@extends('layouts.app')

@section('title', 'Upload Asset')

@section('content')
<form method="post" action="{{ route('outreach.assets.store') }}" enctype="multipart/form-data" class="bg-white border rounded-2 p-3">
    @csrf
    @include('outreach.assets.form')
    <button class="btn btn-primary mt-3">Upload</button>
</form>
@endsection
