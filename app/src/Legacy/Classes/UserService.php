<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Legacy\Classes;

use Chevereto\Authorization\RoleBit;
use Chevereto\Http\Requester;
use Chevereto\Permissions\AdminPermission;
use Chevereto\Permissions\ManagerPermission;
use Chevereto\Permissions\UserPermission;
use Exception;
use OverflowException;
use PDO;
use PDOException;
use RuntimeException;
use function Chevere\Message\message;
use function Chevere\Standard\randomString;
use function Chevereto\Legacy\assertNotStopWords;
use function Chevereto\Legacy\booleanValues;
use function Chevereto\Legacy\encodeID;
use function Chevereto\Legacy\G\abbreviate_number;
use function Chevereto\Legacy\G\absolute_to_relative;
use function Chevereto\Legacy\G\datetime;
use function Chevereto\Legacy\G\datetime_diff;
use function Chevereto\Legacy\G\datetimegmt;
use function Chevereto\Legacy\G\get_base_url;
use function Chevereto\Legacy\G\get_bytes;
use function Chevereto\Legacy\G\get_client_ip;
use function Chevereto\Legacy\G\get_public_url;
use function Chevereto\Legacy\G\is_route_available;
use function Chevereto\Legacy\G\is_url_web;
use function Chevereto\Legacy\G\linkify;
use function Chevereto\Legacy\G\redirect;
use function Chevereto\Legacy\G\rrmdir;
use function Chevereto\Legacy\G\safe_html;
use function Chevereto\Legacy\G\unlinkIfExists;
use function Chevereto\Legacy\get_redirect_url;
use function Chevereto\Legacy\get_users_image_url;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\headersNoCache;
use function Chevereto\Legacy\linkify_redirector;
use function Chevereto\Legacy\system_notification_email;
use function Chevereto\Legacy\trialAwareLabel;
use function Chevereto\Vars\env;
use function Chevereto\Vars\envTrialAware;

class UserService
{
    private const BOOL_FLAGS = [
        'file_meta_tag_camera_model',
        'image_keep_exif',
        'is_admin',
        'is_manager',
        'is_private',
        'newsletter_subscribe',
        'show_nsfw_listings',
    ];

    public static function getSingle(mixed $var, string $by = 'id', bool $pretty = true): array
    {
        $user_db = DB::get('users', [
            $by => $var,
        ], 'AND', [], 1);
        if (! is_array($user_db)
            || $user_db === []
        ) {
            return [];
        }
        $connections = Login::getUserConnections($user_db['user_id']);
        $aux = [];
        foreach ($connections as $connection) {
            $aux[$connection['name']] = $connection;
        }
        $user_db['user_login'] = $aux;
        $user_db['user_connections_count'] = count($connections);
        foreach (['user_image_count', 'user_album_count'] as $v) {
            if ($user_db[$v] === null || $user_db[$v] < 0) {
                $user_db[$v] = 0;
            }
        }
        $user_db['user_is_admin'] ??= false;
        $user_db['user_is_manager'] ??= false;
        $user_db['user_role_bitmask'] = match (true) {
            (bool) $user_db['user_is_admin'] => RoleBit::Admin->value | RoleBit::Manager->value,
            (bool) $user_db['user_is_manager'] => RoleBit::Manager->value,
            default => RoleBit::User->value,
        };
        $user_db['user_is_content_manager'] = $user_db['user_is_admin'] || $user_db['user_is_manager'];
        if (! array_key_exists('user_following', $user_db)) {
            $user_db['user_following'] = 0;
        }
        if (! array_key_exists('user_followers', $user_db)) {
            $user_db['user_followers'] = 0;
        }
        if (isset($user_db['user_name'])) {
            $user_db['user_name'] = self::sanitizeUserName($user_db['user_name']);
        }
        $user_db['user_file_meta_tag_camera_model'] ??= 0;
        $user_db['user_palette_handle'] = Palettes::HANDLES[$user_db['user_palette_id']]
            ?? Palettes::HANDLES[0];
        if ($pretty) {
            $user_db = self::formatArray($user_db);
        }
        ksort($user_db);

        return $user_db;
    }

    public static function getAttribute(int $id, string $attribute): mixed
    {
        $db = DB::getInstance();
        $table = DB::getTable('users');
        $db->query(
            <<<SQL
            SELECT user_{$attribute} FROM {$table} WHERE user_id=:id;
            SQL,
        );
        $db->bind(':id', $id);

        return $db->fetchSingle(PDO::FETCH_COLUMN);
    }

