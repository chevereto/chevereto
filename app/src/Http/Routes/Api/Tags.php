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
use Chevereto\Http\Controllers\Api\Tag\TagDelete;
use Chevereto\Http\Controllers\Api\Tag\TagGet;
use Chevereto\Http\Controllers\Api\Tag\TagPatch;
use Chevereto\Http\Controllers\Api\Tag\TagsPost;
use Chevereto\Http\Middlewares\RequireAnyRole;
use function Chevere\Router\headless;
use function Chevere\Router\route;
use function Chevere\Router\routes;

final class Tags
{
    public static function routes(): RoutesInterface
    {
        $requireRoleAdminOrManager = RequireAnyRole::with(RoleName::Admin, RoleName::Manager);

        return routes(
            route(
                '/api/tags',
                // GET: TagsGet::class, // TODO: Requires pagination thing
                POST: headless(TagsPost::class, $requireRoleAdminOrManager),
            ),
            route(
                '/api/tags/{id}',
                middleware: $requireRoleAdminOrManager,
                DELETE: TagDelete::class,
                GET: TagGet::class,
                PATCH: TagPatch::class,
            ),
        );
    }
}
