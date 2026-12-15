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
use Chevere\Authorization\Interfaces\PermissionsInterface;
use Chevereto\Exceptions\NotFoundException;
use Chevereto\Exceptions\PermissionException;
use Chevereto\Http\Requester;
use Chevereto\Permissions\AdminPermission;
use Chevereto\Permissions\ManagerPermission;

final class GetUserByIdEditable extends Action
{
    public readonly PermissionsInterface $permissions;

    public function __construct(
        private Requester $requester,
        private GetUserById $getUserById,
    ) {
    }

    /**
     * @throws NotFoundException
     * @throws PermissionException
     */
    public function __invoke(string $id): array
    {
        $user = $this->getUserById->__invoke($id);
        if ($user['is_manager']
            && ! $this->requester->hasPermission(ManagerPermission::Edit)
        ) {
            throw new PermissionException();
        }
        if ($user['is_admin']
            && ! $this->requester->hasPermission(AdminPermission::Edit)
        ) {
            throw new PermissionException();
        }

        return $user;
    }
}
