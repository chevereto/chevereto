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
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Legacy\Classes\CategoryService;
use Chevereto\PCRE;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\int;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;

#[Response(
    new Status(201, 409, 422),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Create a category.')]
class CategoriesPost extends Controller
{
    public function __invoke(): array
    {
        return CategoryService::insert(...$this->body()->array());
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return arrayp(
            id: int(),
            name: string(),
            url_key: string(),
            description: unionNull(string()),
        );
    }

    public static function acceptBody(): ArrayParameterInterface
    {
        return arrayp(
            name: string(PCRE::NonEmptyMax->tr(max: 32)),
            url_key: string(PCRE::NonEmptyMax->tr(max: 32)),
            description: unionNull(string(PCRE::NonEmpty))
        );
    }
}
