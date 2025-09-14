<?php

namespace App\Domain\Content\Posts\Presentation\Http\Controllers\Web;

use App\Domain\Content\Posts\Enums\PostStatus;
use App\Domain\Content\Posts\Mail\NewCommentSubmitted;
use App\Domain\Content\Posts\Models\Comment;
use App\Domain\Content\Posts\Models\CommentBlacklist;
use App\Domain\Content\Posts\Models\Post;
use App\Domain\Users\Models\User;
use App\Http\Controllers\Controller;
use App\Support\Security\CaptchaSettingsRepository;
use App\Support\Security\CaptchaVerifier;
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
            'captcha_token' => ['nullable', 'string'],
            'ts' => ['nullable'],
        ]);

        // Anti-bot: honeypot + min submit time + CAPTCHA
        $captchaSettings = app(CaptchaSettingsRepository::class)->getAll();
        // Honeypot
        if (!empty($captchaSettings['honeypot_enabled'])) {
            $hpField = (string)($captchaSettings['honeypot_field'] ?? 'company');
            if ($hpField && trim((string)$request->input($hpField, '')) !== '') {
                return response()->json(['message' => 'Spam detected (honeypot)'], 422);
            }
        }
        // Min submit seconds: expect client sent millisecond timestamp when form shown
        $minSec = (int)($captchaSettings['min_submit_seconds'] ?? 0);
        if ($minSec > 0) {
            $ts = (int)($validated['ts'] ?? 0);
            $nowMs = (int) floor(microtime(true) * 1000);
            if ($ts > 0 && ($nowMs - $ts) < ($minSec * 1000)) {
                return response()->json(['message' => 'Form submitted too quickly'], 422);
            }
        }
        // CAPTCHA verify
        if (!empty($captchaSettings['enabled'])) {
            $action = (string)($captchaSettings['actions']['comment'] ?? 'comment');
            $ver = app(CaptchaVerifier::class)->verify((string)($validated['captcha_token'] ?? ''), $action, $captchaSettings);
            if (!$ver['ok']) {
                return response()->json(['message' => 'CAPTCHA verification failed'], 422);
            }
        }

        // Blacklist check (case-insensitive on body)
        $bodyLower = Str::lower($validated['body']);
        $matched = false;
        $keywords = CommentBlacklist::query()->where('active', true)->pluck('keyword')->all();
        foreach ($keywords as $kw) {
            $kw = trim((string)$kw);
            if ($kw === '') {
                continue;
            }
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
