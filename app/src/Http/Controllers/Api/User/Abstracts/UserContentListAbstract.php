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
use Chevere\Parameter\Interfaces\ArrayStringParameterInterface;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\CacheType;
use Chevereto\Legacy\Classes\Listing;
use Chevereto\User\GetUserById;
use Chevereto\User\User;
use function Chevere\Parameter\arrayString;
use function Chevere\Parameter\string;
use function Chevereto\Legacy\G\get_public_url;
use function Chevereto\Legacy\getSetting;

abstract class UserContentListAbstract extends Controller
{
    public function __construct(
        private Requester $requester,
        private RolesMask $rolesMask,
        private GetUserById $getUserById,
        private User $user
    ) {
    }

    public function __invoke(string $id): ?array
    {
        $user = $this->getUserById->__invoke($id);
        $listing = new Listing(CacheType::USER, $user['id']);
        $listing->setParams($this->query()->toArray());
        if ($listing->params()['sort'][0] === 'likes' && ! getSetting('enable_likes')) {
            throw new ControllerException(code: 404);
        }
        $where = $this->where();
        $tags_active = [];
        if ($this->type() === 'albums' && $tags_active === []) {
            $where .= <<<SQL
             AND album_parent_id IS NULL
            SQL;
        }
        $listing->setType($this->type());
        $listing->setWhere($where);
        $listing->setOwner($user['id']);
        // $listing->setTagsIds(...$tags_id);
        // $listing->setTagsString($tag_string_no_spaces);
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

    abstract protected function type(): string;

    abstract protected function where(): string;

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
}
