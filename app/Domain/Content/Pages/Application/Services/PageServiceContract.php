<?php

namespace App\Domain\Content\Pages\Application\Services;

interface PageServiceContract
{
    /**
     * Get paginated pages for admin
     */
    public function getPagesForAdmin(array $filters = []): array;

    /**
     * Get a single page by ID for admin
     */
    public function getPageForAdmin(int $id): array;

    /**
     * Get a page by slug for public display
     */
    public function getPageBySlug(string $slug): array;

    /**
     * Get the homepage
     */
    public function getHomepage(): array;

    /**
     * Create a new page
     */
    public function createPage(array $data): array;

    /**
     * Update a page
     */
    public function updatePage(int $id, array $data): array;

    /**
     * Delete a page (soft delete)
     */
    public function deletePage(int $id): bool;

    /**
     * Restore a deleted page
     */
    public function restorePage(int $id): bool;

    /**
     * Force delete a page
     */
    public function forceDeletePage(int $id): bool;

    /**
     * Set a page as homepage
     */
    public function setAsHomepage(int $id): bool;

    /**
     * Get available page templates
     */
    public function getAvailableTemplates(): array;

    /**
     * Get pages for navigation/selection
     */
    public function getPagesForSelection(): array;
}