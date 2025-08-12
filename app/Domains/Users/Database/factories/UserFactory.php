<?php

namespace App\Domains\Users\Database\factories;

use App\Domains\Users\Enums\Gender;
use App\Domains\Users\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Domains\Users\Models\User>
 */
class UserFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var class-string<\App\Domains\Users\Models\User>
     */
    protected $model = User::class;

    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $firstName = fake()->firstName();
        $lastName = fake()->lastName();
        $usernameBase = Str::slug($firstName.'.'.$lastName);

        return [
            'first_name' => $firstName,
            'last_name' => $lastName,
            'username' => $usernameBase . fake()->unique()->numberBetween(1, 9999),

            'email' => fake()->unique()->safeEmail(),
            'phone' => fake()->optional(0.7)->e164PhoneNumber(),

            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),

            'date_of_birth' => fake()->optional(0.6)->date(max: '-18 years'),
            'gender' => fake()->randomElement(Gender::cases()),

            'address_line1' => fake()->optional(0.8)->streetAddress(),
            'address_line2' => fake()->optional(0.3)->secondaryAddress(),
            'city' => fake()->optional(0.8)->city(),
            'state' => fake()->optional(0.8)->state(),
            'postal_code' => fake()->optional(0.8)->postcode(),
            'country' => fake()->optional(0.9)->country() ?: 'United States',

            'email_verified_at' => fake()->optional(0.7)->dateTimeBetween('-1 year', 'now'),
            'phone_verified_at' => fake()->optional(0.5)->dateTimeBetween('-1 year', 'now'),

            'two_factor_enabled' => fake()->boolean(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,

            'accepts_marketing' => fake()->boolean(30),
            'referral_code' => fake()->optional(0.2)->bothify('REF-####-????'),
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }
}
