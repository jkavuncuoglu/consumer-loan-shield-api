@extends('emails.transactional')

@section('title', 'New Comment Awaiting Moderation')

@section('headline')
    New comment submitted on: {{ $post->title }}
@endsection

@section('content')
    <p style="margin:15px 0 0; font-size:16px; color:#374151;">
        <strong>From:</strong> {{ $comment->name }} ({{ $comment->email }})
    </p>

    <p style="margin:15px 0 0; font-size:16px; color:#374151;">
        <strong>Comment:</strong>
    </p>
    <pre style="white-space:pre-wrap;font-family:inherit; background:#f9fafb; padding:12px; border-radius:6px; border:1px solid #e5e7eb; margin-top:8px;">{{ $comment->body }}</pre>

    <p style="margin:15px 0 0; font-size:16px; color:#374151;">
        <strong>Status:</strong>
        <span style="color:#1e40af; font-weight:600;">{{ ucfirst($comment->status) }}</span>
    </p>

    <p style="margin:15px 0 0; font-size:16px; color:#374151;">
        Please review this comment in the
        <a href="{{ url('/admin/comments') }}" style="color:#2563eb; text-decoration:underline;">Admin Panel</a>.
    </p>

    <p style="margin:15px 0 0; font-size:16px; color:#374151;">
        Commenting Guidelines: <a href="{{ $guidelinesUrl }}" style="color:#2563eb; text-decoration:underline;">{{ $guidelinesUrl }}</a>
    </p>
@endsection

@section('action_url', url('/admin/comments'))
@section('action_text', 'Moderate Comments')
