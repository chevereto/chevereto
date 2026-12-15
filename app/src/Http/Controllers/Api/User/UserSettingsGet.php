<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\User;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Exceptions\PermissionException;
use Chevereto\User\GetUserByIdEditable;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\bool;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;

#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Get the settings of a user.')]
class UserSettingsGet extends Controller
{
    public function __construct(
        private GetUserByIdEditable $getUserByIdEditable,
    ) {
    }

    public function __invoke(string $id): array
    {
        try {
            return $this->getUserByIdEditable->__invoke($id);
        } catch (PermissionException) {
            // Legacy settings.php answers 404 to non-editable targets
            throw new ControllerException(code: 404);
        }
    }

    public static function acceptReturn(): ArrayParameterInterface
    {
        return arrayp(
            bio: unionNull(string()),
            email: unionNull(string()),
            file_meta_tag_camera_model: bool(),
            image_expiration: unionNull(string()),
            image_keep_exif: bool(),
            is_admin: bool(),
            is_manager: bool(),
            is_private: bool(),
            language: string(),
            name: string(),
            newsletter_subscribe: bool(),
            palette_handle: string(),
            show_nsfw_listings: bool(),
            status: string(),
            timezone: string(),
            username: string(),
            website: unionNull(string()),
            avatar: unionNull(
                arrayp(
                    url: string(),
                    // filename
                    // width:
                    // height:
                )
            ),
            background: unionNull(
                arrayp(
                    url: string(),
                    // filename
                    // width:
                    // height:
                    medium: arrayp(
                        url: string(),
                        // filename
                        // width:
                        // height:
                    )
                )
            ),
        );
    }
}
