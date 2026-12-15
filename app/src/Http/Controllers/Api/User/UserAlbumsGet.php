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
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;

#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('List the albums of a user.')]
class UserAlbumsGet extends UserContentListAbstract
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
                    cover_id_encoded: unionNull(string()),
                    cta_buttons: iterable(
                        arrayp(
                            emoji: string(),
                            href: string(),
                            icon: string(),
                            icon_class: string(),
                            label: string(),
                        )
                    ),
                    cta_enable: bool(),
                    date: datetime(),
                    date_gmt: datetime(),
                    description: unionNull(string()),
                    id_encoded: string(),
                    image_count: int(),
                    images_slice: iterable(
                        arrayp(
                            // TODO: MAtch FIlesGet
                            checksum: string(),
                            display: arrayp(
                                height: int(),
                                title: string(),
                                url: string(),
                                width: int(),
                            ),
                            duration: int(),
                            duration_time: string(),
                            file: $fileInfo,
                            filename: string(),
                            frame: unionNull($fileInfo),
                            height: int(),
                            id_encoded: string(),
                            is_360: bool(),
                            is_animated: bool(),
                            is_approved: bool(),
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
                        )
                    ),
                    likes: int(),
                    name: string(),
                    privacy: string(),
                    url: string(),
                    url_short: string(),
                    views: int(),
                ),
            ),
            url_next: unionNull(string()),
            url_prev: unionNull(string()),
        );
    }

    protected function type(): string
    {
        return 'albums';
    }

    protected function where(): string
    {
        return <<<SQL
        WHERE album_user_id=:user_id
        SQL;
    }
}
