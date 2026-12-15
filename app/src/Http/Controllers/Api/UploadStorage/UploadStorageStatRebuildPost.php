<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\UploadStorage;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Legacy\Classes\StorageService;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\int;
use function Chevere\Parameter\string;
use function Chevereto\Legacy\G\format_bytes;

#[Response(
    new Status(200),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Recalculate the space used by an upload storage.')]
class UploadStorageStatRebuildPost extends Controller
{
    public function __invoke(int $id): array
    {
        $spaceUsed = StorageService::statsRebuild($id);

        return [
            'bytes' => $spaceUsed,
            'formatted' => format_bytes($spaceUsed),
        ];
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return arrayp(
            bytes: int(),
            formatted: string()
        );
    }
}