    /**
     * @return array<string, mixed> Keyed by attribute name
     */
    public static function getAttributes(int $id, string ...$attributes): array
    {
        if ($attributes === []) {
            return [];
        }
        $columns = implode(', ', array_map(
            fn (string $attribute) => "user_{$attribute} AS `{$attribute}`",
            $attributes
        ));
        $table = DB::getTable('users');

        return DB::fetchSingleQuery(
            <<<SQL
            SELECT {$columns} FROM {$table} WHERE user_id=:id;
            SQL,
            [
                ':id' => $id,
            ],
        );
    }

    public static function getIdPrivateAware(int $id, Requester $requester): int
    {
        if ($id === 0
            || $id === $requester->id
            || $requester->hasPermission(UserPermission::ViewPrivate)
        ) {
            return $id;
        }
        if ((bool) self::getAttribute($id, 'is_private')) {
            return 0;
        }

        return $id;
    }

    public static function getPrivate(): array
    {
        $url = get_public_url();

        return [
            'id' => 0,
            'id_encoded' => null,
            'name' => _s('Private profile'),
            'username' => 'private',
            'name_short' => _s('Private'),
            'firstname' => _s('Private'),
            'url' => $url,
            'public_url' => $url,
            'avatar' => null,
            'background' => null,
            'album_count' => 0,
            'image_count' => 0,
            'image_count_label' => _n('image', 'images', 0),
            'album_count_display' => 0,
            'image_count_display' => 0,
            'is_private' => true,
            // 'role_bitmask' => 0,
        ];
    }

    public static function getCacheKey(int $id, string ...$locator): string
    {
        $components = ['u', (string) $id];
        array_push($components, ...$locator);

        return implode(':', $components);
    }

    public static function deleteAlbumsCache(int $userId): void
    {
        $cacheKey = static::getCacheKey($userId, 'albums');
        Cache::instance()->delete($cacheKey);
    }

    public static function getAlbums(int|array $var): array
    {
        if (is_int($var)) {
            $id = $var;
        } else {
            $id = $var['id'] !== null
                ? (int) $var['id']
                : null;
        }
        if ($id === null) {
            return [];
        }
        $cached = null;
        $cacheKey = static::getCacheKey($id, 'albums');
        $cached = Cache::instance()->get($cacheKey);
        if (is_array($cached) && count($cached) === 3) {
            [$userAlbums, $children, $map] = $cached;
        } else {
            $userAlbums = [];
            $user_stream = self::getStreamAlbum($var);
            if ($user_stream === null) {
                return [];
            }
            $userAlbumsCount = $user_stream['user_album_count'];
            unset($user_stream['user_album_count']);
            $userAlbums['stream'] = $user_stream;
            $map = [];
            $children = [];
            if ($userAlbumsCount > 0) {
                $columns = [
                    'album_id',
                    'album_name',
                    'album_privacy',
                    'album_parent_id',
                    'album_image_count',
                    'album_cover_id',
                ];
                $columnsString = implode(', ', $columns);
                $tableAlbums = DB::getTable('albums');
                $db = DB::getInstance();
                $db->query(
                    <<<SQL
                    SELECT {$columnsString}
                    FROM {$tableAlbums}
                    WHERE album_user_id=:image_user_id
                    ORDER BY album_parent_id ASC, album_name ASC LIMIT :limit
                    SQL
                );
                $db->bind(':limit', intval(env()['CHEVERETO_MAX_USER_ALBUMS_LIST']));
                $db->bind(':image_user_id', $id);
                $user_albums_db = $db->fetchAll();
                if ($user_albums_db) {
                    $userAlbums += $user_albums_db;
                }
            }
            foreach ($userAlbums as $k => &$v) {
                $album_id = isset($v['album_id'])
                    ? $v['album_id']
                    : 'stream';
                $map[$album_id] = $k;
                $parent_id = $v['album_parent_id'] ?? null;
                if (isset($v['album_image_count']) && $v['album_image_count'] < 0) {
                    $v['album_image_count'] = 0;
                }
                $children[$parent_id][$album_id] = $v['album_name'];
                if (isset($parent_id)) {
                    asort($children[$parent_id]);
                }
            }
            Cache::instance()->set($cacheKey, [$userAlbums, $children, $map], 3600);
        }
        $list = [];
        foreach (array_keys($children[''] ?? []) as $key) {
            self::iterate((string) $key, $children, $list, $userAlbums, $map, 0);
        }

        return $list;
    }

