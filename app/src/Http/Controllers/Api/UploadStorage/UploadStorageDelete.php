<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\UploadStorage;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevereto\Http\ErrorSurface;
use Chevereto\Legacy\Classes\StorageService;
use Throwable;

#[Response(
    new Status(204, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Delete an upload storage and every file stored on it.')]
class UploadStorageDelete extends Controller
{
    public function __invoke(int $id): void
    {
        try {
            $deleted = StorageService::delete($id);
            if ($deleted === 0) {
                throw new ControllerException(code: 404);
            }
        } catch (Throwable $e) {
            throw new ControllerException(...new ErrorSurface($e));
        }
    }
}
