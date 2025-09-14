<?php

namespace Database\Seeders;

use App\Domain\Content\Posts\Enums\PostStatus;
use App\Domain\Content\Posts\Models\Category;
use App\Domain\Content\Posts\Models\Post;
use App\Domain\Content\Posts\Models\Tag;
use Illuminate\Database\Seeder;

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
