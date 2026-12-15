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
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevere\Parameter\Interfaces\UnionParameterInterface;
use Chevereto\Exceptions\NotFoundException;
use Chevereto\Exceptions\PermissionException;
use Chevereto\Legacy\Classes\ApiKey;
use Chevereto\User\GetUserByIdEditable;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;

#[Request(
    new Header('Content-Type', 'application/json'),
)]
#[Response(
    new Status(200, 400, 403, 404, 409),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Create an API key for a user.')]
class UserApiKeyPost extends Controller
{
    public function __construct(
        private GetUserByIdEditable $getUserByIdEditable
    ) {
    }

    public function __invoke(string $id): array
    {
        try {
            $user = $this->getUserByIdEditable->__invoke($id);
        } catch (NotFoundException|PermissionException $e) {
            throw new ControllerException(code: $e->getCode());
        }
        if (ApiKey::has($user['id'])) {
            throw new ControllerException(code: 409);
        }

        return ApiKey::insert($user['id'], $this->body()->nullString());
    }

    public static function acceptBody(): UnionParameterInterface
    {
        return unionNull(string(description: 'Name or label'));
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return arrayp(
            id: string(),
            key: string(),
        );
    }
}
