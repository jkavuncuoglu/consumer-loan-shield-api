<?php

namespace App\Domain\Admin\Presentation\Http\Controllers\Blog;

use App\Http\Controllers\Controller;
use Canvas\Events\PostViewed;
use Canvas\Models\Post;
use Canvas\Models\Tag;
use Canvas\Models\Topic;
use Canvas\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;

class AdminBlogApiController extends Controller
{
    /** List posts (published) */
    public function getPosts(Request $request): LengthAwarePaginator
    {
        return Post::latest()->published()->with('user', 'topic')->paginate();
    }

    /** Show a post by slug */
    public function showPost(Request $request, string $slug): JsonResponse
    {
        $post = Post::with('user', 'tags', 'topic')->firstWhere('slug', $slug);
        if ($post) {
            event(new PostViewed($post));

            return response()->json($post, 200);
        }

        return response()->json(null, 404);
    }

    /** Show a post by ID */
    public function showPostById(Request $request, string $id): JsonResponse
    {
        $post = Post::with('user', 'tags', 'topic')->find($id);

        return $post ? response()->json($post, 200) : response()->json(null, 404);
    }

    /** List tags */
    public function getTags(Request $request): string
    {
        return Tag::all()->toJson();
    }

    /** List topics (categories) */
    public function getTopics(Request $request): string
    {
        return Topic::all()->toJson();
    }

    /** Show a user */
    public function showUser(Request $request, string $id): JsonResponse
    {
        $user = User::with('posts')->find($id);

        return $user ? response()->json($user, 200) : response()->json(null, 404);
    }
}