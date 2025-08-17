<?php

namespace App\Domains\Content\Http\Controllers\Web;

use App\Domains\Content\Models\Comment;
use App\Domains\Content\Models\CommentBlacklist;
use App\Domains\Content\Models\Post;
use App\Domains\Content\Enums\PostStatus;
use App\Domains\Users\Models\User;
use App\Domains\Content\Mail\NewCommentSubmitted;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class CommentsController extends Controller
{
    // GET /blog/api/posts/{slug}/comments
    public function index(Request $request, string $slug)
    {
        $post = Post::where('slug', $slug)
            ->where('status', PostStatus::Published)
            ->firstOrFail();

        $comments = Comment::query()
            ->where('post_id', $post->id)
            ->where('status', Comment::STATUS_APPROVED)
            ->orderBy('created_at', 'asc')
            ->get(['id', 'name', 'body', 'created_at']);

        return response()->json([
            'data' => $comments,
        ]);
    }

    // POST /blog/api/posts/{slug}/comments
    public function store(Request $request, string $slug)
    {
        $post = Post::where('slug', $slug)
            ->where('status', PostStatus::Published)
            ->firstOrFail();

        $validated = $request->validate([
            'body' => ['required', 'string', 'min:5', 'max:5000'],
        ]);

        // Blacklist check (case-insensitive on body)
        $bodyLower = Str::lower($validated['body']);
        $matched = false;
        $keywords = CommentBlacklist::query()->where('active', true)->pluck('keyword')->all();
        foreach ($keywords as $kw) {
            $kw = trim((string)$kw);
            if ($kw === '') continue;
            if (Str::contains($bodyLower, Str::lower($kw))) {
                $matched = true;
                break;
            }
        }

        $comment = new Comment();
        $comment->post_id = $post->id;
        $u = $request->user();
        $displayName = trim(((string)($u->first_name ?? '')) . ' ' . ((string)($u->last_name ?? '')));
        if ($displayName === '') {
            $displayName = $u->name ?? $u->username ?? 'User';
        }
        $comment->name = $displayName;
        $comment->email = (string)($u->email ?? '');
        $comment->body = $validated['body'];
        $comment->status = $matched ? Comment::STATUS_REJECTED : Comment::STATUS_PENDING;
        $comment->save();

        // Notify admins about new pending comment
        try {
            $admins = User::role(['admin', 'superadmin'])->get(['email', 'first_name', 'last_name']);
            foreach ($admins as $admin) {
                if ($admin->email) {
                    Mail::to($admin->email)->queue(new NewCommentSubmitted($comment, $post));
                }
            }
        } catch (\Throwable $e) {
            // Silently ignore mailing issues to not block the request
        }

        return response()->json([
            'status' => 'ok',
            'message' => $matched
                ? 'Your comment contains disallowed content and was rejected.'
                : 'Thanks! Your comment was received and is awaiting moderation.',
        ], 201);
    }
}
