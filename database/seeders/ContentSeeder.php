<?php

namespace Database\Seeders;

use App\Domains\Content\Enums\PostStatus;
use App\Domains\Content\Models\Category;
use App\Domains\Content\Models\Post;
use App\Domains\Content\Models\Tag;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class ContentSeeder extends Seeder
{
    public function run(): void
    {
        $category = Category::firstOrCreate([
            'slug' => 'general',
        ], [
            'name' => 'General',
            'description' => 'General posts',
        ]);

        $tagNews = Tag::firstOrCreate(['slug' => 'news'], ['name' => 'News']);
        $tagTips = Tag::firstOrCreate(['slug' => 'tips'], ['name' => 'Tips']);

        $post = Post::firstOrCreate([
            'slug' => 'welcome-to-the-blog',
        ], [
            'title' => 'Welcome to the Blog',
            'excerpt' => 'An introduction to our new blog.',
            'content' => 'This is your first post. Edit or delete it, then start writing!',
            'status' => PostStatus::Published,
            'category_id' => $category->id,
            'published_at' => now(),
        ]);

        $post->tags()->sync([$tagNews->id, $tagTips->id]);

        Post::firstOrCreate([
            'slug' => 'draft-example-post',
        ], [
            'title' => 'Draft Example Post',
            'excerpt' => 'This post is in draft status.',
            'content' => 'Content coming soon.',
            'status' => PostStatus::Draft,
            'category_id' => $category->id,
        ]);
    }
}
