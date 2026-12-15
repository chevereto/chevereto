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
use Chevereto\Http\Controllers\Api\File\FileDelete;
use Chevereto\Http\Controllers\Api\File\FileGet;
use Chevereto\Http\Controllers\Api\File\FileLikeDelete;
use Chevereto\Http\Controllers\Api\File\FileLikePut;
use Chevereto\Http\Controllers\Api\File\FilePatch;
use Chevereto\Http\Controllers\Api\File\FilePost;
use Chevereto\Http\Middlewares\RequireAuthenticated;
use Chevereto\Http\Middlewares\RequireSetting;
use Chevereto\Http\Middlewares\RequireUserAttribute;
use function Chevere\Http\middlewares;
use function Chevere\Router\route;
use function Chevere\Router\routes;

final class Files
{
    public static function routes(): RoutesInterface
    {
        return routes(
            route(
                '/api/files',
                POST: FilePost::class,
            ),
            route(
                '/api/files/{id}',
                GET: FileGet::class,
                PATCH: FilePatch::class,
                DELETE: FileDelete::class,
            ),
            route(
                '/api/files/{id}/like',
                middleware: middlewares(
                    RequireAuthenticated::class,
                    RequireSetting::with(
                        403,
                        'Likes are currently disabled',
                        enable_likes: true
                    ),
                    RequireUserAttribute::with(
                        403,
                        "Private users can't like content",
                        is_private: false,
                    ),
                ),
                PUT: FileLikePut::class,
                DELETE: FileLikeDelete::class,
            )
        );
    }
}
