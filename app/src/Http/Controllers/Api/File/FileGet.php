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
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Http\Controllers\Traits\RequesterTrait;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\ImageService;
use Chevereto\User\User;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\bool;
use function Chevere\Parameter\datetime;
use function Chevere\Parameter\enum;
use function Chevere\Parameter\float;
use function Chevere\Parameter\int;
use function Chevere\Parameter\iterable;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;
use function Chevereto\Legacy\decodeID;
use function Chevereto\Vars\session;

#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Get a file.')]
class FileGet extends Controller
{
    use RequesterTrait;

    public function __construct(
        protected User $user,
        protected Requester $requester,
    ) {
    }

    public function __invoke(string $id): array
    {
        $id = decodeID($id);
        $file = ImageService::getById(
            id: $id,
            pretty: true,
        );
        if ($file === []) {
            throw new ControllerException(code: 404);
        }
        $isContentManager = $this->isContentManager();
        $denial = ImageService::getViewDenial(
            $file,
            $this->requester->id,
            $isContentManager,
        );
        if ($denial !== null) {
            throw new ControllerException(code: 404);
        }
        ImageService::present(
            $file,
            requester: $this->user,
            sumView: ! in_array($id, session()['image_view_stock'] ?? []),
            includeAlbumSlice: true,
        );

        return $file;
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
        $requireRoleAdminOrManager = 'Require role admin|manager';
        $file = arrayp(
            filename: string(),
            name: string(),
            mime: string(),
            extension: string(),
            url: string(),
            size: int(),
        );
        $sliceFile = arrayp(
            id_encoded: string(),
            title: unionNull(string()),
            nsfw: bool(),
            type: string(),
            url_viewer: string(),
            display: arrayp(
                url: string(),
                width: int(),
                height: int(),
                title: string(),
            ),
            thumb: $file,
        );

        return arrayp(
            date: datetime(),
            date_gmt: datetime(),
            title: unionNull(string()),
            description: unionNull(string()),
            nsfw: bool(),
            checksum: string(),
            source_checksum: unionNull(string()),
            original_exifdata: unionNull(
                arrayp(
                    Simple: arrayp(
                        Camera: string(),
                        Capture: string(),
                    ),
                    Full: arrayp(),
                )
            ),
            views: int(),
            category_id: unionNull(int()),
            expiration_date_gmt: unionNull(datetime()),
            likes: int(),
            is_animated: bool(),
            is_360: bool(),
            duration: int(),
            type: string(),
            liked: unionNull(bool()),
            tags: iterable(
                arrayp(
                    id: int(),
                    name: string(),
                    url_key: string(),
                    url_public: string(),
                )
            ),
            tags_string: string(),
            id_encoded: string(),
            sizes: iterable(enum('frame', 'file', 'thumb', 'medium')),
            duration_time: string(),
            url_viewer: string(),
            url_short: string(),
            display: arrayp(
                url: string(),
                width: int(),
                height: int(),
                title: string(),
            ),
            file: $file->withRequired(
                width: int(),
                height: int(),
                ratio: float(),
            ),
            thumb: $file,
            user: unionNull(
                arrayp(
                    name: string(),
                    username: string(),
                    id_encoded: unionNull(string()),
                    is_private: bool(),
                    public_url: string(),
                    firstname: string(),
                    name_short: string(),
                    avatar: unionNull(
                        arrayp(
                            url: string(),
                        )
                    ),
                    background: unionNull(
                        arrayp(
                            url: string(),
                            medium: arrayp(
                                url: string(),
                            )
                        )
                    ),
                )
            ),
            album: unionNull(
                arrayp(
                    name: string(),
                    cta_enable: bool(),
                    id_encoded: string(),
                    privacy: string(),
                    url: string(),
                    url_short: string(),
                    cta_buttons: iterable(
                        arrayp(
                            label: string(),
                            href: string(),
                            icon: string(),
                            icon_class: string(),
                            emoji: string(),
                        )
                    ),
                    slice: arrayp(
                        images: iterable($sliceFile),
                        prev: unionNull($sliceFile),
                        next: unionNull($sliceFile),
                    ),
                )
            ),
            frame: unionNull($file),
            medium: unionNull($file),
        )->withOptional(
            is_approved: bool(description: $requireRoleAdminOrManager),
            uploader_ip: string(description: $requireRoleAdminOrManager),
            storage: unionNull(
                arrayp(
                    id: int(),
                    name: string(),
                    api_name: string(),
                    api_type: string(),
                    is_active: bool(),
                )
            )->withDescription($requireRoleAdminOrManager),
        );
    }
}
