@extends('layouts.app')

@section('title', 'Edit Asset')

@section('content')
<form method="post" action="{{ route('outreach.assets.update', $asset) }}" enctype="multipart/form-data" class="bg-white border rounded-2 p-3">
    @csrf
    @method('PUT')
    @if($asset->file_path)
        <img src="{{ $asset->url }}" alt="{{ $asset->alt_text }}" class="img-fluid rounded-2 border mb-3" style="max-height: 260px;">
    @endif
    @include('outreach.assets.form')
    <button class="btn btn-primary mt-3">Update</button>
</form>
@endsection
