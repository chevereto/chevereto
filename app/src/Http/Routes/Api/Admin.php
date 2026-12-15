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
use Chevereto\Http\Controllers\Api\Tool\EmailTestPost;
use Chevereto\Http\Controllers\Api\Tool\IdDecodeGet;
use Chevereto\Http\Controllers\Api\Tool\IdEncodeGet;
use Chevereto\Http\Controllers\Api\Tool\StatsTotalsRebuildPost;
use Chevereto\Http\Controllers\Api\Tool\UpdateCheckPost;
use Chevereto\Http\Controllers\Api\Tool\UserExportGet;
use Chevereto\Http\Middlewares\RequireEnvNot;
use Chevereto\Http\Middlewares\RequireRole;
use function Chevere\Router\route;
use function Chevere\Router\routes;

final class Admin
{
    public static function routes(): RoutesInterface
    {
        return routes(
            // route(
            //     '/api/ip-address/bans',
            //     // POST: ,
            //     // GET: ,
            // ),
            // route(
            //     '/api/ip-address/bans/{ip}',
            //     // GET: ,
            //     // PATCH: ,
            //     // DELETE: ,
            // ),
            // /api/stats GET
            route(
                '/api/tools/stats-totals-rebuild',
                POST: StatsTotalsRebuildPost::class,
            ),
            route(
                '/api/tools/email-test',
                POST: EmailTestPost::class,
            ),
            route(
                '/api/tools/update-check',
                middleware: RequireEnvNot::with(
                    404,
                    'Not found',
                    CHEVERETO_CONTEXT: 'saas',
                ),
                POST: UpdateCheckPost::class,
            ),
            route(
                '/api/tools/id-encode/{id}',
                GET: IdEncodeGet::class,
            ),
            route(
                '/api/tools/id-decode/{id}',
                GET: IdDecodeGet::class,
            ),
            route(
                '/api/tools/user/{username}/export',
                GET: UserExportGet::class,
            ),
            // route(
            //     '/api/tools/cache',
            //     // GET:
            //     // DELETE:
            // ),
        )->withPrependMiddleware(
            RequireRole::with(RoleName::Admin)
        );
    }
}
