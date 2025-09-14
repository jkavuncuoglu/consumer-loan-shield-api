<?php

namespace App\Domain\Content\Posts\Application\Services;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;

interface PostServiceContract
{
    /**
     * Data for blog index page (list + facets based on search).
     *
     * @param string|null $search
     * @param string|null $sort
     * @return array{posts: LengthAwarePaginator, q: string|null, sort: string, facets: array}
     */
    public function getIndexData(?string $search, ?string $sort): array;

    /**
     * Data for post detail page including CTA and related posts.
     *
     * @param string $slug
     * @return array{post: mixed, related: iterable, cta: array}
     */
    public function getPostDetails(string $slug): array;

    /**
     * Categories index page data.
     *
     * @param string|null $sort
     * @return array{categories: iterable, posts: LengthAwarePaginator, sort: string}
     */
    public function getCategoriesData(?string $sort): array;

    /**
     * Tags index page data.
     *
     * @param string|null $sort
     * @return array{tags: iterable, posts: LengthAwarePaginator, sort: string}
     */
    public function getTagsData(?string $sort): array;

    /**
     * Category page data by slug.
     *
     * @param string $slug
     * @param string|null $sort
     * @return array{category: mixed, posts: LengthAwarePaginator, sort: string}
     */
    public function getCategoryData(string $slug, ?string $sort): array;

    /**
     * Tag page data by slug.
     *
     * @param string $slug
     * @param string|null $sort
     * @return array{tag: mixed, posts: LengthAwarePaginator, sort: string}
     */
    public function getTagData(string $slug, ?string $sort): array;

    /**
     * Search page data.
     *
     * @param string|null $search
     * @param string|null $sort
     * @return array{q: string|null, posts: LengthAwarePaginator, sort: string}
     */
    public function getSearchData(?string $search, ?string $sort): array;

    /**
     * Posts feed for JSON endpoint; when $withFacets is true, includes facets.
     *
     * @param string|null $search
     * @param string|null $sort
     * @param array<int,int|string> $categoryIds
     * @param array<int,int|string> $tagIds
     * @param bool $withFacets
     * @return array{posts: LengthAwarePaginator, facets?: array}
     */
    public function getPostsFeedData(?string $search, ?string $sort, array $categoryIds = [], array $tagIds = [], bool $withFacets = false): array;

    /**
     * Get posts for navigation/selection
     *
     * @return array
     */
    public function getPostsForSelection(): array;
}
