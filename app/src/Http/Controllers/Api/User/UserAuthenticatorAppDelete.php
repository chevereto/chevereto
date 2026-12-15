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
use Chevereto\Http\ErrorSurface;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\Classes\TwoFactor;
use Chevereto\User\GetUserByIdEditable;
use Throwable;

#[Request(
    new Header('Content-Type', 'application/json'),
)]
#[Response(
    new Status(204, 400, 403, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Turn off two-factor authentication for a user.')]
class UserAuthenticatorAppDelete extends Controller
{
    public function __construct(
        private GetUserByIdEditable $getUserByIdEditable,
        private Requester $requester,
    ) {
    }

    public function __invoke(string $id): void
    {
        try {
            $user = $this->getUserByIdEditable->__invoke($id);
        } catch (NotFoundException|PermissionException $e) {
            throw new ControllerException(code: $e->getCode());
        }
        if (! TwoFactor::hasFor($user['id'])) {
            throw new ControllerException(code: 404);
        }

        // try {
        TwoFactor::delete($user['id'], $this->requester);
        // Login::deleteCookies('cookie', [
        //     'user_id' => $user['id'],
        // ]);
        // } catch (Throwable $e) {
        //     throw new ControllerException(...new ErrorSurface($e));
        // }
    }
}
