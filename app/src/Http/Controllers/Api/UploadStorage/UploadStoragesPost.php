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
    new Status(201, 422),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Create an upload storage.')]
class UploadStoragesPost extends Controller
{
    public function __invoke(): array
    {
        // TODO: Optional values due per-api requirements...
        $required_by_api = [
            's3' => ['region', 'use_path_style_endpoint'],
            's3compatible' => ['region', 'server', 'use_path_style_endpoint'],
            'oss' => ['server'],
            'ftp' => ['server'],
            'sftp' => ['server'],
        ];

        try {
            $id = StorageService::insert($this->bodyParsed()->toArray());
        } catch (Throwable $e) {
            $message = StorageService::getThrowableMessage($e);

            throw new ControllerException($message, 500);
        }

        return StorageService::getSingle($id);
    }

    public static function acceptBody(): ArrayParameterInterface
    {
        return arrayp(
            api_id: int(), // TODO: Should be "API_TYPE" and use label-key not id?
            bucket: unionNull(string()),
            name: string(),
            url: string(),
        )->withOptional(
            secret: string(),
            key: string(),
            account_id: unionNull(string()),
            account_name: unionNull(string()),
            capacity_formatted: unionNull(string(PCRE::HumanReadableSize)),
            is_active: bool(),
            region: unionNull(string()),
            server: unionNull(string()),
            service: unionNull(string()),
            is_image: bool(),
            is_video: bool(),
            use_path_style_endpoint: bool(),
        );
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return arrayp(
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
        );
    }
}
