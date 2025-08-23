<?php

namespace App\Domains\Editorial\Http\Controllers\Admin;

use App\Domains\Content\Models\Post;
use App\Domains\Editorial\Models\EditorialRecord;
use App\Domains\Editorial\Models\PostLink;
use App\Domains\Editorial\Models\Reference;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Inertia\Inertia;
use Inertia\Response;

class EditorialController extends Controller
{
    public function board(Request $request): Response
    {
        $statuses = ['draft', 'in_review', 'approved', 'scheduled', 'published'];

        $rows = DB::table('posts as p')
            ->leftJoin('editorial_meta as e', 'e.post_id', '=', 'p.id')
            ->select('p.id', 'p.title', 'p.slug', 'p.status as post_status', DB::raw("COALESCE(e.status, 'draft') as editorial_status"), 'p.category_id')
            ->orderByDesc('p.updated_at')
            ->limit(200)
            ->get();

        $columns = [];
        foreach ($statuses as $s) {
            $columns[$s] = $rows->where('editorial_status', $s)->values();
        }

        return Inertia::render('admin/content/editorial/Board', [
            'statuses' => $statuses,
            'columns' => $columns,
        ]);
    }

    public function metaShow(Post $post)
    {
        $meta = EditorialRecord::firstOrCreate(
            ['post_id' => $post->id],
            ['status' => 'draft', 'checklist_json' => $this->defaultChecklist()],
        );

        return response()->json($meta);
    }

    public function metaUpdate(Request $request, Post $post)
    {
        $data = $request->validate([
            'owner_id' => ['nullable', 'integer', 'exists:users,id'],
            'status' => ['nullable', 'in:draft,in_review,approved,scheduled,published'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'checklist_json' => ['nullable', 'array'],
        ]);
        $meta = EditorialRecord::firstOrCreate(['post_id' => $post->id], ['status' => 'draft']);
        $meta->fill($data);
        if (empty($meta->checklist_json)) {
            $meta->checklist_json = $this->defaultChecklist();
        }
        $meta->save();
        $this->logEvent($post->id, $request->user()?->id, 'meta.updated', $data);

        return response()->json(['message' => 'Editorial meta updated', 'meta' => $meta]);
    }

    public function changeStatus(Request $request)
    {
        $data = $request->validate([
            'post_id' => ['required', 'integer', 'exists:posts,id'],
            'status' => ['required', 'in:draft,in_review,approved,scheduled,published'],
        ]);
        $meta = EditorialRecord::firstOrCreate(['post_id' => $data['post_id']], ['status' => 'draft']);
        $meta->status = $data['status'];
        $meta->save();
        $this->logEvent($data['post_id'], $request->user()?->id, 'status.changed', ['status' => $data['status']]);

        return response()->json(['message' => 'Status updated']);
    }

    public function suggestLinks(Request $request)
    {
        $postId = (int) $request->query('post_id');
        $q = trim((string)$request->query('q', ''));
        $limit = min(20, max(1, (int)$request->query('limit', 8)));

        $query = Post::query()->select('id', 'title', 'slug', 'category_id')
            ->whereNull('deleted_at');
        if ($postId) {
            $post = Post::with('tags:id')->find($postId);
            if ($post) {
                $tagIds = DB::table('post_tag')->where('post_id', $post->id)->pluck('tag_id');
                $query->where('id', '<>', $post->id)
                    ->when($post->category_id, fn ($q2) => $q2->orWhere('category_id', $post->category_id))
                    ->when($tagIds->count() > 0, function ($q2) use ($tagIds) {
                        $q2->orWhereIn('id', function ($sub) use ($tagIds) {
                            $sub->from('post_tag')->select('post_id')->whereIn('tag_id', $tagIds);
                        });
                    });
            }
        }
        if ($q !== '') {
            $query->where(function ($qq) use ($q) {
                $qq->where('title', 'like', "%$q%")
                   ->orWhere('slug', 'like', "%$q%");
            });
        }
        $items = $query->orderByDesc('published_at')->limit($limit)->get();

        return response()->json($items);
    }

    public function insertLink(Request $request)
    {
        $data = $request->validate([
            'source_post_id' => ['required', 'integer', 'exists:posts,id'],
            'target_post_id' => ['required', 'integer', 'exists:posts,id', 'different:source_post_id'],
            'anchor_text' => ['nullable', 'string', 'max:512'],
        ]);
        $exists = PostLink::query()->where($data)->exists();
        if (!$exists) {
            PostLink::create($data);
            $this->logEvent($data['source_post_id'], $request->user()?->id, 'internal_link.inserted', $data);
        }

        return response()->json(['created' => !$exists]);
    }

    public function referencesIndex(Post $post)
    {
        return response()->json(Reference::where('post_id', $post->id)->orderByDesc('id')->get());
    }

    public function referencesStore(Request $request, Post $post)
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:2048'],
            'description' => ['nullable', 'string'],
            'rel' => ['required', 'in:nofollow,sponsored,external,none'],
        ]);
        $ref = Reference::create(array_merge($data, ['post_id' => $post->id]));
        $this->logEvent($post->id, $request->user()?->id, 'reference.created', ['id' => $ref->id]);

        return response()->json($ref);
    }

    public function referencesUpdate(Request $request, Post $post, Reference $reference)
    {
        abort_unless($reference->post_id === $post->id, 404);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'url' => ['required', 'url', 'max:2048'],
            'description' => ['nullable', 'string'],
            'rel' => ['required', 'in:nofollow,sponsored,external,none'],
            'archived' => ['nullable', 'boolean'],
        ]);
        if (!empty($data['archived'])) {
            $reference->archived_at = now();
        }
        $reference->fill($data);
        unset($reference['archived']);
        $reference->save();
        $this->logEvent($post->id, $request->user()?->id, 'reference.updated', ['id' => $reference->id]);

        return response()->json($reference);
    }

    public function referencesDestroy(Request $request, Post $post, Reference $reference)
    {
        abort_unless($reference->post_id === $post->id, 404);
        $reference->delete();
        $this->logEvent($post->id, $request->user()?->id, 'reference.deleted', ['id' => $reference->id]);

        return response()->json(['message' => 'Deleted']);
    }

    private function logEvent(int $postId, ?int $userId, string $type, array $payload = []): void
    {
        DB::table('editorial_events')->insert([
            'post_id' => $postId,
            'user_id' => $userId,
            'event_type' => $type,
            'payload' => json_encode($payload),
            'created_at' => now(),
        ]);
    }

    private function defaultChecklist(): array
    {
        return [
            'seo_title' => false,
            'seo_description' => false,
            'h1_present' => false,
            'readability' => null,
            'images_alt' => false,
            'cta_present' => false,
            'internal_links_min' => 2,
        ];
    }
}
