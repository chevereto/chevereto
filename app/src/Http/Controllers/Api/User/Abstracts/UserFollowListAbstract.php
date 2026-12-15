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
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevere\Parameter\Interfaces\ArrayStringParameterInterface;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\CacheType;
use Chevereto\Legacy\Classes\Listing;
use Chevereto\User\GetUserById;
use Chevereto\User\User;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\arrayString;
use function Chevere\Parameter\datetime;
use function Chevere\Parameter\int;
use function Chevere\Parameter\iterable;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;
use function Chevereto\Legacy\G\get_public_url;
use function Chevereto\Legacy\getSetting;

abstract class UserFollowListAbstract extends Controller
{
    public function __construct(
        private Requester $requester,
        private RolesMask $rolesMask,
        private GetUserById $getUserById,
        private User $user
    ) {
    }

    public function __invoke(string $id): array
    {
        $user = $this->getUserById->__invoke($id);
        $listing = new Listing(CacheType::USER, $user['id']);
        $listing->setParams($this->query()->toArray());
        if ($listing->params()['sort'][0] === 'likes' && ! getSetting('enable_likes')) {
            throw new ControllerException(code: 404);
        }
        $type = 'users';
        $listing->setType($type);
        $listing->setWhere($this->where());
        $listing->setOwner($user['id']);
        $listing->setRequester($this->user);
        $listing->bind(':user_id', $user['id']);
        $listing->setOutputAssoc(true);
        $listing->exec();
        $baseUrl = get_public_url($this->request()->getUri()->getPath());
        $pagination = $listing->getPagination($baseUrl);

        return [
            'results' => $listing->outputAssoc(),
            'page' => $pagination[0]['label'],
            'url_next' => $pagination['next']['url'] ?? null,
            'url_prev' => $pagination['prev']['url'] ?? null,
        ];
    }

    public static function acceptQuery(): ArrayStringParameterInterface
    {
        return arrayString()
            ->withOptional(
                page: string(),
                seek: string(),
                peek: string(),
                pagination: string(),
                offset: string(),
                sort: string(),
            );
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return arrayp(
            results: iterable(
                arrayp(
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
                    )
                )
            ),
            page: int(),
            url_next: unionNull(string()),
            url_prev: unionNull(string()),
        );
    }

    abstract protected function where(): string;
}
