<?php

namespace App\Domains\Content\Mail;

use App\Domains\Content\Models\Comment;
use App\Domains\Content\Models\Post;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class CommentStatusUpdated extends Mailable
{
    use Queueable;
    use SerializesModels;

    public function __construct(public Comment $comment, public Post $post)
    {
    }

    public function build()
    {
        $subject = sprintf('Your comment was %s: %s', $this->comment->status, $this->post->title ?? 'Post');

        return $this->subject($subject)
            ->view('emails.comments.comment_status_updated')
            ->with([
                'comment' => $this->comment,
                'post' => $this->post,
                'guidelinesUrl' => url('/comment-guidelines'),
            ]);
    }
}
