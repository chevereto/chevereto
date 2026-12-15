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
use Chevere\Parameter\Interfaces\IterableParameterInterface;
use Chevereto\Legacy\Classes\StorageService;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\bool;
use function Chevere\Parameter\int;
use function Chevere\Parameter\iterable;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;

#[Response(
    new Status(200),
    new Header('Content-Type', 'application/json'),
)]
#[Description('List all upload storages.')]
class UploadStoragesGet extends Controller
{
    public function __invoke(): iterable
    {
        return StorageService::get();
    }

    public static function acceptReturn(): IterableParameterInterface
    {
        return iterable(
            arrayp(
                id: int(),
                api_id: int(),
                name: string(),
                service: unionNull(string()),
                url: string(),
                bucket: unionNull(string()),
                region: unionNull(string()),
                server: unionNull(string()),
                account_id: unionNull(string()),
                account_name: unionNull(string()),
                key: unionNull(string()),
                secret: unionNull(string()),
                is_https: bool(),
                is_active: bool(),
                capacity: unionNull(int()),
                capacity_formatted: string(),
                space_used: int(),
                space_used_readable: string(),
                is_image: bool(),
                is_video: bool(),
                use_path_style_endpoint: bool(),
                deleted_at: unionNull(string()),
                api_name: string(),
                api_type: string(),
                usage_label: string(),
            )
        );
    }
}
