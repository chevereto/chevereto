<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\File\Abstracts;

use Chevere\Http\Controller;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Http\Controllers\Traits\RequesterTrait;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\ImageService;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\bool;
use function Chevere\Parameter\int;
use function Chevereto\Legacy\decodeID;

abstract class FileLikeActionAbstract extends Controller
{
    use RequesterTrait;

    public function __construct(
        protected Requester $requester,
    ) {
    }

    public function __invoke(string $id): array
    {
        $id = decodeID($id);
        $file = ImageService::getById(id: $id, pretty: true);
        if ($file === []) {
            throw new ControllerException(code: 404);
        }
        $denial = ImageService::getViewDenial(
            $file,
            $this->requester->id,
            $this->isContentManager(),
        );
        if ($denial !== null) {
            throw new ControllerException(code: 404);
        }

        return $this->main($id, (int) ($file['likes'] ?? 0));
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return arrayp(
            liked: bool(),
            count: int(),
        );
    }

    /**
     * @param int $likes Likes count before the action
     */
    abstract protected function main(int $id, int $likes): array;
}
