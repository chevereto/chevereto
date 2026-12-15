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
use Chevereto\Http\Controllers\Api\User\Abstracts\UserContentListAbstract;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\bool;
use function Chevere\Parameter\datetime;
use function Chevere\Parameter\enum;
use function Chevere\Parameter\float;
use function Chevere\Parameter\int;
use function Chevere\Parameter\iterable;
use function Chevere\Parameter\mixed;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;

#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('List the files of a user.')]
class UserFilesGet extends UserContentListAbstract
{
    public static function acceptReturn(): ArrayParameterInterface
    {
        $fileInfo = arrayp(
            filename: string(),
            name: string(),
            mime: string(),
            extension: string(),
            url: string(),
            size: int(),
        );

        return arrayp(
            page: int(),
            results: iterable(
                arrayp(
                    album: unionNull(
                        arrayp(
                            // date: datetime(),
                            // date_gmt: datetime(),
                            id_encoded: string(),
                            // image_count: mixed(),
                            name: string(),
                            privacy: string(),
                            url: string(),
                            url_short: string(),
                        )
                    ),
                    category: unionNull(
                        arrayp(
                            id: int(),
                            name: string(),
                            url_key: string(),
                        )
                    ),
                    checksum: string(),
                    date: datetime(),
                    date_gmt: datetime(),
                    description: unionNull(string()),
                    display: arrayp(
                        height: int(),
                        title: string(),
                        url: string(),
                        width: int(),
                    ),
                    duration: int(),
                    duration_time: string(),
                    expiration_date_gmt: unionNull(datetime()),
                    file: $fileInfo,
                    filename: string(),
                    frame: unionNull($fileInfo),
                    height: int(),
                    id_encoded: string(),
                    is_360: bool(),
                    is_animated: bool(),
                    is_approved: bool(),
                    likes: int(),
                    medium: unionNull($fileInfo),
                    mime: string(),
                    nsfw: bool(),
                    ratio: float(),
                    sizes: iterable(enum('file', 'thumb', 'medium', 'frame')),
                    thumb: $fileInfo,
                    title: unionNull(string()),
                    type: string(),
                    url: string(),
                    url_short: string(),
                    url_viewer: string(),
                    views: int(),
                    width: int(),
                ),
            ),
            url_next: unionNull(string()),
            url_prev: unionNull(string()),
        );
    }

    protected function type(): string
    {
        return 'images';
    }

    protected function where(): string
    {
        return <<<SQL
        WHERE image_user_id=:user_id
        SQL;
    }
}
