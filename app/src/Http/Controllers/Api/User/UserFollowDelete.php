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
use Chevere\Http\Attributes\Response;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevereto\Http\Controllers\Api\User\Abstracts\UserFollowActionAbstract;
use Chevereto\Legacy\Classes\FollowService;
use Exception;

#[Response(
    new Status(200, 403, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Unfollow a user.')]
class UserFollowDelete extends UserFollowActionAbstract
{
    public function main(int $userId, int $followUserId): array
    {
        try {
            return FollowService::delete($userId, $followUserId);
        } catch (Exception $e) {
            if ($e->getCode() !== 404) {
                throw $e;
            }

            return FollowService::getFollowersCount($followUserId);
        }
    }
}
