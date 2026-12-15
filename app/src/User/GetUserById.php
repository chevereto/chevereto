<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\User;

use Chevere\Action\Action;
use Chevereto\Exceptions\NotFoundException;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\UserService;
use Chevereto\Permissions\UserPermission;
use function Chevereto\Legacy\decodeID;

final class GetUserById extends Action
{
    public function __construct(
        private Requester $requester
    ) {
    }

    public function __invoke(int|string $id): array
    {
        $id = match (true) {
            is_string($id) => decodeID($id),
            default => $id,
        };
        if (! $id) {
            throw new NotFoundException();
        }
        $user = UserService::getSingle($id);
        if (! $user
            || ($user['is_private'] && ! $this->requester->hasPermission(UserPermission::ViewPrivate))
            || ($user['status'] !== 'valid' && ! $this->requester->hasPermission(UserPermission::Edit))
        ) {
            throw new NotFoundException();
        }

        return $user;
    }
}