    public static function getStreamAlbum(int|array $user): ?array
    {
        if (! is_array($user)) {
            $user = self::getSingle($user);
        }
        if ($user !== []) {
            return [
                'album_id' => null,
                'album_id_encoded' => null,
                'album_name' => self::getStreamName(
                    $user['username']
                        ?? _s('Guest')
                ),
                'album_user_id' => $user['id'],
                'album_privacy' => 'public',
                'album_url' => $user['url'],
                'user_album_count' => (int) ($user['album_count'] ?? 0),
            ];
        }

        return null;
    }

    public static function getStreamName(string $username): string
    {
        return _s(
            '%t by %s',
            [
                '%t' => _s('Files'),
                '%s' => $username,
            ]
        );
    }

    public static function getUrl(array|string $handle, bool $isPublic = false)
    {
        $username = is_array($handle)
            ? ($handle[isset($handle['user_username']) ? 'user_username' : 'username'] ?? null)
            : $handle;
        $id = is_array($handle)
            ? ($handle[isset($handle['user_id']) ? 'user_id' : 'id'] ?? null)
            : null;
        $path = getSetting('root_route') === 'user'
            ? ''
            : getSetting('route_user') . '/';
        $url = $path . $username;
        if (is_array($handle)
            && getSetting('website_mode') === 'personal'
            && $id == getSetting('website_mode_personal_uid')
        ) {
            $url = getSetting('website_mode_personal_routing') !== '/' ? getSetting('website_mode_personal_routing') : '';
        }
        $url = safe_html($url);

        return get_base_url($url, $isPublic);
    }

    public static function getUrlPath(string $user_url, string $path): string
    {
        return rtrim($user_url, '/') . '/' . $path;
    }

    public static function insert(array $values): int
    {
        Stat::assertMax('CHEVERETO_MAX_USERS');
        if (! isset($values['date'])) {
            $values['date'] = datetime();
        }
        if (! isset($values['date_gmt'])) {
            $values['date_gmt'] = datetimegmt();
        }
        if (! isset($values['language'])) {
            $values['language'] = getSetting('default_language');
        }
        if (! isset($values['timezone'])) {
            $values['timezone'] = getSetting('default_timezone');
        }
        if (isset($values['name'])) {
            $values['name'] = self::sanitizeUserName($values['name']);
        }
        if (! isset($values['registration_ip'])) {
            $values['registration_ip'] = get_client_ip();
        }
        if (! isset($values['palette_id'])) {
            $values['palette_id'] = intval(getSetting('theme_palette'));
        }
        assertNotStopWords(
            $values['name'] ?? '',
            $values['bio'] ?? '',
            $values['username'] ?? '',
            $values['email'] ?? '',
            $values['website'] ?? ''
        );
        if (! Login::isAdmin()) {
            $db = DB::getInstance();
            $db->query(
                'SELECT COUNT(*) c FROM '
                . DB::getTable('users')
                . ' WHERE user_registration_ip=:ip AND user_status != "valid" AND user_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY)'
            );
            $db->bind(':ip', $values['registration_ip']);
            if ($db->fetchSingle()['c'] > 5) {
                throw new Exception('Flood detected', 666);
            }
        }
        $user_id = DB::insert('users', $values);
        if (! Login::isAdmin() && Settings::get('notify_user_signups')) {
            $message = implode('<br>', [
                'A new user has just signed up %user (%edit)',
                '',
                'Username: %username',
                'Email: %email',
                'Status: %status',
                'IP: %registration_ip',
                'Date (UTC): %date_gmt',
                '',
                'You can disable these notifications on %configure',
            ]);
            foreach (['username', 'email', 'status', 'registration_ip', 'date_gmt'] as $k) {
                $table['%' . $k] = $values[$k] ?? '';
            }
            $table['%edit'] = '<a href="' . get_public_url('dashboard/user/' . $user_id) . '">edit</a>';
            $table['%user'] = '<a href="' . get_public_url(self::getUrl($values['username'])) . '">' . $values['username'] . '</a>';
            $table['%configure'] = '<a href="' . get_public_url('dashboard/settings/users') . '">dashboard/settings/users</a>';
            system_notification_email(
                sprintf('New user signup %s', $values['username']),
                strtr($message, $table),
            );
        }
        Stat::track([
            'action' => 'insert',
            'table' => 'users',
            'value' => '+1',
            'date_gmt' => $values['date_gmt'],
            'user_id' => $user_id,
        ]);

        return $user_id;
    }

