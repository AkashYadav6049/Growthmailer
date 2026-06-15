@php
    $footer = 'If this is not relevant, please reply with Unsubscribe and I will not contact you again.';
@endphp

<div style="font-family: Arial, sans-serif; line-height: 1.6; color: #1f2937;">
    @if($headerImageUrl)
        <p style="margin: 0 0 18px;">
            <img src="{{ $headerImageUrl }}" alt="" style="max-width: 100%; height: auto; display: block;">
        </p>
    @endif

    {!! nl2br(e($bodyText)) !!}

    <p style="margin-top: 28px; color: #6b7280; font-size: 13px;">
        {{ $footer }}
    </p>
</div>
