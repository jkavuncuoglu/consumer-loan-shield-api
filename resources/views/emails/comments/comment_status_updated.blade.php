<p>Hi {{ $comment->name }},</p>
<p>Your comment on <strong>{{ $post->title }}</strong> was <strong>{{ $comment->status }}</strong>.</p>
<p>
  <strong>Your comment:</strong><br>
  <pre style="white-space:pre-wrap;font-family:inherit;">{{ $comment->body }}</pre>
</p>
<p>
  You can review our Commenting Guidelines here: <a href="{{ $guidelinesUrl }}">{{ $guidelinesUrl }}</a>
</p>
<p>Thank you for contributing to the discussion!</p>