    public static function assertMaxRoleLimit(string $role): void
    {
        $roles = [
            'admin' => [
                'CHEVERETO_MAX_ADMINS',
                _s('Administrator'),
            ],
            'manager' => [
                'CHEVERETO_MAX_MANAGERS',
                _s('Manager'),
            ],
        ];
        $roleHandle = $roles[$role][0];
        $roleLabel = $roles[$role][1];
        if (! array_key_exists($role, $roles)) {
            throw new Exception('Invalid role', 600);
        }
        $maxLimit = (int) envTrialAware()[$roleHandle] ?? 0;
        if ($maxLimit === 0) {
            return;
        }
        $fetch = DB::queryFetchSingle(
            sprintf(
                'SELECT COUNT(*) AS total FROM %s WHERE user_is_%s = 1;',
                DB::getTable('users'),
                $role
            ),
        );
        $count = $fetch['total'] ?? 0;
        if (($count + 1) > $maxLimit) {
            throw new OverflowException(
                message(
                    'Maximum %u% for role %r% reached (limit %c%)' . trialAwareLabel(),
                    u: _s('Users'),
                    c: strval($maxLimit),
                    r: mb_strtolower($roleLabel),
                ),
                999
            );
        }
    }

    public static function validateNoOverflow(array $user, ?string $username = null, ?string $email = null): array
    {
        $violations = [];
        $tryUsers = DB::get('users', [
            'username' => $username,
            'email' => $email,
        ], 'OR', []) ?: [];
        foreach ($tryUsers as $row) {
            if ($row['user_id'] === $user['id']) {
                continue;
            }
            if (! in_array($row['user_status'], ['valid', 'banned'], true)) {
                $must_delete_old_user = false;
                $confirmation_db = Confirmation::get([
                    'user_id' => $row['user_id'],
                    'type' => 'account-activate',
                    'status' => 'active',
                ]);
                if ($confirmation_db !== false) {
                    if (datetime_diff($confirmation_db['confirmation_date_gmt'], null, 'h') >= 48) {
                        Confirmation::delete([
                            'id' => $confirmation_db['confirmation_id'],
                        ]);
                        $must_delete_old_user = true;
                    }
                } else {
                    $must_delete_old_user = true;
                }
                if ($must_delete_old_user) {
                    DB::delete('users', [
                        'id' => $row['user_id'],
                    ]);

                    continue;
                }
            }
            if ($username
                && hash_equals((string) $row['user_username'], $username)
                && $user['username'] !== $row['user_username']
            ) {
                $violations['username'] = _s('%s already being used', _s('Username'));
            }
            if ($email
                && hash_equals((string) $row['user_email'], $email)
                && $user['email'] !== $row['user_email']
            ) {
                $violations['email'] = _s('%s already being used', _s('Email'));
            }
        }

        return $violations;
    }

    public static function update(int|string $id, array $values): int
    {
        $id = (int) $id;
        if ($values['is_admin'] ?? false) {
            self::assertMaxRoleLimit('admin');
        }
        if ($values['is_manager'] ?? false) {
            self::assertMaxRoleLimit('manager');
        }
        assertNotStopWords(
            $values['name'] ?? '',
            $values['bio'] ?? '',
            $values['username'] ?? '',
            $values['email'] ?? '',
            $values['website'] ?? ''
        );
        if (isset($values['username'])
            && ! self::isValidUsername($values['username'])
        ) {
            throw new Exception('Invalid username', 100);
        }
        if (isset($values['name'])) {
            $values['name'] = self::sanitizeUserName($values['name']);
        }

        try {
            $updated = DB::update('users', $values, [
                'id' => $id,
            ]);
        } catch (PDOException $e) {
            if ($e->errorInfo[1] === 1062) { // Duplicate entry
                throw new RuntimeException('Username with these values already exists', 409, $e);
            }

            throw $e;
        }
        if (($values['status'] ?? null) === 'banned') {
            Login::deleteAllCookies($id);
        }

        return $updated;
    }

