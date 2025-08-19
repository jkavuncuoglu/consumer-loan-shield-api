{{-- resources/views/emails/comment-status.blade.php --}}

@extends('emails.layout')

@section('title', 'Comment Status Update')

@section('headline')
    Hi {{ $comment->name }},
@endsection

@section('content')
    <p style="margin:15px 0 0; font-size:16px; color:#374151; line-height:1.5;">
        Your comment on <strong>{{ $post->title }}</strong> was
        <strong style="color:#1e40af;">{{ ucfirst($comment->status) }}</strong>.
    </p>

    <p style="margin:15px 0 0; font-size:16px; color:#374151; line-height:1.5;">
        <strong>Your comment:</strong><br>
    <pre style="white-space:pre-wrap;font-family:inherit; background:#f9fafb; padding:12px; border-radius:6px; border:1px solid #e5e7eb; margin-top:8px;">
{{ $comment->body }}
        </pre>
    </p>

    <p style="margin:15px 0 0; font-size:16px; color:#374151; line-height:1.5;">
        You can review our Commenting Guidelines here:
        <a href="{{ $guidelinesUrl }}" style="color:#2563eb; text-decoration:underline;">{{ $guidelinesUrl }}</a>
    </p>

    <p style="margin:20px 0 0; font-size:16px; color:#374151;">
        Thank you for contributing to the discussion!
    </p>
@endsection

@section('action_url', url('/blog'))
@section('action_text', 'Visit the Blog')
