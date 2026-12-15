<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\Category;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\IterableParameterInterface;
use Chevereto\Legacy\Classes\CategoryService;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\int;
use function Chevere\Parameter\iterable;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;

#[Response(
    new Status(200, 400),
    new Header('Content-Type', 'application/json'),
)]
#[Description('List all categories.')]
class CategoriesGet extends Controller
{
    public function __invoke(): iterable
    {
        return array_values(CategoryService::getAll());
    }

    public static function acceptReturn(): IterableParameterInterface
    {
        return iterable(
            arrayp(
                id: int(),
                name: string(),
                url_key: string(),
                description: unionNull(string()),
                url: string(),
                public_url: string(),
            ),
        );
    }
}