    public static function uploadPicture(
        int|array $user,
        string $type,
        array $source,
        Requester $requester,
        bool $isFiles = true,
    ): ?array {
        $type = strtolower($type);
        if (! in_array($type, ['background', 'avatar'], true)) {
            throw new Exception('Invalid upload type', 600);
        }
        if (! is_array($user)) {
            $user = self::getSingle($user);
        }
        if ($user === []) {
            throw new Exception("target user doesn't exists", 601);
        }
        static::assertCanEdit($user, $requester);
        $localPath = sys_get_temp_dir();
        $storagePath = 'content/images/users/' . $user['id_encoded'] . '/';
        $filename = ($type === 'avatar' ? 'av' : 'bkg')
            . '_'
            . implode('_', [
                randomString(32),
                strtotime(datetimegmt()),
            ]);
        $allowedFormats = array_diff(ImageService::getEnabledImageExtensions(), ImageService::VIDEOS);
        $uploadOptions = [
            'max_size' => get_bytes(Settings::get('user_image_' . $type . '_max_filesize_mb') . ' MB'),
            'allowed_formats' => $allowedFormats,
        ];
        $storage_id = 0;
        $image_upload = ImageService::upload($source, $localPath, $filename, $uploadOptions, $storage_id, isFiles: $isFiles);
        /** @var array $uploaded */
        $uploaded = $image_upload['uploaded'];
        $extension = $uploaded['extension'];
        if ($type === 'avatar') {
            $options = [
                'width' => 500,
                'height' => 500,
                'over_resize' => true,
                'fitted' => true,
            ];
            $must_resize = $uploaded['fileinfo']['width'] > $options['width']
                || $uploaded['fileinfo']['height'] > $options['height'];
        } else {
            $options = [
                'width' => 1920,
            ];
            $must_resize = $uploaded['fileinfo']['width'] > $options['width'];
            $medium = ImageService::resize(
                source: $uploaded['file'],
                destination: null,
                filename: $uploaded['name'] . '.md',
                options: [
                    'width' => 500,
                    'over_resize' => true,
                    'extension' => $extension,
                    'chmod' => 0644,
                ]
            );
            $uploaded['fileinfo']['medium'] = $medium['fileinfo'];
            $toStorage[] = [
                'file' => $medium['file'],
                'filename' => $medium['filename'],
                'mime' => $medium['fileinfo']['mime'],
            ];
        }
        if ($must_resize) {
            $options['extension'] = $extension;
            $options['chmod'] = 0644;
            $uploaded = ImageService::resize(
                source: $uploaded['file'],
                destination: null,
                filename: null,
                options: $options
            );
        }
        $toStorage[] = [
            'file' => $uploaded['file'],
            'filename' => $uploaded['filename'],
            'mime' => $uploaded['fileinfo']['mime'],
        ];
        $toDelete = [];
        $convert = new ImageConvert($uploaded['file'], 'jpg', $uploaded['file'], 90);
        $uploaded['file'] = $convert->out();
        $user_edit = self::update($user['id'], [
            $type . '_filename' => $uploaded['filename'],
        ]);
        $assetStorage = AssetStorage::getStorage();
        if ($user_edit !== 0) {
            AssetStorage::uploadFiles($toStorage, [
                'keyprefix' => $storagePath,
            ]);
            if (isset($user[$type])) {
                $image_path = $storagePath . $user[$type]['filename'];
                if ($type === 'background') {
                    $pathinfo = pathinfo($image_path);
                    $image_md_path = str_replace($pathinfo['basename'], $pathinfo['filename'] . '.md.' . $pathinfo['extension'], $image_path);
                    $toDelete[] = [
                        'key' => $image_md_path,
                    ];
                }
                $toDelete[] = [
                    'key' => $image_path,
                ];
            }
            if ($toDelete !== []) {
                AssetStorage::deleteFiles($toDelete);
            }
        }
        $toUnlink = [$uploaded['file']];
        if ($type === 'background') {
            $pathinfo = pathinfo($uploaded['file']);
            $image_md_path = str_replace($pathinfo['basename'], $pathinfo['filename'] . '.md.' . $pathinfo['extension'], $uploaded['file']);
            $toUnlink[] = $image_md_path;
        }
        foreach ($toDelete as $delete) {
            $toUnlink[] = PATH_PUBLIC . $delete['key'];
        }
        foreach ($toUnlink as $remove) {
            unlinkIfExists($remove);
        }
        $url = $assetStorage['url'] . $storagePath . $uploaded['filename'];
        $uploaded['fileinfo']['url'] = $url;
        if (isset($medium['fileinfo'])) {
            $urlMedium = $assetStorage['url'] . $storagePath . $medium['filename'];
            $uploaded['fileinfo']['medium']['url'] = $urlMedium;
        }

        return $uploaded['fileinfo'];
    }

