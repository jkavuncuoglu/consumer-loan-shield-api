<p>New comment submitted on: <strong>{{ $post->title }}</strong></p>
<p>
  <strong>From:</strong> {{ $comment->name }} ({{ $comment->email }})<br>
  <strong>Comment:</strong><br>
  <pre style="white-space:pre-wrap;font-family:inherit;">{{ $comment->body }}</pre>
</p>
<p>Status: {{ $comment->status }}</p>
<p>
  Please review this comment in the admin panel.
</p>
<p>
  Commenting Guidelines: <a href="{{ $guidelinesUrl }}">{{ $guidelinesUrl }}</a>
</p>
