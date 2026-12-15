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

use Chevere\Authorization\RolesMask;
use Chevere\Http\Controller;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Http\Requester;
use Chevereto\User\GetUserById;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\int;
use function Chevere\Parameter\string;

abstract class UserFollowActionAbstract extends Controller
{
    public function __construct(
        private Requester $requester,
        private RolesMask $rolesMask,
        private GetUserById $getUserById,
    ) {
    }

    public function __invoke(string $id): array
    {
        $user = $this->getUserById->__invoke($id);

        return $this->main($this->requester->id, $user['id']);
    }

    abstract public function main(int $userId, int $followUserId): array;

    public static function acceptReturn(): ArrayParameterInterface
    {
        return arrayp(
            id_encoded: string(),
            following: int(),
            followers: int(),
        );
    }
}
