<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\File;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\ImageService;
use Chevereto\User\User;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\bool;
use function Chevere\Parameter\int;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;
use function Chevereto\Legacy\decodeID;

#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Update a file.')]
class FilePatch extends FileGet
{
    public function __construct(
        protected User $user,
        protected Requester $requester,
    ) {
    }

    public function __invoke(string $id): array
    {
        $id = decodeID($id);
        $file = ImageService::getById(
            id: $id,
            pretty: true,
            requester: $this->user,
            includeAlbumSlice: true,
        );
        if ($file === []) {
            throw new ControllerException(code: 404);
        }
        $update = ImageService::update(
            $id,
            $this->bodyParsed()->toArray(),
            $this->requester
        );
        if ($update === 0) {
            return $file;
        }

        return ImageService::getById(
            $id,
            pretty: true,
            requester: $this->user,
            includeAlbumSlice: true,
        );
    }

    public static function acceptBody(): ArrayParameterInterface
    {
        return arrayp()
            ->withOptional(
                category_id: unionNull(int()),
                title: unionNull(string()),
                tags: unionNull(string()),
                description: unionNull(string()),
                album_id: unionNull(string()),
                nsfw: bool(), // image_lock_nsfw_editing
            )
            ->withOptionalMinimum(1);
    }
}