    public static function deletePicture(
        int|array $user,
        string $deleting,
        Requester $requester,
    ): bool {
        $deleting = strtolower($deleting);
        if (! in_array($deleting, ['background', 'avatar'], true)) {
            throw new Exception('Invalid delete type', 600);
        }
        if (! is_array($user)) {
            $user = self::getSingle($user);
        }
        static::assertCanEdit($user, $requester);
        if (! $user[$deleting]) {
            throw new Exception('user ' . $deleting . " doesn't exists", 602);
        }
        $localPath = PATH_PUBLIC_CONTENT_IMAGES_USERS . $user['id_encoded'] . '/';
        $storagePath = ltrim(absolute_to_relative($localPath), '/');
        $toDelete = [];
        $image_path = $storagePath . $user[$deleting]['filename'];
        if ($deleting === 'background') {
            $pathinfo = pathinfo($image_path);
            $image_md_path = str_replace($pathinfo['basename'], $pathinfo['filename'] . '.md.' . $pathinfo['extension'], $image_path);
            $toDelete[] = [
                'key' => $image_md_path,
            ];
        }
        $toDelete[] = [
            'key' => $image_path,
        ];
        AssetStorage::deleteFiles($toDelete);
        self::update($user['id'], [
            $deleting . '_filename' => null,
        ]);

        return true;
    }

    public static function delete(int|array $user): void
    {
        if (! is_array($user)) {
            $user = self::getSingle($user);
        }
        if ($user === []) {
            return;
        }
        $user_images_path = PATH_PUBLIC_CONTENT_IMAGES_USERS . $user['id_encoded'];
        rrmdir($user_images_path);
        $db = DB::getInstance();
        $db->query('SELECT image_id FROM ' . DB::getTable('images') . ' WHERE image_user_id=:image_user_id');
        $db->bind(':image_user_id', $user['id']);
        $user_images = $db->fetchAll();
        foreach ($user_images as $user_image) {
            ImageService::delete((int) $user_image['image_id']);
        }
        Notification::delete([
            'table' => 'users',
            'user_id' => $user['id'],
        ]);
        Stat::track([
            'action' => 'delete',
            'table' => 'users',
            'value' => '-1',
            'user_id' => $user['id'],
            'date_gmt' => $user['date_gmt'],
        ]);
        $sql = strtr('UPDATE `%table_users` SET user_likes = user_likes - COALESCE((SELECT COUNT(*) FROM `%table_likes` WHERE like_user_id = %user_id AND user_id = like_content_user_id AND like_user_id <> like_content_user_id GROUP BY like_content_user_id),"0");', [
            '%table_users' => DB::getTable('users'),
            '%table_likes' => DB::getTable('likes'),
            '%user_id' => $user['id'],
        ]);
        DB::queryExecute($sql);
        $sql = strtr('UPDATE `%table_users` SET user_followers = user_followers - COALESCE((SELECT 1 FROM `%table_follows` WHERE follow_user_id = %user_id AND user_id = follow_followed_user_id AND follow_user_id <> follow_followed_user_id GROUP BY follow_followed_user_id),"0");', [
            '%table_users' => DB::getTable('users'),
            '%table_follows' => DB::getTable('follows'),
            '%user_id' => $user['id'],
        ]);
        DB::queryExecute($sql);
        $sql = strtr('UPDATE `%table_users` SET user_following = user_following - COALESCE((SELECT 1 FROM `%table_follows` WHERE follow_followed_user_id = %user_id AND user_id = follow_user_id AND follow_user_id <> follow_followed_user_id GROUP BY follow_user_id),"0");', [
            '%table_users' => DB::getTable('users'),
            '%table_follows' => DB::getTable('follows'),
            '%user_id' => $user['id'],
        ]);
        DB::queryExecute($sql);
        $deleteTemplate = <<<SQL
        DELETE FROM `%table_prefix%albums` WHERE `album_user_id` = %user_id%;
        DELETE FROM `%table_prefix%images` WHERE `image_user_id` = %user_id%;
        DELETE FROM `%table_prefix%login_connections` WHERE `login_connection_user_id` = %user_id%;
        DELETE FROM `%table_prefix%login_cookies` WHERE `login_cookie_user_id` = %user_id%;
        DELETE FROM `%table_prefix%login_passwords` WHERE `login_password_user_id` = %user_id%;
        DELETE FROM `%table_prefix%likes` WHERE `like_user_id` = %user_id%;
        DELETE FROM `%table_prefix%follows` WHERE `follow_user_id` = %user_id% OR `follow_followed_user_id` = %user_id%;
        DELETE FROM `%table_prefix%users` WHERE `user_id` = %user_id%;
        SQL;
        $deleteSQL = DB::translate(
            $deleteTemplate,
            user_id: $user['id']
        );
        DB::queryExecute($deleteSQL);
        Listing::deleteTypeIdCache('u', $user['id']);
    }

