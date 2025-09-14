<?php

namespace App\Domain\Content\Posts\Presentation\Http\Controllers\Admin;

use App\Domain\Content\Posts\Mail\CommentStatusUpdated;
use App\Domain\Content\Posts\Models\Comment;
use App\Domain\Content\Posts\Models\Post;
use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Inertia\Inertia;
use Inertia\Response;

class CommentsController extends Controller
{
    public function index(Request $request): Response
    {
        $status = $request->string('status')->toString();

        $query = Comment::query()->with(['post:id,title,slug']);
        if (in_array($status, [Comment::STATUS_PENDING, Comment::STATUS_APPROVED, Comment::STATUS_REJECTED], true)) {
            $query->where('status', $status);
        }

        $comments = $query->orderByDesc('created_at')->paginate(20)->withQueryString();

        return Inertia::render('admin/content/comments/Index', [
            'comments' => $comments,
            'filters' => [
                'status' => $status ?: null,
            ],
            'statuses' => [Comment::STATUS_PENDING, Comment::STATUS_APPROVED, Comment::STATUS_REJECTED],
        ]);
    }

    public function approve(Comment $comment): RedirectResponse
    {
        $comment->status = Comment::STATUS_APPROVED;
        $comment->save();
        $this->notifyUser($comment);

        return back()->with('success', 'Comment approved');
    }

    public function reject(Comment $comment): RedirectResponse
    {
        $comment->status = Comment::STATUS_REJECTED;
        $comment->save();
        $this->notifyUser($comment);

        return back()->with('success', 'Comment rejected');
    }

    public function destroy(Comment $comment): RedirectResponse
    {
        $comment->delete();

        return back()->with('success', 'Comment deleted');
    }

    public function bulk(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'ids' => ['required', 'array'],
            'ids.*' => ['integer', 'exists:comments,id'],
            'action' => ['required', 'in:approve,reject,delete'],
        ]);

        $comments = Comment::whereIn('id', $data['ids'])->get();
        foreach ($comments as $comment) {
            if ($data['action'] === 'approve') {
                $comment->status = Comment::STATUS_APPROVED;
                $comment->save();
                $this->notifyUser($comment);
            } elseif ($data['action'] === 'reject') {
                $comment->status = Comment::STATUS_REJECTED;
                $comment->save();
                $this->notifyUser($comment);
            } else {
                $comment->delete();
            }
        }

        return back()->with('success', 'Bulk action completed');
    }

    private function notifyUser(Comment $comment): void
    {
        try {
            $post = Post::find($comment->post_id);
            if ($post && $comment->email) {
                Mail::to($comment->email)->queue(new CommentStatusUpdated($comment, $post));
            }
        } catch (\Throwable $e) {
            // ignore failures
        }
    }
}
