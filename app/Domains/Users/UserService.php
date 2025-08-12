<?php

namespace App\Domains\Users;

use App\Domains\Users\Models\User;
use Illuminate\Support\Str;

class UserService
{
    /**
     * Register a user from basic auth scaffolding fields (name, email, password).
     * - Splits the full name into first_name and last_name.
     * - Leaves username null; can be set later.
     * - Relies on model's 'hashed' cast to hash the password.
     */
    public function registerFromBasic(string $name, string $email, string $password): User
    {
        [$first, $last] = $this->splitName($name);

        return User::create([
            'first_name' => $first,
            'last_name' => $last,
            'username' => null,
            'email' => $email,
            'password' => $password,
        ]);
    }

    /**
     * Create a user from an already validated array of domain fields.
     * This can be used together with UserInsertRequest->validated().
     */
    public function create(array $validated): User
    {
        // Rely on fillable and casts for safety/hashing
        return User::create($validated);
    }

    private function splitName(string $name): array
    {
        $name = trim(preg_replace('/\s+/', ' ', $name));
        if ($name === '') {
            return ['User', ''];
        }
        $parts = explode(' ', $name, 2);
        if (count($parts) === 1) {
            return [$parts[0], ''];
        }
        return [$parts[0], $parts[1]];
    }
}
