<?php

namespace App\Domain\Privacy\Application\Services;

use App\Domain\Users\Models\User;
use App\Domain\Privacy\Models\UserConsent;
use App\Domain\Privacy\Models\DataRequest;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class PrivacyService implements PrivacyServiceContract
{
    public function recordConsent(User $user, array $consentData): void
    {
        UserConsent::updateOrCreate(
            [
                'user_id' => $user->id,
                'consent_type' => $consentData['type'] ?? 'general',
            ],
            [
                'consent_given' => $consentData['given'] ?? true,
                'consent_data' => $consentData,
                'ip_address' => request()->ip(),
                'user_agent' => request()->userAgent(),
                'privacy_policy_version' => $consentData['privacy_policy_version'] ?? '1.0',
                'cookie_policy_version' => $consentData['cookie_policy_version'] ?? '1.0',
            ]
        );
    }

    public function getUserConsent(User $user): array
    {
        $consents = UserConsent::where('user_id', $user->id)
            ->latest()
            ->get()
            ->groupBy('consent_type')
            ->map->first()
            ->toArray();

        return [
            'consents' => $consents,
            'has_marketing_consent' => isset($consents['marketing']) && $consents['marketing']['consent_given'],
            'has_analytics_consent' => isset($consents['analytics']) && $consents['analytics']['consent_given'],
            'has_functional_consent' => isset($consents['functional']) && $consents['functional']['consent_given'],
        ];
    }

    public function requestDataExport(User $user): void
    {
        // Check if there's already a pending request
        $existingRequest = DataRequest::where('user_id', $user->id)
            ->where('type', DataRequest::TYPE_EXPORT)
            ->where('status', DataRequest::STATUS_PENDING)
            ->first();

        if ($existingRequest) {
            return; // Don't create duplicate requests
        }

        DataRequest::create([
            'user_id' => $user->id,
            'type' => DataRequest::TYPE_EXPORT,
            'status' => DataRequest::STATUS_PENDING,
            'requested_at' => now(),
            'ip_address' => request()->ip(),
        ]);
    }

    public function requestDataDeletion(User $user): void
    {
        // Check if there's already a pending request
        $existingRequest = DataRequest::where('user_id', $user->id)
            ->where('type', DataRequest::TYPE_DELETION)
            ->where('status', DataRequest::STATUS_PENDING)
            ->first();

        if ($existingRequest) {
            return; // Don't create duplicate requests
        }

        DataRequest::create([
            'user_id' => $user->id,
            'type' => DataRequest::TYPE_DELETION,
            'status' => DataRequest::STATUS_PENDING,
            'requested_at' => now(),
            'ip_address' => request()->ip(),
        ]);
    }

    public function generateDataExport(User $user): Response
    {
        $exportData = [
            'user_data' => [
                'id' => $user->id,
                'first_name' => $user->first_name,
                'last_name' => $user->last_name,
                'email' => $user->email,
                'username' => $user->username,
                'created_at' => $user->created_at,
                'updated_at' => $user->updated_at,
            ],
            'consents' => UserConsent::where('user_id', $user->id)->get()->toArray(),
            'data_requests' => DataRequest::where('user_id', $user->id)->get()->toArray(),
            'posts' => $user->posts()->get(['id', 'title', 'created_at', 'published_at'])->toArray(),
            'comments' => $user->comments()->get(['id', 'content', 'created_at'])->toArray(),
            'exported_at' => now()->toISOString(),
        ];

        $filename = "user_data_export_{$user->id}_" . now()->format('Y-m-d_H-i-s') . ".json";
        $content = json_encode($exportData, JSON_PRETTY_PRINT);

        return response($content, 200, [
            'Content-Type' => 'application/json',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ]);
    }

    public function processDataDeletion(User $user): void
    {
        // Anonymize or delete user data while preserving referential integrity

        // Update user data to anonymous values
        $user->update([
            'first_name' => 'Deleted',
            'last_name' => 'User',
            'email' => 'deleted_user_' . $user->id . '@anonymized.local',
            'username' => 'deleted_user_' . $user->id,
        ]);

        // Delete or anonymize related data
        UserConsent::where('user_id', $user->id)->delete();

        // Anonymize posts (keep content but remove personal attribution)
        $user->posts()->update([
            'author_id' => null, // or keep as is if we want to preserve post history
        ]);

        // Delete comments or anonymize them
        $user->comments()->delete();

        // Mark user as deleted without actually deleting the record (soft delete alternative)
        $user->update(['deleted_at' => now()]);
    }

    public function getPrivacyPolicy(): ?string
    {
        return Cache::remember('privacy_policy', 3600, function () {
            return Storage::get('policies/privacy_policy.md') ?? null;
        });
    }

    public function updatePrivacyPolicy(string $content): void
    {
        Storage::put('policies/privacy_policy.md', $content);
        Cache::forget('privacy_policy');
    }

    public function getCookiePolicy(): ?string
    {
        return Cache::remember('cookie_policy', 3600, function () {
            return Storage::get('policies/cookie_policy.md') ?? null;
        });
    }

    public function updateCookiePolicy(string $content): void
    {
        Storage::put('policies/cookie_policy.md', $content);
        Cache::forget('cookie_policy');
    }

    public function getComplianceStats(): array
    {
        $totalUsers = User::count();
        $usersWithConsent = UserConsent::distinct('user_id')->count();
        $pendingExports = DataRequest::exports()->pending()->count();
        $pendingDeletions = DataRequest::deletions()->pending()->count();
        $completedExports = DataRequest::exports()->completed()->count();
        $completedDeletions = DataRequest::deletions()->completed()->count();

        return [
            'total_users' => $totalUsers,
            'users_with_consent' => $usersWithConsent,
            'consent_percentage' => $totalUsers > 0 ? round(($usersWithConsent / $totalUsers) * 100, 1) : 0,
            'pending_exports' => $pendingExports,
            'pending_deletions' => $pendingDeletions,
            'completed_exports' => $completedExports,
            'completed_deletions' => $completedDeletions,
            'recent_requests' => DataRequest::with('user')
                ->latest()
                ->take(10)
                ->get()
                ->toArray(),
        ];
    }
}
