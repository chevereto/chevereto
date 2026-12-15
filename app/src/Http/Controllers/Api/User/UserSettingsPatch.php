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
use Chevere\Http\Attributes\Request;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Exceptions\PermissionException;
use Chevereto\Http\Requester;
use Chevereto\Legacy\Classes\Confirmation;
use Chevereto\Legacy\Classes\ImageService;
use Chevereto\Legacy\Classes\Palettes;
use Chevereto\Legacy\Classes\UserService;
use Chevereto\Permissions\AdminPermission;
use Chevereto\Permissions\ManagerPermission;
use Chevereto\User\GetUserByIdEditable;
use Throwable;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\bool;
use function Chevere\Parameter\enum;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;
use function Chevereto\Legacy\G\is_url_web;
use function Chevereto\Legacy\G\is_valid_timezone;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\is_enabled_language;

#[Request(
    new Header('Content-Type', 'application/json'),
)]
#[Response(
    new Status(200, 403, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Update user settings')]
class UserSettingsPatch extends Controller
{
    public function __construct(
        private Requester $requester,
        private GetUserByIdEditable $getUserByIdEditable
    ) {
    }

    // TODO: Service layer validation
    public function __invoke(string $id): array
    {
        try {
            $user = $this->getUserByIdEditable->__invoke($id);
        } catch (PermissionException) {
            // Legacy settings.php answers 404 to non-editable targets
            throw new ControllerException(code: 404);
        }
        $payload = $this->bodyParsed()->toArray();
        if ($this->bodyParsed()->has('is_admin')
            && ! $this->requester->hasPermission(AdminPermission::Grant)
        ) {
            throw new ControllerException(code: 403);
        }
        if ($this->bodyParsed()->has('is_manager')
            && ! $this->requester->hasPermission(ManagerPermission::Grant)
        ) {
            throw new ControllerException(code: 403);
        }
        if ($this->bodyParsed()->has('username')) {
            if (! UserService::isValidUsername($this->bodyParsed()->optional('username')->string())) {
                $this->addError('username', 'Invalid username');
            }
        }
        if ($this->bodyParsed()->has('email')) {
            if ($user['is_admin'] || $this->bodyParsed()->has('is_admin')) {
                throw new ControllerException(code: 403);
            }
            if (! filter_var($this->bodyParsed()->optional('email')->string(), FILTER_VALIDATE_EMAIL)) {
                $this->addError('email', 'Invalid email');
            }
        }
        if ($this->bodyParsed()->has('image_expiration')
            && ! getSetting('enable_expirable_uploads')
        ) {
            $this->addError('image_expiration', 'Expirable uploads are disabled');
        }
        if ($this->bodyParsed()->has('language')) {
            if (! getSetting('language_chooser_enable')) {
                $this->addError('language', 'Language chooser is disabled');
            } elseif (! is_enabled_language($this->bodyParsed()->optional('language')->string())) {
                $this->addError('language', 'Invalid language');
            }
        }
        if ($this->bodyParsed()->has('palette_handle')) {
            if (! getSetting('theme_palette_user_select')) {
                $this->addError('palette_handle', 'Palette selection is disabled');
            } else {
                unset($payload['palette_handle']);
                $payload['palette_id'] = array_search(
                    $this->bodyParsed()->optional('palette_handle')->string(),
                    Palettes::HANDLES,
                    true
                );
            }
        }
        if ($this->bodyParsed()->has('timezone')
            && ! is_valid_timezone($this->bodyParsed()->optional('timezone')->string())
        ) {
            $this->addError('timezone', 'Invalid timezone identifier');
        }
        if ($this->bodyParsed()->has('website')
            && ! is_url_web($this->bodyParsed()->optional('website')->string())
        ) {
            $this->addError('website', 'Invalid website');
        }
        if ($this->bodyParsed()->has('username') || $this->bodyParsed()->has('email')) {
            $validateNoOverflow = UserService::validateNoOverflow(
                $user,
                $this->bodyParsed()->optional('username')?->string(),
                $this->bodyParsed()->optional('email')?->string()
            );
            foreach ($validateNoOverflow as $pointer => $detail) {
                $this->addError($pointer, $detail);
            }
        }
        if (count($this->errors()) > 0) {
            throw new ControllerException(code: 422, errors: $this->errors());
        }

        UserService::update($user['id'], $payload);
        if ($this->bodyParsed()->has('email')) {
            try {
                Confirmation::delete([
                    'type' => 'account-change-email',
                    'user_id' => $user['id'],
                ]);
            } catch (Throwable) {
                // Ignore
            }
        }

        return $this->getUserByIdEditable->__invoke($id);
    }

    public static function acceptBody(): ArrayParameterInterface
    {
        $expirations = array_keys(ImageService::getAvailableExpirations());
        $emptyKey = array_search('', $expirations, true);
        if ($emptyKey !== false) {
            unset($expirations[$emptyKey]);
        }
        $palettes = array_values(Palettes::HANDLES);

        return arrayp(
            bio: unionNull(string()),
            email: unionNull(string()),
            file_meta_tag_camera_model: bool(),
            image_expiration: unionNull(enum(...$expirations)),
            image_keep_exif: bool(),
            // is_admin: bool(),
            is_manager: bool(),
            is_private: bool(),
            language: string(),
            name: string(),
            newsletter_subscribe: bool(),
            palette_handle: enum(...$palettes),
            show_nsfw_listings: bool(),
            status: enum('valid', 'awaiting-confirmation', 'awaiting-email', 'banned'),
            timezone: string(),
            username: string(),
            website: unionNull(string()),
        )
            ->withMakeOptional()
            ->withOptionalMinimum(1);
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
