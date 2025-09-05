<?php

namespace App\Domains\Users\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Carbon;

class TokenController extends Controller
{
    /**
     * List current user's API tokens (Sanctum personal access tokens meta only).
     */
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        // personal access tokens relationship exists via HasApiTokens
        $tokens = $user->tokens()->latest()->get(['id', 'name', 'abilities', 'expires_at', 'last_used_at', 'created_at']);

        return response()->json(['data' => $tokens]);
    }

    /**
     * List available abilities/scopes a user may assign to tokens.
     * In a real app this could be dynamic based on user permissions/roles.
     */
    public function abilities(Request $request): JsonResponse
    {
        // Base abilities covering our domains: cars, loans, car-values, service-recalls, content, editorial, media, social
        $abilities = [
            // Domain: Vehicles / Loans / Values / Recalls
            'cars:read', 'cars:write',
            'loans:read', 'loans:write',
            'car-values:read', 'car-values:write',
            'service-recalls:read', 'service-recalls:write',
            // Content domain
            'content:view', 'content:create', 'content:edit', 'content:delete', 'content:publish',
            // Editorial domain
            'editorial:approve', 'editorial:schedule', 'editorial:manage',
            // Media domain
            'media:view', 'media:upload', 'media:edit', 'media:delete', 'media:manage',
            // Social Publishing domain
            'social:view', 'social:publish', 'social:schedule', 'social:manage-accounts', 'social:delete',
        ];

        return response()->json(['data' => $abilities]);
    }

    /**
     * Create a new personal access token.
     * Returns the plain text token once; client must store securely.
     */
    public function store(Request $request): JsonResponse
    {
        $user = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'abilities' => ['sometimes', 'array'],
            'abilities.*' => ['string'],
            'expires_at' => ['nullable', 'date'],
        ]);

        $abilities = $validated['abilities'] ?? ['*'];

        // Optional: Restrict abilities with Gate/policy if using permissions
        // For now, ensure non-empty array
        if (empty($abilities)) {
            $abilities = ['*'];
        }

        // Laravel 12 Sanctum createToken supports name, abilities, expiresAt
        $token = $user->createToken(
            $validated['name'],
            $abilities,
            expiresAt: isset($validated['expires_at']) ? Carbon::parse($validated['expires_at']) : null
        );

        return response()->json([
            'plain_text_token' => $token->plainTextToken,
            'token' => [
                'id' => $token->accessToken->id,
                'name' => $token->accessToken->name,
                'last_used_at' => $token->accessToken->last_used_at,
                'created_at' => $token->accessToken->created_at,
            ],
        ], 201);
    }

    /**
     * Revoke/delete a token by id.
     */
    public function destroy(Request $request, int $tokenId): JsonResponse
    {
        $user = $request->user();

        $token = $user->tokens()->where('id', $tokenId)->first();
        if (!$token) {
            return response()->json(['message' => 'Token not found'], 404);
        }

        $token->delete();

        return response()->json(['status' => 'revoked']);
    }
}
