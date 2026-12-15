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
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Legacy\Classes\StorageService;
use Chevereto\PCRE;
use Throwable;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\bool;
use function Chevere\Parameter\int;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;

#[Response(
    new Status(200),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Update an upload storage.')]
class UploadStoragePatch extends Controller
{
    public function __invoke(int $id): array
    {
        try {
            StorageService::update($id, $this->bodyParsed()->toArray());
        } catch (Throwable $e) {
            $message = StorageService::getThrowableMessage($e);

            throw new ControllerException($message, 500);
        }

        return StorageService::getSingle($id);
    }

    public static function acceptBody(): ArrayParameterInterface
    {
        return arrayp()
            ->withOptional(
                account_id: unionNull(string()),
                account_name: unionNull(string()),
                api_id: int(), // TODO: Should be "API_TYPE" and use label-key not id?
                bucket: unionNull(string()),
                capacity_formatted: unionNull(string(PCRE::HumanReadableSize)),
                is_active: bool(),
                key: string(),
                name: string(),
                region: unionNull(string()),
                secret: string(),
                server: unionNull(string()),
                service: unionNull(string()),
                is_image: bool(),
                is_video: bool(),
                url: string(),
                use_path_style_endpoint: bool(),
            )
            ->withOptionalMinimum(1);
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return arrayp(
            account_id: unionNull(string()),
            account_name: unionNull(string()),
            api_id: int(),
            api_name: string(),
            api_type: string(),
            bucket: unionNull(string()),
            capacity: unionNull(int()),
            capacity_formatted: string(),
            space_used: int(),
            space_used_readable: string(),
            deleted_at: unionNull(string()),
            id: int(),
            is_active: bool(),
            is_https: bool(),
            key: unionNull(string()),
            secret: unionNull(string()),
            name: string(),
            region: unionNull(string()),
            server: unionNull(string()),
            service: unionNull(string()),
            is_image: bool(),
            is_video: bool(),
            url: string(),
            usage_label: string(),
            use_path_style_endpoint: bool(),
        );
    }
}
