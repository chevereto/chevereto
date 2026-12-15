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
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Legacy\Classes\TagService;
use Chevereto\PCRE;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\int;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;

#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Update a tag.')]
class TagPatch extends Controller
{
    public function __invoke(int $id): array
    {
        $tag = TagService::getById($id);
        $update = TagService::update($id, $this->bodyParsed()->toArray());
        if ($update === 0) {
            return $tag;
        }
        if ($update === false) {
            throw new ControllerException(code: 500);
        }

        return TagService::getById($id);
    }

    public static function acceptBody(): ArrayParameterInterface
    {
        return arrayp()
            ->withOptional(
                name: string(PCRE::NonEmptyMax->tr(max: TagService::MAX_LENGTH)),
                description: unionNull(string())
            )->withOptionalMinimum(1);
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
