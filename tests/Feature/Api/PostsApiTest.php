<?php

namespace Tests\Feature\Api;

use App\Domain\Content\Posts\Enums\PostStatus;
use App\Domain\Content\Posts\Models\Post;
use App\Domain\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Str;
use Laravel\Sanctum\Sanctum;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class PostsApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        // Ensure the permission exists for tests
        Permission::findOrCreate('manage-content', 'web');
    }

    public function test_can_create_post(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('manage-content');
        Sanctum::actingAs($user);

        $payload = [
            'title' => 'My First Post',
            'status' => PostStatus::Draft->value,
            'content' => 'Body here',
        ];

        $response = $this->postJson('/api/posts', $payload);
        $response->assertCreated()
            ->assertJsonPath('post.title', 'My First Post')
            ->assertJsonPath('post.status', PostStatus::Draft->value);

        $this->assertDatabaseHas('posts', [
            'title' => 'My First Post',
            'slug' => Str::slug('My First Post'),
            'author_id' => $user->id,
        ]);
    }

    public function test_validation_fails_without_title(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('manage-content');
        Sanctum::actingAs($user);

        $payload = [
            'status' => PostStatus::Draft->value,
        ];

        $response = $this->postJson('/api/posts', $payload);
        $response->assertStatus(422)->assertJsonValidationErrors(['title']);
    }

    public function test_can_update_post_and_create_revision(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('manage-content');
        Sanctum::actingAs($user);

        $post = Post::create([
            'title' => 'Original Title',
            'slug' => 'original-title',
            'status' => PostStatus::Draft->value,
            'author_id' => $user->id,
        ]);

        $response = $this->patchJson("/api/posts/{$post->id}", [
            'title' => 'Updated Title',
            'status' => PostStatus::Draft->value,
        ]);

        $response->assertOk()->assertJsonPath('post.title', 'Updated Title');

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Updated Title',
        ]);

        // A revision should be created
        $this->assertDatabaseHas('revisions', [
            'post_id' => $post->id,
            'title' => 'Original Title',
        ]);
    }

    public function test_can_delete_post(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo('manage-content');
        Sanctum::actingAs($user);

        $post = Post::create([
            'title' => 'Delete Me',
            'slug' => 'delete-me',
            'status' => PostStatus::Draft->value,
            'author_id' => $user->id,
        ]);

        $response = $this->deleteJson("/api/posts/{$post->id}");
        $response->assertNoContent();

        $this->assertSoftDeleted('posts', ['id' => $post->id]);
    }
}
