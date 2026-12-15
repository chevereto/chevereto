<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\Tag;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Legacy\Classes\TagService;
use Chevereto\PCRE;
use Chevereto\User\User;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\int;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;

#[Response(
    new Status(201, 409),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Create a tag.')]
class TagsPost extends Controller
{
    public function __construct(
        private User $user
    ) {
    }

    public function __invoke(): array
    {
        $id = TagService::create(
            $this->user->id,
            ...$this->body()->array()
        );

        return TagService::getById($id);
    }

    public static function acceptBody(): ArrayParameterInterface
    {
        return arrayp(
            name: string(PCRE::NonEmptyMax->tr(max: TagService::MAX_LENGTH)),
        )->withOptional(
            description: unionNull(string()),
        );
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return arrayp(
            id: int(),
            name: string(),
            description: unionNull(string()),
            user_id: int(),
            date_gmt: string(),
            files: int(),
            views: int(),
            url_key: string(),
            url: string(),
            url_public: string(),
        );
    }
}
