@extends('layouts.app')

@section('title', 'Edit Template')

@section('content')
<div class="mb-3">
    <h1 class="h4 mb-1">Edit Template</h1>
    <p class="text-muted mb-0">{{ $template->template_name }}</p>
</div>

<form method="post" action="{{ route('admin.template-builder.update', $template) }}" enctype="multipart/form-data" class="bg-white border rounded-2 p-3">
    @csrf
    @method('PUT')
    @include('admin.template-builder.partials.form')
</form>
@endsection
