<?php

namespace App\Domain\Content\Application\Services;

interface NavigationServiceContract
{
    /**
     * Get navigation items for a specific menu location
     */
    public function getNavigationByLocation(string $location = 'main'): array;

    /**
     * Get all navigation items for admin management
     */
    public function getNavigationForAdmin(): array;

    /**
     * Get navigation for public display
     */
    public function getNavigationForPublic(string $location = 'main'): array;

    /**
     * Create a new navigation item
     */
    public function createNavigationItem(array $data): array;

    /**
     * Update a navigation item
     */
    public function updateNavigationItem(int $id, array $data): array;

    /**
     * Delete a navigation item
     */
    public function deleteNavigationItem(int $id): bool;

    /**
     * Reorder navigation items
     */
    public function reorderNavigationItems(array $items): bool;

    /**
     * Get available menu locations
     */
    public function getMenuLocations(): array;

    /**
     * Get navigation tree structure
     */
    public function getNavigationTree(string $location = 'main'): array;

    /**
     * Get available pages and posts for navigation
     */
    public function getAvailableContent(): array;
}