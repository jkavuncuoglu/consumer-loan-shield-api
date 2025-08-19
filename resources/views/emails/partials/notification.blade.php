{{-- resources/views/emails/notification.blade.php --}}

@extends('emails.layout')

{{-- Set a default title (overridable) --}}
@section('title', $title ?? 'Notification from ConsumerLoanShield')

{{-- Headline (big intro text) --}}
@section('headline')
    {{ $headline ?? 'Hello!' }}
@endsection

{{-- Main Content --}}
@section('content')
    @if(!empty($content))
        {!! $content !!}
    @else
        <p style="margin:15px 0 0; font-size:16px; color:#374151; line-height:1.5;">
            We wanted to let you know about an update from ConsumerLoanShield.
        </p>
    @endif
@endsection

{{-- Action button (optional) --}}
@if(!empty($action_url) && !empty($action_text))
    @section('action_url', $action_url)
    @section('action_text', $action_text)
@endif