    public static function statusRedirect(?string $status): void
    {
        if ($status === null || $status === 'valid') {
            return;
        }
        if ($status === 'awaiting-email') {
            $status = 'email-needed';
        }
        headersNoCache();
        redirect('account/' . $status, 302);
    }

    public static function isValidUsername(string $string): bool
    {
        $restricted = [
            'account',
            'activity',
            'affiliates',
            'api',
            'billing',
            'categories',
            'discover',
            'do',
            'editors',
            'events',
            'export',
            'exporter',
            'external',
            'feed',
            'file',
            'files',
            'flow',
            'followers',
            'following',
            'fresh',
            'go',
            'import',
            'importer',
            'map',
            'messages',
            'notifications',
            'plugin', 'plugins', 'tools',
            'popular',
            'profile',
            'profiles',
            'redirect',
            'sdk',
            'tag',
            'tags',
            'trending',
            'upcoming',
            'upgrade',
            'upload',
        ];
        $virtual_routes = ['image', 'album', 'video', 'audio']; // don't add 'file' here
        foreach ($virtual_routes as $k) {
            $restricted[] = getSetting('route_' . $k);
        }

        return preg_match('/' . Settings::USERNAME_PATTERN . '/', $string) === 1
            && ! in_array($string, $restricted, true)
            && ! is_route_available($string)
            && ! file_exists(PATH_PUBLIC . $string);
    }

    public static function formatArray(array $object): array
    {
        if ($object !== []) {
            $output = DB::formatRow($object);
            self::fill($output);

            return $output;
        }

        return $object;
    }

    public static function fill(array &$user): void
    {
        foreach (self::BOOL_FLAGS as $key) {
            if (array_key_exists($key, $user)) {
                $user[$key] = (bool) $user[$key];
            }
        }
        $user['home'] = getSetting('user_profile_view');
        $user['palette_id'] = (int) ($user['palette_id'] ?? 0);
        $user['id_encoded'] = encodeID((int) ($user['id'] ?? 0));
        $user['image_count_display'] = isset($user['image_count'])
            ? abbreviate_number($user['image_count'])
            : '0';
        $user['album_count_display'] = isset($user['album_count'])
            ? abbreviate_number($user['album_count'])
            : '0';
        $user['url'] = self::getUrl($user);
        $user['public_url'] = get_public_url($user['url']);
        $user['url_images'] = $user['home'] !== 'files'
            ? self::getUrlPath($user['url'], 'files')
            : $user['url'];
        $user['url_albums'] = $user['home'] !== 'albums'
            ? self::getUrlPath($user['url'], 'albums')
            : $user['url'];
        $user['url_liked'] = get_base_url($user['url'] . '/liked');
        $user['url_following'] = get_base_url($user['url'] . '/following');
        $user['url_followers'] = get_base_url($user['url'] . '/followers');
        if (isset($user['website'])
            && ! is_url_web($user['website'])
        ) {
            $user['website'] = null;
        }
        $user['website_display'] = null;
        if (isset($user['website'])) {
            $user['website_display'] = $user['is_admin']
                ? $user['website']
                : get_redirect_url($user['website']);
        }
        $user['bio_safe_html'] = null;
        $user['bio_linkify'] = null;
        if (isset($user['bio'])) {
            $user['bio_safe_html'] = safe_html($user['bio']);
            $user['bio_linkify'] = $user['is_admin']
                ? linkify($user['bio_safe_html'], [
                    'attr' => [
                        'target' => '_blank',
                    ],
                ])
                : linkify_redirector($user['bio_safe_html']);
        }
        $user['name'] ??= ucfirst($user['username'] ?? '');
        foreach (['image_count', 'album_count'] as $v) {
            $single = $v === 'image_count' ? 'image' : 'album';
            $plural = $v === 'image_count' ? 'images' : 'albums';
            $user[$v . '_label'] = _n($single, $plural, $user[$v] ?? 0);
        }
        $name_array = explode(' ', $user['name']);
        $user['firstname'] = mb_strlen($name_array[0]) > 20
            ? trim(mb_substr($name_array[0], 0, 20, 'UTF-8'))
            : $name_array[0];
        $user['firstname_html'] = safe_html(strip_tags($user['firstname']));
        $user['name_short'] = mb_strlen($user['name']) > 20 ? $user['firstname'] : $user['name'];
        $user['name_html'] = safe_html(strip_tags($user['name']));
        $user['name_short_html'] = safe_html(strip_tags($user['name_short']));
        $user['avatar'] = null;
        if (isset($user['avatar_filename'])
            && self::validateAssetFilename($user['avatar_filename'])
        ) {
            $avatar_file = $user['id_encoded'] . '/' . $user['avatar_filename'];
            $user['avatar'] = [
                'filename' => $user['avatar_filename'],
                'url' => get_users_image_url($avatar_file),
            ];
            $user['avatar'] = safe_html($user['avatar']);
        }
        unset($user['avatar_filename']);
        $user['background'] = null;
        if (isset($user['background_filename'])
            && self::validateAssetFilename($user['background_filename'])
        ) {
            $background_file = $user['id_encoded'] . '/' . $user['background_filename'];
            $background_path = PATH_PUBLIC_CONTENT_IMAGES_USERS . $background_file;
            $pathinfo = pathinfo($background_path);
            $background_md_file = $user['id_encoded'] . '/' . $pathinfo['filename'] . '.md.' . $pathinfo['extension'];
            $user['background'] = [
                'filename' => $user['background_filename'],
                'url' => get_users_image_url($user['id_encoded'] . '/' . $user['background_filename']),
                'medium' => [
                    'filename' => $pathinfo['basename'],
                    'url' => get_users_image_url($background_md_file),
                ],
            ];
        }
        unset($user['background_filename']);
        $user['twitter'] = null;
        if (isset($user['twitter_username'])) {
            $user['twitter'] = [
                'username' => $user['twitter_username'],
                'url' => 'https://x.com/' . $user['twitter_username'],
            ];
        }
        $user['facebook'] = null;
        if (isset($user['facebook_username'])) {
            $user['facebook'] = [
                'username' => $user['facebook_username'],
                'url' => 'https://www.facebook.com/' . $user['facebook_username'],
            ];
        }
        unset($user['twitter_username'], $user['facebook_username']);
        if (! isset($user['notifications_unread'])) {
            $user['notifications_unread'] = 0;
        }
        $user['notifications_unread_display'] = $user['notifications_unread'] > 10
            ? '+10'
            : $user['notifications_unread'];
    }

