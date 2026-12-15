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
use Chevere\Http\Controller;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\User\GetUserById;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\datetime;
use function Chevere\Parameter\int;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;

#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Get a user.')]
class UserGet extends Controller
{
    public function __construct(
        private GetUserById $getUserById
    ) {
    }

    public function __invoke(string $id): array
    {
        return $this->getUserById->__invoke($id);
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return arrayp(
            name: string(),
            username: string(),
            date: datetime(),
            date_gmt: datetime(),
            website: unionNull(string()),
            bio: unionNull(string()),
            image_count: int(),
            album_count: int(),
            likes: int(),
            liked: int(),
            following: int(),
            followers: int(),
            content_views: int(),
            id_encoded: string(),
            url: string(),
            public_url: string(),
            // TODO: Provide API-aware URLS?
            url_images: string(),
            url_albums: string(),
            url_liked: string(),
            url_following: string(),
            url_followers: string(),
            firstname: string(),
            name_short: string(),
            avatar: unionNull(
                arrayp(
                    url: string(),
                    // filename
                    // width:
                    // height:
                )
            ),
            background: unionNull(
                arrayp(
                    url: string(),
                    // filename
                    // width:
                    // height:
                    medium: arrayp(
                        url: string(),
                        // filename
                        // width:
                        // height:
                    )
                )
            ),
        );
    }
}
