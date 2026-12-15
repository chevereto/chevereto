<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\User;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Request;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevereto\Exceptions\NotFoundException;
use Chevereto\Exceptions\PermissionException;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\ApiKey;
use Chevereto\User\GetUserByIdEditable;
use function Chevereto\Legacy\decodeID;

#[Request(
    new Header('Content-Type', 'application/json'),
)]
#[Response(
    new Status(204, 400, 403, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Delete an API key of a user.')]
class UserApiKeyDelete extends Controller
{
    public function __construct(
        private GetUserByIdEditable $getUserByIdEditable,
        private Requester $requester
    ) {
    }

    public function __invoke(string $id, string $apiId): void
    {
        try {
            $user = $this->getUserByIdEditable->__invoke($id);
        } catch (NotFoundException|PermissionException $e) {
            throw new ControllerException(code: $e->getCode());
        }
        $decodeApiId = decodeID($apiId);
        $apiKey = ApiKey::get($decodeApiId);
        if ($apiKey === [] || $apiKey['user_id'] !== $user['id']) {
            throw new ControllerException(code: 404);
        }

        ApiKey::delete($decodeApiId, $user['id'], $this->requester);
    }
}
