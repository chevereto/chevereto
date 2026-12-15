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

namespace Chevereto\Http\Routes\TenantsApi;

use Chevere\Router\Interfaces\RoutesInterface;
use Chevereto\Http\Controllers\TenantsApi\TenantsConfigTraefikGet;
use Chevereto\Http\Middlewares\RestrictIpAccess;
use Chevereto\Http\Middlewares\TenantsApiKeyAuthorization;
use function Chevere\Router\route;
use function Chevere\Router\routes;
use function Chevereto\Legacy\privateTrustedProxies;

final class Config
{
    public static function routes(): RoutesInterface
    {
        return routes(
            route(
                '/_/api/config/traefik',
                GET: TenantsConfigTraefikGet::class,
            ),
        )
            ->withAppendMiddleware(
                RestrictIpAccess::with(
                    ...privateTrustedProxies()
                ),
                TenantsApiKeyAuthorization::class,
            );
    }
}
