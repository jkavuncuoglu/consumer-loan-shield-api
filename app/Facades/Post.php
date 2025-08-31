<?php

namespace App\Facades;

use App\Domains\Content\Application\Services\PostServiceContract;
use Illuminate\Support\Facades\Facade;

/**
 * @method static array getIndexData(?string $search, ?string $sort)
 * @method static array getPostDetails(string $slug)
 * @method static array getCategoriesData(?string $sort)
 * @method static array getTagsData(?string $sort)
 * @method static array getCategoryData(string $slug, ?string $sort)
 * @method static array getTagData(string $slug, ?string $sort)
 * @method static array getSearchData(?string $search, ?string $sort)
 * @method static array getPostsFeedData(?string $search, ?string $sort, array $categoryIds = [], array $tagIds = [], bool $withFacets = false)
 */
class Post extends Facade
{
    protected static function getFacadeAccessor()
    {
        return PostServiceContract::class;
    }
}
