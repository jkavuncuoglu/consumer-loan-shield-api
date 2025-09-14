<?php

namespace App\Domain\Privacy\Application\Services;

use App\Domain\Users\Models\User;
use Illuminate\Http\Response;

interface PrivacyServiceContract
{
    /**
     * Record user consent for cookies/privacy policy
     */
    public function recordConsent(User $user, array $consentData): void;

    /**
     * Get user's current consent status
     */
    public function getUserConsent(User $user): array;

    /**
     * Create data export request for user
     */
    public function requestDataExport(User $user): void;

    /**
     * Create data deletion request for user
     */
    public function requestDataDeletion(User $user): void;

    /**
     * Generate data export file for user
     */
    public function generateDataExport(User $user): Response;

    /**
     * Process data deletion for user
     */
    public function processDataDeletion(User $user): void;

    /**
     * Get privacy policy content
     */
    public function getPrivacyPolicy(): ?string;

    /**
     * Update privacy policy content
     */
    public function updatePrivacyPolicy(string $content): void;

    /**
     * Get cookie policy content
     */
    public function getCookiePolicy(): ?string;

    /**
     * Update cookie policy content
     */
    public function updateCookiePolicy(string $content): void;

    /**
     * Get GDPR compliance status for admin dashboard
     */
    public function getComplianceStats(): array;
}
