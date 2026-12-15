<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\StorageApi;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\IterableParameterInterface;
use Chevereto\Legacy\Classes\StorageApis;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\int;
use function Chevere\Parameter\iterable;
use function Chevere\Parameter\string;

#[Response(
    new Status(200),
    new Header('Content-Type', 'application/json'),
)]
#[Description('List the enabled storage APIs.')]
class StorageApisGet extends Controller
{
    public function __invoke(): iterable
    {
        $return = StorageApis::getEnabled();
        ksort($return);

        return $return;
    }

    public static function acceptReturn(): IterableParameterInterface
    {
        return iterable(
            arrayp(
                id: int(),
                name: string(),
                type: string(),
            )
        );
    }
}
