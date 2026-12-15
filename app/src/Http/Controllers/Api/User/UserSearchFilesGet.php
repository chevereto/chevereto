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
#[Description('Search the files of a user.')]
class UserSearchFilesGet extends UserContentSearchAbstract
{
    protected function type(): string
    {
        return 'images';
    }

    protected function where(): string
    {
        return <<<SQL
        WHERE image_user_id=:user_id AND MATCH(image_name, image_title, image_description, image_original_filename) AGAINST (:q)
        SQL;
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return UserFilesGet::acceptReturn();
    }
}
