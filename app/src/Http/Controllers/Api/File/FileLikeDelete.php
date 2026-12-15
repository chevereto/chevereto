<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\File;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevereto\Http\Controllers\Api\File\Abstracts\FileLikeActionAbstract;
use Chevereto\Legacy\Classes\LikeService;

#[Response(
    new Status(200, 403, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Unlike a file.')]
class FileLikeDelete extends FileLikeActionAbstract
{
    protected function main(int $id, int $likes): array
    {
        $like = LikeService::delete($id, 'image', $this->requester);

        return [
            'liked' => false,
            'count' => $like === false
                ? $likes
                : (int) $like['likes'],
        ];
    }
}
