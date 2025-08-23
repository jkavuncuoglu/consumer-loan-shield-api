<?php

namespace App\Domains\Content\Mail;

use App\Domains\Content\Models\Comment;
use App\Domains\Content\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class NewCommentSubmitted extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Comment $comment, public Post $post)
    {
    }

    public function build()
    {
        return $this->subject('New comment awaiting moderation: ' . ($this->post->title ?? 'Post'))
            ->view('emails.comments.new_comment_submitted')
            ->with([
                'comment' => $this->comment,
                'post' => $this->post,
                'guidelinesUrl' => url('/comment-guidelines'),
            ]);
    }
}
