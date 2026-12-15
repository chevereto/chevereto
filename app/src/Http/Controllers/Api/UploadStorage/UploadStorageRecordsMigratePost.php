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
use Chevere\Parameter\Interfaces\IntParameterInterface;
use Chevereto\Legacy\Classes\StorageService;
use function Chevere\Parameter\int;

#[Response(
    new Status(200),
    new Header('Content-Type', 'application/json'),
)]
#[Description("Reassign the file records of an upload storage to another upload storage. Files aren't moved.")]
class UploadStorageRecordsMigratePost extends Controller
{
    public function __invoke(int $id): void
    {
        StorageService::migrateStorage($id, $this->body()->int());
    }

    public static function acceptBody(): IntParameterInterface
    {
        return int();
    }
}
