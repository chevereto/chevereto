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
use Chevereto\Legacy\Classes\CategoryService;

#[Response(
    new Status(204, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Delete a category.')]
class CategoryDelete extends Controller
{
    public function __invoke(int $id): void
    {
        CategoryService::delete($id);
    }
}
