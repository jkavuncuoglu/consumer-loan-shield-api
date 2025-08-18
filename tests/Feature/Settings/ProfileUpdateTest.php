<?php

namespace Tests\Feature\Settings;

use App\Domains\Users\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProfileUpdateTest extends TestCase
{
    use RefreshDatabase;

    public function test_profile_page_is_displayed()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->get('/profile');

        $response->assertOk();
    }

    public function test_profile_information_can_be_updated_without_email()
    {
        $user = User::factory()->create();

        $payload = [
            'first_name' => 'Test',
            'last_name' => 'User',
            'gender' => $user->gender->value,
            'phone' => '+10000000000',
            'address_line1' => '123 Main St',
            'city' => 'Metropolis',
            'state' => 'NY',
            'postal_code' => '10001',
            'country' => 'United States',
            'accepts_marketing' => true,
            // Attempt to change email should be ignored by backend
            'email' => 'new-email@example.com',
        ];

        $response = $this
            ->actingAs($user)
            ->patch('/profile', $payload);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();

        $this->assertSame('Test', $user->first_name);
        $this->assertSame('User', $user->last_name);
        $this->assertSame('+10000000000', $user->phone);
        $this->assertSame('123 Main St', $user->address_line1);
        $this->assertSame('Metropolis', $user->city);
        $this->assertSame('NY', $user->state);
        $this->assertSame('10001', $user->postal_code);
        $this->assertSame('United States', $user->country);
        $this->assertTrue((bool) $user->accepts_marketing);
        // Email unchanged
        $this->assertNotSame('new-email@example.com', $user->email);
    }

    public function test_email_cannot_be_updated_via_profile()
    {
        $user = User::factory()->create();
        $originalEmail = $user->email;
        $originalVerifiedAt = $user->email_verified_at;

        $response = $this
            ->actingAs($user)
            ->patch('/profile', [
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'gender' => $user->gender->value,
                'email' => 'another@example.com',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/profile');

        $user->refresh();
        $this->assertSame($originalEmail, $user->email);
        $this->assertEquals($originalVerifiedAt, $user->email_verified_at);
    }

    public function test_user_can_delete_their_account()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->delete('/profile', [
                'password' => 'password',
            ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect('/');

        $this->assertGuest();
        // Soft delete means the record is trashed and fresh() returns null by default
        $this->assertNull($user->fresh());
    }

    public function test_correct_password_must_be_provided_to_delete_account()
    {
        $user = User::factory()->create();

        $response = $this
            ->actingAs($user)
            ->from('/profile')
            ->delete('/profile', [
                'password' => 'wrong-password',
            ]);

        $response
            ->assertSessionHasErrors('password')
            ->assertRedirect('/profile');

        $this->assertNotNull($user->fresh());
    }
}
