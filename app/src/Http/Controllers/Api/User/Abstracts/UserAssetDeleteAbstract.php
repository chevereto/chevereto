<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\User\Abstracts;

use Chevere\Http\Controller;
use Chevere\Http\Exceptions\ControllerException;
use Chevereto\Exceptions\NotFoundException;
use Chevereto\Exceptions\PermissionException;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\UserService;
use Chevereto\User\GetUserByIdEditable;

abstract class UserAssetDeleteAbstract extends Controller
{
    public function __construct(
        private GetUserByIdEditable $getUserByIdEditable,
        private Requester $requester
    ) {
    }

    public function __invoke(string $id): void
    {
        try {
            $user = $this->getUserByIdEditable->__invoke($id);
        } catch (NotFoundException|PermissionException $e) {
            throw new ControllerException(code: $e->getCode());
        }
        if (! $user[$this->assetName()]) {
            throw new ControllerException(code: 404);
        }
        UserService::deletePicture($user, $this->assetName(), $this->requester);
    }

    abstract protected function assetName(): string;
}
