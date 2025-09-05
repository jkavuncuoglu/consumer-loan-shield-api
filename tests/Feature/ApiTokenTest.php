<?php

namespace Tests\Feature;

use App\Domains\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTokenTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_with_permission_can_create_api_token()
    {
        $user = User::factory()->create();

        // Ensure permission exists and is granted
        \Spatie\Permission\Models\Permission::findOrCreate('api-tokens.create');
        $user->givePermissionTo('api-tokens.create');

        $res = $this->actingAs($user)
            ->postJson('/api/tokens', [
                'name' => 'CI Token',
            ]);

        $res->assertStatus(201)
            ->assertJsonStructure(['plain_text_token', 'token' => ['id', 'name', 'created_at']]);

        $this->assertDatabaseCount('personal_access_tokens', 1);
    }

    public function test_user_without_permission_cannot_create_api_token()
    {
        $user = User::factory()->create();

        $res = $this->actingAs($user)
            ->postJson('/api/tokens', [
                'name' => 'CI Token',
            ]);

        $res->assertStatus(403);
    }
}
