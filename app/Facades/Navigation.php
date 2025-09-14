<?php

namespace App\Facades;

use App\Domain\Content\Application\Services\NavigationServiceContract;
use Illuminate\Support\Facades\Facade;

/**
 * @method static array getNavigationForAdmin()
 * @method static array getNavigationForPublic(string $location = 'main')
 * @method static array getMenuLocations()
 * @method static array createNavigationItem(array $data)
 * @method static array updateNavigationItem(int $id, array $data)
 * @method static bool deleteNavigationItem(int $id)
 * @method static bool reorderNavigationItems(array $items)
 */
class Navigation extends Facade
{
    protected static function getFacadeAccessor()
    {
        return NavigationServiceContract::class;
    }
}