    public static function sanitizeUserName(string $name): string
    {
        return preg_replace('#<|>#', '', $name);
    }

    public static function cleanUnconfirmed(?int $limit = null): void
    {
        $db = DB::getInstance();
        $query = 'SELECT * FROM '
            . DB::getTable('users')
            . ' WHERE user_status IN ("awaiting-confirmation", "awaiting-email") AND user_date_gmt <= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 2 DAY) ORDER BY user_id DESC';
        if (is_int($limit)) {
            $query .= ' LIMIT ' . $limit;
        }
        $db->query($query);
        $users = $db->fetchAll();
        foreach ($users as $user) {
            $user = self::formatArray($user);
            self::delete($user);
        }
    }

    public static function assertCanEdit(int|array $user, Requester $requester): void
    {
        $attributes = [];
        if (is_array($user)) {
            if (array_key_exists('is_admin', $user)
                && array_key_exists('is_manager', $user)
            ) {
                $attributes = $user;
            }
            $user = (int) ($user['id'] ?? 0);
        }
        if ($user === 0) {
            throw new Exception(code: 404);
        }
        if ($user === $requester->id) {
            return;
        }
        $attributes = $attributes
            ?: self::getAttributes($user, 'is_admin', 'is_manager');
        if (! $attributes) {
            throw new Exception(code: 404);
        }
        $permission = match (true) {
            (bool) $attributes['is_admin'] => AdminPermission::Edit,
            (bool) $attributes['is_manager'] => ManagerPermission::Edit,
            default => UserPermission::Edit,
        };
        if (! $requester->hasPermission($permission)) {
            throw new Exception(code: 403);
        }
    }

    private static function validateAssetFilename(string $filename): bool
    {
        return preg_match('/^(?:av|bkg)_(?:[a-f0-9]{32}_)?\d+\.[a-z0-9]+\z/i', $filename) === 1;
    }

    private static function iterate(
        string $key,
        array $array,
        array &$list,
        array $albums,
        array $map,
        int $level
    ): void {
        $album = $albums[$map[$key]];
        $album['album_indent'] = $level;
        $album['album_indent_string'] = '';
        if ($level > 0) {
            $album['album_indent_string'] = str_repeat('─', $level) . ' ';
        }
        $album = DB::formatRow($album, 'album');
        AlbumService::fillEssential($album);
        if ($key === 'stream') {
            $list[$key] = $album;
        } else {
            $list[] = $album;
        }
        if (! isset($array[$key])) {
            return;
        }
        $level++;
        foreach (array_keys($array[$key]) as $k) {
            self::iterate((string) $k, $array, $list, $albums, $map, $level);
        }
    }
}
