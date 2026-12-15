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
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Http\Controllers\Api\User\Abstracts\UserContentSearchAbstract;

#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Search the albums of a user.')]
class UserSearchAlbumsGet extends UserContentSearchAbstract
{
    public static function acceptReturn(): ArrayParameterInterface
    {
        return UserAlbumsGet::acceptReturn();
    }

    protected function type(): string
    {
        return 'albums';
    }

    protected function where(): string
    {
        return <<<SQL
        WHERE album_user_id=:user_id AND MATCH(album_name, album_description) AGAINST (:q)
        SQL;
    }
}
