<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\File;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Request;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Http\Controllers\Traits\RequesterTrait;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\Akismet;
use Chevereto\Legacy\Classes\ImageService;
use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\Classes\UserService;
use Chevereto\Upload\AssertUploadAllowed;
use Chevereto\User\User;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\boolString;
use function Chevere\Parameter\file;
use function Chevere\Parameter\intString;
use function Chevere\Parameter\string;
use function Chevereto\Legacy\decodeID;
use function Chevereto\Legacy\getSetting;

#[Request(
    new Header('Content-Type', 'multipart/form-data'),
)]
#[Response(
    new Status(201, 400, 403, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Upload a file.')]
class FilePost extends Controller
{
    use RequesterTrait;

    public function __construct(
        protected User $user,
        protected Requester $requester,
        private AssertUploadAllowed $assertUploadAllowed,
    ) {
    }

    public function __invoke(): array
    {
        $user = $this->requester->id === 0
            ? []
            : UserService::getSingle($this->requester->id);

        $this->assertUploadAllowed->__invoke($user);
        if ($user === [] && getSetting('upload_max_filesize_mb_guest')) {
            Settings::setValue(
                'upload_max_filesize_mb',
                getSetting('upload_max_filesize_mb_guest')
            );
        }
        $file = $this->files()->optional('file')?->array();
        $url = $this->bodyParsed()->optional('url')?->string();
        if (($file === null) === ($url === null)) {
            throw new ControllerException(
                message: 'Provide either a file or an url',
                code: 400,
            );
        }
        $params = $this->params();

        if (! $this->isContentManager() && getSetting('akismet')) {
            Akismet::checkImage(
                title: $params['title'] ?? null,
                description: $params['description'] ?? null,
                tags: $params['tags'] ?? null,
                source_db: [
                    'user_name' => $user['name'] ?? null,
                    'user_username' => $user['username'] ?? null,
                    'user_email' => $user['email'] ?? null,
                ]
            );
        }
        [$id, $deletePassword] = ImageService::uploadToWebsite(
            type: $file === null ? 'url' : 'file',
            source: $file ?? $url,
            user: $user,
            params: $params,
            ip: $this->requester->ipAddress ?: null,
        );
        $uploaded = ImageService::getById(
            id: (int) $id,
            pretty: true,
            requester: $this->user,
            includeAlbumSlice: true,
        ) ?: throw new ControllerException(code: 404);
        $uploaded['delete_url'] = ImageService::getDeleteUrl(
            type: $uploaded['type'],
            idEncoded: $uploaded['id_encoded'],
            password: $deletePassword,
        );
        if (! ($uploaded['is_approved'] ?? false) && ! $this->isContentManager()) {
            foreach (['file', 'thumb', 'medium', 'frame', 'display'] as $key) {
                if (isset($uploaded[$key]['url'])) {
                    $uploaded[$key]['url'] = '';
                }
            }
        }

        return $uploaded;
    }

    public function acceptReturnHook(ArrayParameterInterface $return): ArrayParameterInterface
    {
        $targets = [
            'is_approved',
            'uploader_ip',
            'storage',
        ];
        if (! $this->isContentManager()) {
            return $return->without(...$targets);
        }

        return $return->withMakeRequired(...$targets);
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return FileGet::acceptReturn()
            ->withRequired(
                delete_url: string(),
            );
    }

    public static function acceptFiles(): ArrayParameterInterface
    {
        return arrayp()->withOptional(
            file: file(),
        );
    }

    public static function acceptBody(): ArrayParameterInterface
    {
        return arrayp()->withOptional(
            url: string(),
            album_id: string(),
            category_id: intString(),
            title: string(),
            description: string(),
            tags: string(),
            nsfw: boolString(),
            expiration: string(),
            use_file_date: boolString(),
            width: intString(),
        );
    }

    private function params(): array
    {
        $body = $this->bodyParsed();
        $params = [
            'category_id' => $body->optional('category_id')?->string(),
            'title' => $body->optional('title')?->string(),
            'description' => $body->optional('description')?->string(),
            'tags' => $body->optional('tags')?->string(),
            'nsfw' => $body->optional('nsfw')?->string(),
            'expiration' => $body->optional('expiration')?->string(),
            'width' => $body->optional('width')?->string(),
            'use_file_date' => $this->isContentManager()
                && $body->optional('use_file_date')?->string() === '1',
        ];
        $albumId = $body->optional('album_id')?->string();
        if ($albumId !== null && $albumId !== '') {
            $decoded = decodeID($albumId);
            if ($decoded <= 0) {
                throw new ControllerException(message: 'Invalid album_id', code: 400);
            }
            $params['album_id'] = $decoded;
        }
        if (getSetting('website_privacy_mode') === 'private'
            && getSetting('website_content_privacy_mode') !== 'default'
        ) {
            $params['privacy'] = getSetting('website_content_privacy_mode');
        }

        return array_filter($params, fn ($value) => $value !== null && $value !== '');
    }
}
