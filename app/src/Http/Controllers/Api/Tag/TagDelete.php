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
use Chevereto\Legacy\Classes\TagService;

#[Response(
    new Status(204, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Delete a tag.')]
class TagDelete extends Controller
{
    public function __invoke(int $id): void
    {
        if (TagService::getById($id) === []) {
            throw new ControllerException(code: 404);
        }
        $delete = TagService::delete($id);
        if ($delete === false) {
            throw new ControllerException(code: 500);
        }
    }
}
