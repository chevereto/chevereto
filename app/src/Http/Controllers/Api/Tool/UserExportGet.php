<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Http\Controllers\Api\Tool;

use Chevere\Http\Attributes\Description;
use Chevere\Http\Attributes\Response;
use Chevere\Http\Controller;
use Chevere\Http\Exceptions\ControllerException;
use Chevere\Http\Header;
use Chevere\Http\Status;
use Chevere\Parameter\Interfaces\ArrayParameterInterface;
use Chevereto\Legacy\Classes\DB;
use Chevereto\Legacy\Classes\Palettes;
use Psr\Http\Message\ResponseInterface;
use function Chevere\Parameter\arrayp;
use function Chevere\Parameter\bool;
use function Chevere\Parameter\string;
use function Chevere\Parameter\unionNull;
use function Chevereto\Legacy\G\datetimegmt;

#[Response(
    new Status(200, 404),
    new Header('Content-Type', 'application/json'),
)]
#[Description('Export a user as a downloadable JSON file.')]
class UserExportGet extends Controller
{
    private string $filename;

    public function __construct(
        private DB $db,
    ) {
    }

    public function __invoke(string $username): array
    {
        $tableUsers = $this->db->getTable('users');
        $this->db->query(
            <<<SQL
            SELECT user_bio AS bio,
                user_email AS email,
                user_file_meta_tag_camera_model AS file_meta_tag_camera_model,
                user_image_expiration AS image_expiration,
                user_image_keep_exif AS image_keep_exif,
                user_is_admin AS is_admin,
                user_is_manager AS is_manager,
                user_is_private AS is_private,
                user_language AS language,
                user_name AS name,
                user_newsletter_subscribe AS newsletter_subscribe,
                user_palette_id AS palette_id,
                user_show_nsfw_listings AS show_nsfw_listings,
                user_status AS status,
                user_timezone AS timezone,
                user_username AS username,
                user_website AS website
            FROM {$tableUsers}
            WHERE `user_username` = :prop
            SQL,
        );
        $this->db->bind(':prop', $username);
        $this->db->exec();
        $user = $this->db->fetchSingle()
            ?: throw new ControllerException(code: 404);
        $boolKeys = [
            'file_meta_tag_camera_model',
            'image_keep_exif',
            'is_admin',
            'is_manager',
            'is_private',
            'newsletter_subscribe',
            'show_nsfw_listings',
        ];
        foreach ($boolKeys as $key) {
            $user[$key] = (bool) $user[$key];
        }
        $user['palette_handle'] = Palettes::HANDLES[$user['palette_id']];
        $this->filename = $user['username'] . '.json';

        return $user;
    }

    public function terminate(ResponseInterface $response): ResponseInterface
    {
        return $response
            ->withHeader('Content-Type', 'application/json')
            ->withHeader('Content-Disposition', 'attachment; filename=' . $this->filename)
            ->withHeader('Last-Modified', datetimegmt('D, d M Y H:i:s') . ' UTC')
            ->withHeader('Cache-Control', 'must-revalidate, pre-check=0, post-check=0, max-age=0, private')
            ->withHeader('Expires', '0');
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
        );
    }
}
