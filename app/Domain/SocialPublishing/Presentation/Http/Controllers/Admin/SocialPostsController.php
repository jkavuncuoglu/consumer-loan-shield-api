<?php

namespace App\Domain\SocialPublishing\Presentation\Http\Controllers\Admin;

use App\Domain\SocialPublishing\Enums\SocialStatus;
use App\Domain\SocialPublishing\Models\SocialPost;
use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class SocialPostsController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $q = SocialPost::query()->with(['account:id,platform,account_name,account_handle']);

        if ($platform = $request->string('platform')->toString()) {
            $q->where('platform', $platform);
        }
        if ($status = $request->string('status')->toString()) {
            $q->where('status', $status);
        }
        if ($accountId = $request->integer('account_id')) {
            $q->where('account_id', $accountId);
        }
        if ($from = $request->date('from')) {
            $q->where('scheduled_at', '>=', $from);
        }
        if ($to = $request->date('to')) {
            $q->where('scheduled_at', '<=', $to);
        }

        $posts = $q->latest('scheduled_at')->limit(500)->get();

        $data = $posts->map(function (SocialPost $p) {
            return [
                'id' => $p->id,
                'post_id' => $p->post_id,
                'platform' => $p->platform->value ?? (string) $p->platform,
                'account' => [
                    'id' => $p->account->id ?? null,
                    'name' => $p->account->account_name ?? '',
                    'handle' => $p->account->account_handle ?? '',
                ],
                'caption' => $p->caption,
                'link_url' => $p->link_url,
                'image_path' => $p->image_path,
                'scheduled_at' => optional($p->scheduled_at)->toDateTimeString(),
                'published_at' => optional($p->published_at)->toDateTimeString(),
                'status' => $p->status->value ?? (string) $p->status,
                'failure_reason' => $p->failure_reason,
                'utm' => $p->utm_json ?? [],
            ];
        });

        return response()->json($data);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'post_id' => ['nullable', 'integer'],
            'platform' => ['required', 'in:x,facebook,linkedin'],
            'account_id' => ['required', 'integer', 'exists:social_accounts,id'],
            'caption' => ['nullable', 'string', 'max:5000'],
            'link_url' => ['nullable', 'url'],
            'image_path' => ['nullable', 'string', 'max:2048'],
            'scheduled_at' => ['required', 'date'],
            'utm' => ['nullable', 'array'],
        ]);

        $sp = new SocialPost();
        $sp->fill([
            'post_id' => $data['post_id'] ?? null,
            'platform' => $data['platform'],
            'account_id' => $data['account_id'],
            'caption' => $data['caption'] ?? null,
            'link_url' => $data['link_url'] ?? null,
            'image_path' => $data['image_path'] ?? null,
            'scheduled_at' => $data['scheduled_at'],
            'status' => SocialStatus::Scheduled,
            'utm_json' => $data['utm'] ?? null,
            'created_by' => $request->user()?->id,
            'updated_by' => $request->user()?->id,
        ]);
        $sp->save();

        return response()->json(['id' => $sp->id], 201);
    }

    public function update(Request $request, SocialPost $post): JsonResponse
    {
        $data = $request->validate([
            'caption' => ['nullable', 'string', 'max:5000'],
            'link_url' => ['nullable', 'url'],
            'image_path' => ['nullable', 'string', 'max:2048'],
            'scheduled_at' => ['nullable', 'date'],
            'status' => ['nullable', 'in:draft,scheduled,publishing,published,failed,canceled'],
            'utm' => ['nullable', 'array'],
        ]);

        $post->fill([
            'caption' => $data['caption'] ?? $post->caption,
            'link_url' => $data['link_url'] ?? $post->link_url,
            'image_path' => $data['image_path'] ?? $post->image_path,
            'utm_json' => $data['utm'] ?? $post->utm_json,
        ]);

        if (!empty($data['scheduled_at'])) {
            $post->scheduled_at = $data['scheduled_at'];
        }
        if (!empty($data['status'])) {
            $post->status = $data['status'];
        }

        $post->updated_by = $request->user()?->id;
        $post->save();

        return response()->json(['success' => true]);
    }

    public function destroy(SocialPost $post): JsonResponse
    {
        $post->status = SocialStatus::Canceled;
        $post->save();

        return response()->json(['success' => true]);
    }
}