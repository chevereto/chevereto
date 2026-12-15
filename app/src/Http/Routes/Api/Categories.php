<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

declare(strict_types=1);

namespace Chevereto\Http\Routes\Api;

use Chevere\Router\Interfaces\RoutesInterface;
use Chevereto\Authorization\RoleName;
use Chevereto\Http\Controllers\Api\Category\CategoriesGet;
use Chevereto\Http\Controllers\Api\Category\CategoriesPost;
use Chevereto\Http\Controllers\Api\Category\CategoryDelete;
use Chevereto\Http\Controllers\Api\Category\CategoryGet;
use Chevereto\Http\Controllers\Api\Category\CategoryPatch;
use Chevereto\Http\Middlewares\RequireCondition;
use Chevereto\Http\Middlewares\RequireRole;
use function Chevere\Router\headless;
use function Chevere\Router\route;
use function Chevere\Router\routes;

final class Categories
{
    public static function routes(): RoutesInterface
    {
        $requireRoleAdmin = RequireRole::with(RoleName::Admin);
        $requireConditionExploreEnabled = RequireCondition::with(
            403,
            'Explore is disabled',
            explore_enabled: true,
        );

        return routes(
            route(
                '/api/categories',
                POST: headless(CategoriesPost::class, $requireRoleAdmin),
                GET: headless(CategoriesGet::class, $requireConditionExploreEnabled),
            ),
            route(
                '/api/categories/{id}',
                GET: headless(CategoryGet::class, $requireConditionExploreEnabled),
                PATCH: headless(CategoryPatch::class, $requireRoleAdmin),
                DELETE: headless(CategoryDelete::class, $requireRoleAdmin),
            )
        );
    }
}
