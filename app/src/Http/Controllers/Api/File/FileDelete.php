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
use Chevere\Http\Controller;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevereto\Http\Controllers\Traits\RequesterTrait;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\ImageService;
use function Chevereto\Legacy\decodeID;
use function Chevereto\Legacy\getSetting;

#[Response(
    new Status(204, 403, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Delete a file.')]
class FileDelete extends Controller
{
    use RequesterTrait;

    public function __construct(
        protected Requester $requester,
    ) {
    }

    public function __invoke(string $id): void
    {
        $id = decodeID($id);
        $file = ImageService::getById(id: $id, pretty: true);
        if ($file === []) {
            throw new ControllerException(code: 404);
        }
        $isContentManager = $this->isContentManager();
        $denial = ImageService::getViewDenial(
            $file,
            $this->requester->id,
            $isContentManager,
        );
        if ($denial !== null) {
            throw new ControllerException(code: 404);
        }
        if (! $isContentManager) {
            $ownerId = (int) ($file['user']['id'] ?? 0);
            if ($ownerId === 0 || $ownerId !== $this->requester->id) {
                throw new ControllerException(code: 403);
            }
            if (! getSetting('enable_user_content_delete')) {
                throw new ControllerException(
                    code: 403,
                    message: 'Content deletion is currently disabled',
                );
            }
        }
        if (ImageService::delete($id) === 0) {
            throw new ControllerException(code: 500);
        }
    }
}
