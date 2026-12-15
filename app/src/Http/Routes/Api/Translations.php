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
use Chevereto\Http\Controllers\Api\Translations\TranslationGet;
use function Chevere\Router\route;
use function Chevere\Router\routes;

final class Translations
{
    public static function routes(): RoutesInterface
    {
        return routes(
            route(
                '/api/translations/{locale}',
                GET: TranslationGet::class,
            ),
        );
    }
}
