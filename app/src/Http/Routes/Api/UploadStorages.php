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
use Chevereto\Http\Controllers\Api\UploadStorage\UploadStorageDelete;
use Chevereto\Http\Controllers\Api\UploadStorage\UploadStorageGet;
use Chevereto\Http\Controllers\Api\UploadStorage\UploadStoragePatch;
use Chevereto\Http\Controllers\Api\UploadStorage\UploadStorageRecordsMigratePost;
use Chevereto\Http\Controllers\Api\UploadStorage\UploadStorageStatRebuildPost;
use Chevereto\Http\Controllers\Api\UploadStorage\UploadStoragesGet;
use Chevereto\Http\Controllers\Api\UploadStorage\UploadStoragesPost;
use Chevereto\Http\Middlewares\RequireRole;
use function Chevere\Router\route;
use function Chevere\Router\routes;

final class UploadStorages
{
    public static function routes(): RoutesInterface
    {
        return routes(
            route(
                '/api/upload-storages',
                POST: UploadStoragesPost::class,
                GET: UploadStoragesGet::class,
            ),
            route(
                '/api/upload-storages/{id}',
                GET: UploadStorageGet::class,
                PATCH: UploadStoragePatch::class,
                DELETE: UploadStorageDelete::class,
            ),
            route(
                '/api/upload-storages/{id}/stats/rebuild',
                POST: UploadStorageStatRebuildPost::class,
            ),
            route(
                '/api/upload-storages/{id}/records/migrate',
                POST: UploadStorageRecordsMigratePost::class,
            ),
        )->withPrependMiddleware(
            RequireRole::with(RoleName::Admin)
        );
    }
}
