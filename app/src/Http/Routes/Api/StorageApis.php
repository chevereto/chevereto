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
use Chevereto\Http\Controllers\Api\StorageApi\StorageApisGet;
use Chevereto\Http\Middlewares\RequireRole;
use function Chevere\Router\route;
use function Chevere\Router\routes;

final class StorageApis
{
    public static function routes(): RoutesInterface
    {
        return routes(
            route(
                '/api/storage-apis',
                GET: StorageApisGet::class,
            ),
        )->withPrependMiddleware(
            RequireRole::with(RoleName::Admin)
        );
    }
}
