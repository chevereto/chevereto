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
use Chevere\Parameter\Interfaces\StringParameterInterface;
use Chevereto\Exceptions\NotFoundException;
use Chevereto\Exceptions\PermissionException;
use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\Classes\Settings;
use Chevereto\User\GetUserByIdEditable;
use function Chevere\Parameter\string;

#[Request(
    new Header('Content-Type', 'application/json'),
)]
#[Response(
    new Status(204, 400, 403, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description("Set or update a user's password")]
class UserPasswordPut extends Controller
{
    public function __construct(
        private GetUserByIdEditable $getUserByIdEditable
    ) {
    }

    public function __invoke(string $id): void
    {
        try {
            $user = $this->getUserByIdEditable->__invoke($id);
        } catch (NotFoundException|PermissionException $e) {
            throw new ControllerException(code: $e->getCode());
        }
        if (Login::hasPassword($user['id'])) {
            Login::changePassword($user['id'], $this->body()->string());
        } else {
            Login::addPassword($user['id'], $this->body()->string());
        }
    }

    public static function acceptBody(): StringParameterInterface
    {
        return string('/' . Settings::USER_PASSWORD_PATTERN . '/');
    }
}
