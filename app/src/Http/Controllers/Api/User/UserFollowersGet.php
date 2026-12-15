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
use Chevereto\Http\Controllers\Api\User\Abstracts\UserFollowListAbstract;

#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('List the users who follow a user.')]
class UserFollowersGet extends UserFollowListAbstract
{
    protected function where(): string
    {
        return <<<SQL
        WHERE follow_followed_user_id=:user_id
        SQL;
    }
}
