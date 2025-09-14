<?php

namespace App\Domain\Users\Presentation\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Spatie\Permission\Models\Permission;

class TokenController extends Controller
{
    /**
     * Display a listing of the user's API tokens.
     */
    public function index(Request $request): JsonResponse
    {
        $tokens = $request->user()->tokens()->get();

        return response()->json([
            'data' => $tokens->map(function ($token) {
                return [
                    'id' => $token->id,
                    'name' => $token->name,
                    'abilities' => $token->abilities,
                    'last_used_at' => $token->last_used_at,
                    'created_at' => $token->created_at,
                ];
            })
        ]);
    }

    /**
     * Get available token abilities.
     */
    public function abilities(): JsonResponse
    {
        // Prefer abilities seeded into Spatie permissions with the 'sanctum' guard
        try {
            $dbAbilities = \Spatie\Permission\Models\Permission::query()
                ->where('guard_name', 'sanctum')
                ->orderBy('name')
                ->pluck('name')
                ->toArray();
        } catch (\Throwable $e) {
            $dbAbilities = [];
        }

        $fallback = [
            'cars:read','cars:write',
            'loans:read','loans:write',
            'car-values:read','car-values:write',
            'service-recalls:read','service-recalls:write',
            'content:view','content:create','content:edit','content:delete','content:publish',
            'editorial:approve','editorial:schedule','editorial:manage',
            'media:view','media:upload','media:edit','media:delete','media:manage',
            'social:view','social:publish','social:schedule','social:manage-accounts','social:delete',
        ];

        $abilities = !empty($dbAbilities) ? $dbAbilities : (array) (config('sanctum.permissions') ?: $fallback);

        return response()->json([
            'data' => array_values($abilities),
        ]);
    }

    /**
     * Store a newly created API token.
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'abilities' => 'array',
            'abilities.*' => 'string',
        ]);

        $token = $request->user()->createToken(
            $request->name,
            $request->abilities ?? ['read']
        );

        return response()->json([
            'token' => [
                'id' => $token->accessToken->id,
                'name' => $token->accessToken->name,
                'abilities' => $token->accessToken->abilities,
                'plain_text_token' => $token->plainTextToken,
                'created_at' => $token->accessToken->created_at,
            ]
        ], 201);
    }

    /**
     * Remove the specified API token.
     */
    public function destroy(Request $request, string $tokenId): JsonResponse
    {
        $token = $request->user()->tokens()->where('id', $tokenId)->first();

        if (!$token) {
            return response()->json([
                'message' => 'Token not found'
            ], 404);
        }

        $token->delete();

        return response()->json([
            'message' => 'Token deleted successfully'
        ]);
    }
}
