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

namespace Chevereto\Http\Routes;

use Chevere\Router\Interfaces\RoutesInterface;
use Chevereto\Http\Middlewares\RequireCondition;
use Chevereto\Http\Routes\Api\Admin;
use Chevereto\Http\Routes\Api\Categories;
use Chevereto\Http\Routes\Api\Files;
use Chevereto\Http\Routes\Api\StorageApis;
use Chevereto\Http\Routes\Api\Tags;
use Chevereto\Http\Routes\Api\Translations;
use Chevereto\Http\Routes\Api\UploadStorages;
use Chevereto\Http\Routes\Api\Users;
use function Chevere\Router\routes;

final class Api
{
    public static function routes(): RoutesInterface
    {
        $gated = routes(
            Admin::routes(),
            Categories::routes(),
            Files::routes(),
            StorageApis::routes(),
            UploadStorages::routes(),
            Tags::routes(),
            Users::routes(),
        )->withPrependMiddleware(
            RequireCondition::with(
                401,
                'Login required',
                private_gate: false,
            )
        );
        // Routes reachable by guests on private websites
        $open = Translations::routes();

        return routes($gated, $open);
    }
}
