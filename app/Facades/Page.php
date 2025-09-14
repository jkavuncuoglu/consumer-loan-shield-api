<?php

namespace App\Facades;

use App\Domain\Content\Pages\Application\Services\PageServiceContract;
use Illuminate\Support\Facades\Facade;

/**
 * @method static array getPagesForAdmin(array $filters = [])
 * @method static array getPageForAdmin(int $id)
 * @method static array getPageBySlug(string $slug)
 * @method static array getHomepage()
 * @method static array createPage(array $data)
 * @method static array updatePage(int $id, array $data)
 * @method static bool deletePage(int $id)
 * @method static bool restorePage(int $id)
 * @method static bool forceDeletePage(int $id)
 * @method static bool setAsHomepage(int $id)
 * @method static array getAvailableTemplates()
 * @method static array getPagesForSelection()
 */
class Page extends Facade
{
    protected static function getFacadeAccessor()
    {
        return PageServiceContract::class;
    }
}