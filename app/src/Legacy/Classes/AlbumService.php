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

use Exception;
use InvalidArgumentException;
use LogicException;
use Throwable;
use function Chevereto\Encryption\decodeDecrypt;
use function Chevereto\Encryption\encodeEncrypt;
use function Chevereto\Encryption\encryptValues;
use function Chevereto\Encryption\hasEncryption;
use function Chevereto\Legacy\assertNotStopWords;
use function Chevereto\Legacy\cheveretoVersionInstalled;
use function Chevereto\Legacy\encodeID;
use function Chevereto\Legacy\G\check_value;
use function Chevereto\Legacy\G\datetime;
use function Chevereto\Legacy\G\datetimegmt;
use function Chevereto\Legacy\G\datetimegmt_convert_tz;
use function Chevereto\Legacy\G\get_client_ip;
use function Chevereto\Legacy\G\get_public_url;
use function Chevereto\Legacy\G\nullify_string;
use function Chevereto\Legacy\G\safe_html;
use function Chevereto\Legacy\G\seoUrlfy;
use function Chevereto\Legacy\G\truncate;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\rich_text_sanitize;
use function Chevereto\Legacy\send_mail;
use function Chevereto\Legacy\time_elapsed_string;
use function Chevereto\Vars\session;
use function Chevereto\Vars\sessionVar;
use function Emoji\detect_emoji;

class AlbumService
{
    public const COLUMNS = [
        'album_id',
        'album_name',
        'album_user_id',
        'album_date',
        'album_date_gmt',
        'album_creation_ip',
        'album_privacy',
        'album_privacy_extra',
        'album_password',
        'album_image_count',
        'album_description',
        'album_likes',
        'album_views',
        'album_cover_id',
        'album_parent_id',
        'album_cta_enable',
        'album_cta',
        'user_id',
        'user_name',
        'user_username',
        // 'user_date',
        // 'user_date_gmt',
        // 'user_email',
        'user_avatar_filename',
        'user_facebook_username',
        'user_twitter_username',
        'user_website',
        'user_background_filename',
        // 'user_bio',
        // 'user_timezone',
        // 'user_language',
        'user_status',
        'user_is_admin',
        'user_is_manager',
        'user_is_private',
        // 'user_palette_id',
        // 'user_newsletter_subscribe',
        // 'user_show_nsfw_listings',
        'user_image_count',
        'user_album_count',
        // 'user_image_keep_exif',
        // 'user_file_meta_tag_camera_model',
        // 'user_image_expiration',
        // 'user_registration_ip',
        'user_likes',
        'user_liked',
        'user_following',
        'user_followers',
        'user_content_views',
        // 'user_notifications_unread',
    ];

    public const ENCRYPTED_NAMES = [
        'password',
    ];

    public static function getById(
        int $id,
        bool $sumView = false,
        bool $pretty = true,
        array $requester = []
    ): array {
        $columns = self::COLUMNS;
        $tables = DB::getTables();
        $joins = [
            'LEFT JOIN ' . $tables['users'] . ' ON ' . $tables['albums'] . '.album_user_id = ' . $tables['users'] . '.user_id',
        ];
        if ($requester !== []) {
            if (version_compare(cheveretoVersionInstalled(), '3.9.0', '>=')) {
                $joins[] = 'LEFT JOIN ' . $tables['likes'] . ' ON ' . $tables['likes'] . '.like_content_type = "album" AND ' . $tables['albums'] . '.album_id = ' . $tables['likes'] . '.like_content_id AND ' . $tables['likes'] . '.like_user_id = ' . $requester['id'];
            }
            array_push(
                $columns,
                ...[
                    // 'like_id',
                    // 'like_date',
                    // 'like_date_gmt',
                    'like_user_id',
                    // 'like_content_type',
                    // 'like_content_id',
                    // 'like_content_user_id',
                    // 'like_ip',
                ]
            );
        }
        $columnsString = implode(', ', $columns);
        $query = "SELECT {$columnsString} FROM "
            . $tables['albums']
            . "\n";
        $query .= implode("\n", $joins) . "\n";
        $query .= 'WHERE album_id=:album_id;' . "\n";
        if ($sumView) {
            $query .= 'UPDATE ' . $tables['albums'] . ' SET album_views = album_views + 1 WHERE album_id=:album_id';
        }
        $db = DB::getInstance();
        $db->query($query);
        $db->bind(':album_id', $id);
        $album_db = $db->fetchSingle();
        if (! isset($album_db)
            || ! is_array($album_db)
            || ! $album_db) {
            return [];
        }
        if ($sumView) {
            $album_db['album_views'] ??= 0;
            ++$album_db['album_views'];
            Stat::track([
                'action' => 'update',
                'table' => 'albums',
                'value' => '+1',
                'user_id' => $album_db['album_user_id'],
            ]);
        }
        if ($requester !== []) {
            $album_db['album_liked'] = (bool) $album_db['like_user_id'];
        }

        return $pretty
            ? self::formatArray($album_db)
            : self::cipherAwareDbRow($album_db);
    }

    public static function getMultiple(array $ids, bool $pretty = false): array
    {
        if ($ids === []) {
            throw new Exception('Empty ids provided', 600);
        }
        $tables = DB::getTables();
        $columnsString = implode(', ', self::COLUMNS);
        $query = "SELECT {$columnsString} FROM "
            . $tables['albums']
            . "\n";
        $joins = [
            'LEFT JOIN ' . $tables['users'] . ' ON ' . $tables['albums'] . '.album_user_id = ' . $tables['users'] . '.user_id',
        ];
        $query .= implode("\n", $joins) . "\n";
        $query .= 'WHERE album_id IN (' . implode(',', $ids) . ')' . "\n";
        $db = DB::getInstance();
        $db->query($query);
        $db_rows = $db->fetchAll();
        if (hasEncryption()) {
            foreach ($db_rows as &$row) {
                if (isset($row['album_password'])) {
                    try {
                        $row['album_password'] = decodeDecrypt($row['album_password']);
                    } catch (Throwable) {
                        $row['album_password'] = $row['album_password'];
                    }
                }
            }
        }
        if ($pretty) {
            $return = [];
            foreach ($db_rows as $k => $v) {
                $return[$k] = self::formatArray($v);
            }

            return $return;
        }

        return $db_rows;
    }

    public static function getUrl(string $id_encoded, ?string $title = null): string
    {
        $seo = seoUrlfy($title ?? '');
        $url = $seo === ''
            ? $id_encoded
            : ($seo . '.' . $id_encoded);

        return get_public_url(
            (getSetting('root_route') === 'album'
                ? ''
                : getSetting('route_album') . '/')
            . $url
        );
    }

    public static function insert(array $values): int
    {
        Stat::assertMax('CHEVERETO_MAX_ALBUMS');
        if (! isset($values['user_id'])) {
            $values['user_id'] = null;
        }
        if ($values['user_id'] === null && ! getSetting('guest_albums')) {
            throw new Exception('Invalid request', 403);
        }
        if (! isset($values['description'])) {
            $values['description'] = '';
        }
        $values['description'] = rich_text_sanitize($values['description']);
        if (($values['privacy'] ?? null) === 'password') {
            if (! check_value($values['password'])) {
                throw new Exception('Missing album password', 100);
            }
            if (hasEncryption()) {
                $values = encryptValues(self::ENCRYPTED_NAMES, $values);
            }
        }
        $flood = self::handleFlood();
        if ($flood !== []) {
            throw new Exception(
                _s(
                    'Flooding detected. You can only upload %limit% %content% per %time%',
                    [
                        '%content%' => _n('album', 'albums', $flood['limit']),
                        '%limit%' => $flood['limit'],
                        '%time%' => $flood['by'],
                    ]
                ),
                130
            );
        }
        if (! isset($values['name'])) {
            $values['name'] = _s('Unnamed') . ' ' . datetime();
        } elseif ($values['name'] === '') {
            throw new Exception('Invalid album name', 140);
        }
        $privacyOpts = ['public', 'password', 'private_but_link'];
        if ($values['user_id'] !== null || Login::isLoggedUser()) {
            $privacyOpts[] = 'private';
        }
        if (in_array($values['privacy'], $privacyOpts, true) === false) {
            $values['privacy'] = 'public';
        }
        nullify_string($values['description']);
        if (empty($values['creation_ip'])) {
            $values['creation_ip'] = get_client_ip();
        }
        assertNotStopWords($values['name'] ?? '', $values['description'] ?? '');
        $album_array = [
            'name' => $values['name'],
            'user_id' => $values['user_id'],
            'date' => datetime(),
            'date_gmt' => datetimegmt(),
            'privacy' => $values['privacy'],
            'password' => $values['privacy'] === 'password' ? $values['password'] : null,
            'description' => $values['description'],
            'creation_ip' => $values['creation_ip'],
            'parent_id' => $values['parent_id'] ?? null,
        ];
        if ($album_array['parent_id']) {
            $parent = self::getAlbum((int) $album_array['parent_id']);
            if ($parent === null) {
                throw new Exception('Invalid parent album', 404);
            }
            if ($album_array['user_id'] !== $parent['user_id']) {
                throw new Exception('Invalid parent album owner', 403);
            }
        }
        $insert = DB::insert('albums', $album_array);
        if ($values['user_id'] ?? false) {
            DB::increment('users', [
                'album_count' => '+1',
            ], [
                'id' => $values['user_id'],
            ]);
            UserService::deleteAlbumsCache($values['user_id']);
            Listing::deleteTypeIdCache('u', $values['user_id']);
        }

        Stat::track([
            'action' => 'insert',
            'table' => 'albums',
            'value' => '+1',
            'date_gmt' => $album_array['date_gmt'],
        ]);

        return $insert;
    }

    public static function assertCanBecomeParent(int $id, int ...$children): void
    {
        if ($id === 0) {
            throw new LogicException('Invalid parent album', 600);
        }
        if ($children === []) {
            return;
        }
        $children = array_unique($children);
        if (in_array($id, $children, true)) {
            throw new LogicException(
                "The album can't be parent of itself.",
                100
            );
        }
        $children = implode(',', $children);
        $tableAlbums = DB::getTable('albums');
        $query = <<<SQL
        WITH RECURSIVE Ancestors AS (
            SELECT 1 level,
                album_id TargetItemId,
                album_id,
                album_parent_id AncestorsId,
                album_name
            FROM `{$tableAlbums}`
            WHERE album_parent_id IS NOT NULL AND album_id={$id}
            UNION DISTINCT
            SELECT a.level + 1,
                a.TargetItemId,
                m.album_id,
                m.album_parent_id,
                m.album_name
            FROM `{$tableAlbums}` m
            INNER JOIN Ancestors a
                ON a.TargetItemId <> a.AncestorsId
                AND m.album_id = a.AncestorsId
                AND (m.album_parent_id IS NULL
                    OR a.album_id <> m.album_parent_id
                )
        )
        SELECT album_id, album_name
        FROM Ancestors
        WHERE TargetItemId={$id}
        AND album_id IN ({$children});

        SQL;
        $rows = DB::queryFetchAll($query) ?: [];

        if ($rows !== []) {
            $childrenNames = array_column($rows, 'album_name');
            $childrenNames = array_map(fn ($v) => '“' . $v . '”', $childrenNames);
            $childrenNames = implode(', ', $childrenNames);

            throw new LogicException(
                _s("The %s %i can't be moved into one of its sub %t.", [
                    '%s' => _n('album', 'albums', count($rows)),
                    '%i' => $childrenNames,
                    '%t' => _s('Albums'),
                ]),
                100
            );
        }
    }

    public static function moveContents(int|string|array $from, ?int $to = null): bool
    {
        $ids = is_array($from) ? $from : [$from];
        if ($to !== null) {
            static::assertCanBecomeParent($to, ...$ids);
        }
        $db = DB::getInstance();
        $albumsTable = DB::getTable('albums');
        $IdsString = implode(',', array_map('intval', $ids));
        if ($to !== null) {
            $targetAlbum = self::getAlbum($to);
            if (! $targetAlbum) {
                throw new InvalidArgumentException(
                    'Target album does not exist',
                    404
                );
            }
            $db->query(
                <<<SQL
                SELECT COUNT(*) count
                FROM {$albumsTable}
                WHERE album_id IN ({$IdsString})
                AND (album_user_id IS NULL OR album_user_id <> :parent_album_user_id);

                SQL
            );
            $db->bind(':parent_album_user_id', $targetAlbum['user_id']);
            $mismatch = (int) ($db->fetchSingle()['count'] ?? 0);
            if ($targetAlbum['user_id'] === null || $mismatch > 0) {
                throw new InvalidArgumentException(
                    "Can't move content between different users",
                    422
                );
            }
        }
        $db->query(
            <<<SQL
            UPDATE {$albumsTable}
            SET album_parent_id=:album_parent_id
            WHERE album_id IN ({$IdsString});

            SQL
        );
        $db->bind(':album_parent_id', $to);
        $return = $db->exec();
        if ($return) {
            $userId = self::getUser((int) $ids[0]);
            if ($userId) {
                UserService::deleteAlbumsCache($userId);
            }
            // TODO: Update album listing cache
            Listing::deleteTypeIdCache('a', ...$ids);
        }

        return $return;
    }

    public static function addImages(?int $albumId, ?int $userId, int ...$ids): bool
    {
        if ($ids === []) {
            throw new Exception('Empty ids provided', 400);
        }
        if ($albumId !== null && self::getUser($albumId) !== $userId) {
            throw new Exception('Album owner mismatch', 403);
        }
        $images = ImageService::getMultiple($ids, true);
        if ($images === []) {
            throw new Exception('No images found for the provided ids', 404);
        }
        $albums = [];
        foreach ($images as $k => $v) {
            if (($v['user']['id'] ?? null) !== $userId) {
                throw new Exception('Image owner mismatch', 403);
            }
            if (isset($v['album']['id']) && $v['album']['id'] !== $albumId) {
                $album_k = $v['album']['id'];
                if (! array_key_exists($album_k, $albums)) {
                    $albums[$album_k] = [];
                }
                $albums[$album_k][] = $v['id'];
            }
        }
        $db = DB::getInstance();
        $tableImages = DB::getTable('images');
        $tableAlbums = DB::getTable('albums');
        $implodeIds = implode(',', $ids);
        $db->query(
            <<<SQL
            UPDATE `{$tableImages}`
            SET `image_album_id`=:image_album_id
            WHERE `image_id` IN ({$implodeIds})
            AND `image_user_id` <=> :image_user_id
            SQL
        );
        $db->bind(':image_album_id', $albumId);
        $db->bind(':image_user_id', $userId);
        $exec = $db->exec();
        if ($exec && $db->rowCount() > 0) {
            Listing::deleteTypeIdCache(CacheType::IMAGE, ...$ids);
            $albumsId = [];
            if ($albumId !== null) {
                self::updateImageCount($albumId, $db->rowCount());
                $albumsId[] = $albumId;
            }
            if ($albums !== []) {
                $album_query = '';
                $album_query_tpl = <<<SQL
                UPDATE `{$tableAlbums}`
                SET `album_image_count` = GREATEST(CAST(`album_image_count` AS SIGNED) - :counter, 0)
                WHERE `album_id` = :album_id;
                SQL;
                foreach ($albums as $k => $v) {
                    $album_query .= strtr($album_query_tpl, [
                        ':counter' => count($v),
                        ':album_id' => $k,
                    ]);
                    $albumsId[] = $k;
                }
                $db = DB::getInstance();
                $db->query($album_query);
                $db->exec();
            }
            Listing::deleteTypeIdCache(CacheType::ALBUM, ...$albumsId);
        }
        $db = DB::getInstance();
        $db->query(
            <<<SQL
            UPDATE `{$tableAlbums}`
            SET `album_cover_id` = NULL
            WHERE `album_cover_id` IN({$implodeIds});
            SQL
        );
        $db->exec();
        $album = self::getById((int) $albumId);
        if (! isset($album['cover_id']) && is_int($albumId)) {
            self::populateCover($albumId);
        }

        return $exec;
    }

    public static function update(int $id, array $values)
    {
        if (array_key_exists('description', $values)) {
            $values['description'] = rich_text_sanitize($values['description']);
            nullify_string($values['description']);
        }
        assertNotStopWords($values['name'] ?? '', $values['description'] ?? '');
        if (array_key_exists('privacy', $values) && $values['privacy'] !== 'password') {
            $values['password'] = null;
        }
        if (isset($values['password']) && hasEncryption()) {
            $values = encryptValues(self::ENCRYPTED_NAMES, $values);
        }
        if (($values['name'] ?? null) === '') {
            throw new Exception('Invalid album name', 140);
        }
        $return = DB::update('albums', $values, [
            'id' => $id,
        ]);
        if ($return) {
            $userId = self::getUser($id);
            if ($userId) {
                UserService::deleteAlbumsCache($userId);
            }
            Listing::deleteTypeIdCache('a', $id);
        }

        return $return;
    }

    public static function populateCover(int $id)
    {
        $db = DB::getInstance();
        $table_albums = DB::getTable('albums');
        $table_images = DB::getTable('images');
        $db->query(
            <<<SQL
            UPDATE `{$table_albums}`
            SET album_cover_id = COALESCE(
                album_cover_id,
                (SELECT image_id FROM `{$table_images}` WHERE image_album_id = album_id AND image_is_approved = 1 ORDER BY image_id DESC LIMIT 1),
                NULL
            )
            WHERE album_id = :album_id AND album_cover_id IS NULL;
            SQL
        );
        $db->bind(':album_id', $id);
        $db->exec();
    }

    public static function delete(int $id): int
    {
        $images_deleted = 0;
        $userId = DB::get('albums', [
            'id' => $id,
        ])[0]['album_user_id'] ?? null;
        $album = self::getById($id);
        if ($album === []) {
            return 0;
        }
        foreach (DB::get('albums', [
            'parent_id' => $id,
        ]) as $child) {
            $images_deleted += static::delete((int) $child['album_id']);
        }
        $delete = DB::delete('albums', [
            'id' => $id,
        ]);
        if ($delete === 0) {
            return 0;
        }
        $db = DB::getInstance();
        $db->query(
            'SELECT image_id FROM '
            . DB::getTable('images')
            . ' WHERE image_album_id=:image_album_id'
        );
        $db->bind(':image_album_id', $id);
        $album_image_ids = $db->fetchAll();
        foreach ($album_image_ids as $v) {
            if (ImageService::delete((int) $v['image_id'], false) !== 0) {
                $images_deleted++;
            }
        }
        if (isset($userId)) {
            $user_updated_counts = [
                'album_count' => '-1',
                'image_count' => '-' . $images_deleted,
            ];
            DB::increment('users', $user_updated_counts, [
                'id' => $userId,
            ]);
        }
        DB::delete('notifications', [
            'content_type' => 'album',
            'type_id' => $id,
        ]);
        Stat::track([
            'action' => 'delete',
            'table' => 'albums',
            'value' => '-1',
            'date_gmt' => $album['date_gmt'],
        ]);
        Listing::deleteTypeIdCache('a', $id);
        UserService::deleteAlbumsCache($userId);

        return $images_deleted;
    }

    public static function deleteMultiple(array $ids): int
    {
        $affected = 0;
        foreach ($ids as $id) {
            $affected += self::delete((int) $id);
        }

        return $affected;
    }

    public static function updateImageCount(int $id, int $counter = 1, string $operator = '+')
    {
        $tableAlbums = DB::getTable('albums');
        $query = <<<SQL
        UPDATE `{$tableAlbums}`
        SET `album_image_count` =
        SQL;
        if (in_array($operator, ['+', '-'], true)) {
            $query .= <<<SQL
             GREATEST(CAST(`album_image_count` AS SIGNED) {$operator} :counter, 0)
            SQL;
        } else {
            $query .= <<<SQL
             :counter
            SQL;
        }
        $query .= <<<SQL

        WHERE `album_id` = :album_id
        SQL;
        $db = DB::getInstance();
        $db->query($query);
        $db->bind(':album_id', $id);
        $db->bind(':counter', $counter);

        return $db->exec();
    }

    public static function fill(array &$album, array &$user = [])
    {
        static::fillEssential($album, $user);
        if (! empty($user)) {
            UserService::fill($user);
        }
        $display_url = $album['display_url'] ?? '';
        $album['cover_id_encoded'] = empty($album['cover_id'])
            ? null
            : encodeID((int) $album['cover_id']);
        if (! empty($album['parent_id'])) {
            $album['parent_id_encoded'] = encodeID((int) $album['parent_id']);
        }
        $album['display_url'] = $display_url;
        $album['date'] ??= $user['date'] ?? datetimegmt();
        $album['date_gmt'] ??= $user['date_gmt'] ?? datetimegmt();
        $album['date_fixed_peer'] = Login::isLoggedUser()
            ? datetimegmt_convert_tz($album['date_gmt'], Login::getUser()['timezone'])
            : $album['date_gmt'];
        if (array_key_exists('cta_enable', $album)) {
            $album['cta_enable'] = (bool) $album['cta_enable'];
        }
        $ctaArray = [];
        if ($album['cta_enable'] ?? false) {
            try {
                $ctaArray = json_decode($album['cta'] ?? '', true) ?? [];
                foreach ($ctaArray as &$v) {
                    $icon = $v['icon'];
                    $iconClass = '';
                    $emoji = detect_emoji($v['icon']);
                    if ($emoji === []) {
                        $icon = '';
                        if (preg_match('/\s/', $v['icon']) === 1) {
                            $iconClass = $v['icon'];
                        } else {
                            $iconClass = 'fas fa-' . $v['icon'];
                        }
                    }
                    $v['iconClass'] = $iconClass;
                    $v['emoji'] = $icon;
                }
            } catch (Throwable) {
                $ctaArray = [];
            }
        }
        $album['cta_array'] = $ctaArray;
        $album['cta_buttons'] = array_map(
            fn (array $button): array => [
                'label' => (string) ($button['label'] ?? ''),
                'href' => (string) ($button['href'] ?? ''),
                'icon' => (string) ($button['icon'] ?? ''),
                'icon_class' => $button['iconClass'],
                'emoji' => $button['emoji'],
            ],
            $ctaArray
        );
        $album['cta_array_json'] = json_encode($album['cta_array']);
        $album['cta_html'] = '';
        foreach ($album['cta_array'] as $button) {
            $album['cta_html'] .= <<<STRING
            <a class="btn btn-cta btn-small animate" title="{$button['label']}" href="{$button['href']}"><span class="btn-icon {$button['iconClass']}">{$button['emoji']}</span><span class="btn-text">{$button['label']}</span></a>
            STRING;
        }
        $album['cta'] = $album['cta'] ?? '[]';
        $album['how_long_ago'] = time_elapsed_string($album['date_gmt'] ?? '');
    }

    public static function fillEssential(array &$album, array &$user = []): void
    {
        $album['id_encoded'] = isset($album['id'])
            ? encodeID((int) $album['id'])
            : null;
        if (! isset($album['name']) && isset($user['id'])) {
            $album['name'] = UserService::getStreamName($user['username']);
        }
        if (! isset($album['id'])) {
            $album['url'] = $user !== []
                ? UserService::getUrl($user)
                : null;
            $album['url_short'] = $album['url'];
        } else {
            $album['url'] = self::getUrl($album['id_encoded'], getSetting('seo_album_urls') ? $album['name'] : '');
            $album['url_short'] = self::getUrl($album['id_encoded'], '');
        }
        $album['name_html'] = safe_html($album['name'] ?? '');
        if (! isset($album['privacy'])) {
            $album['privacy'] = 'public';
        }
        switch ($album['privacy']) {
            case 'private_but_link':
                $album['privacy_notes'] = _s('Note: This content is private but anyone with the link will be able to see this.');

                break;
            case 'password':
                $album['privacy_notes'] = _s('Note: This content is password protected. Remember to pass the content password to share.');

                break;
            case 'private':
                $album['privacy_notes'] = _s('Note: This content is private. Change privacy to "public" to share.');

                break;
            default:
                $album['privacy_notes'] = null;

                break;
        }
        $private_str = _s('Private');
        $privacy_to_label = [
            'public' => _s('Public'),
            'private' => $private_str . '/' . _s('Me'),
            'private_but_link' => $private_str . '/' . _s('Link'),
            'password' => $private_str . '/' . _s('Password'),
        ];
        $album['privacy_readable'] = $privacy_to_label[$album['privacy']];
        self::fillNames($album);
    }

    public static function cipherAwareDbRow(array &$row): array
    {
        if (isset($row['album_password']) && hasEncryption()) {
            try {
                $row['album_password'] = decodeDecrypt($row['album_password']);
            } catch (Throwable) {
                $row['album_password'] = $row['album_password'];
            }
        }

        return $row;
    }

    public static function formatArray(array $row, bool $safe = false): array
    {
        self::cipherAwareDbRow($row);
        $output = DB::formatRow($row);
        if (! isset($output['user'])) {
            $output['user'] = [];
        }
        self::fill($output, $output['user']);
        $output['views_label'] = _n('view', 'views', $output['views'] ?? 0);
        $output['images_slice'] ??= [];
        foreach ($output['images_slice'] as &$v) {
            $v = ImageService::formatArray($v, $safe);
        }
        if ($safe) {
            unset(
                $output['creation_ip'],
                $output['password'],
                $output['id'],
                $output['privacy_extra'],
                $output['cover_id'],
                $output['parent_id'],
                $output['user']['id'],
            );
        }

        return $output;
    }

    public static function storeUserPassword($album_id, $user_password): void
    {
        $addValue = session()['password'];
        if (hasEncryption()) {
            $user_password = encodeEncrypt($user_password);
        }
        $addValue['album'][$album_id] = $user_password;
        sessionVar()->put('password', $addValue);
    }

    public static function checkSessionPassword($album = []): bool
    {
        $session_password = session()['password']['album'][$album['id']] ?? null;
        if (isset($session_password) && hasEncryption()) {
            $session_password = decodeDecrypt($session_password);
        }
        if (! isset($session_password) || ! hash_equals($album['password'], $session_password)) {
            $removeValue = session()['password'] ?? null;
            unset($removeValue['album'][$album['id']]);
            sessionVar()->put('password', $removeValue);

            return false;
        }

        return true;
    }

    /**
     * Get the ancestors of an album in reverse order.
     */
    public static function getAncestors(
        int $id,
        array $requester,
        int $limit = 5,
    ): array {
        $tableAlbums = DB::getTable('albums');
        $query = <<<SQL
        WITH RECURSIVE Ancestors AS (
            SELECT 1 level,
                album_id TargetItemId,
                album_id,
                album_parent_id AncestorsId,
                album_name,
                album_privacy,
                album_user_id
            FROM `{$tableAlbums}`
            WHERE album_parent_id IS NOT NULL AND album_id={$id}
            UNION DISTINCT
            SELECT a.level + 1,
                a.TargetItemId,
                m.album_id,
                m.album_parent_id,
                m.album_name,
                m.album_privacy,
                m.album_user_id
            FROM `{$tableAlbums}` m
            INNER JOIN Ancestors a
                ON a.level < {$limit}
                AND a.TargetItemId <> a.AncestorsId
                AND m.album_id = a.AncestorsId
                AND (m.album_parent_id IS NULL
                    OR a.album_id <> m.album_parent_id
                )
        )
        SELECT album_id, album_name, album_privacy, album_user_id
        FROM Ancestors
        WHERE TargetItemId={$id};
        SQL;
        $rows = DB::queryFetchAll($query) ?: [];
        $ancestors = [];
        $isManager = ($requester['is_admin'] ?? false)
            || ($requester['is_manager'] ?? false);
        foreach ($rows as &$row) {
            $row = DB::formatRow($row);
            static::fillEssential($row);
            $is_owner_parent = isset($row['user_id'])
                && $row['user_id'] == ($requester['id'] ?? 0);
            if (! $isManager
                && in_array($row['privacy'], ['private', 'custom', 'private_but_link'])
                && ! $is_owner_parent
            ) {
                break;
            }
            $ancestors[] = $row;
        }

        return $ancestors;
    }

    protected static function handleFlood(): array
    {
        if (! getSetting('flood_uploads_protection') || Login::isAdmin()) {
            return [];
        }
        $flood_limit = [
            'minute' => 20,
            'hour' => 200,
            'day' => 400,
            'week' => 2000,
            'month' => 10000,
        ];

        try {
            $query = <<<SQL
            SELECT
                COUNT(IF(album_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MINUTE), 1, NULL)) AS minute,
                COUNT(IF(album_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 HOUR), 1, NULL)) AS hour,
                COUNT(IF(album_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 DAY), 1, NULL)) AS day,
                COUNT(IF(album_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 WEEK), 1, NULL)) AS week,
                COUNT(IF(album_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MONTH), 1, NULL)) AS month
            FROM `%table_prefix%albums`
            WHERE album_creation_ip = :ip
                AND album_date_gmt >= DATE_SUB(UTC_TIMESTAMP(), INTERVAL 1 MONTH);
            SQL;
            $flood_db = DB::fetchSingleQuery(
                $query,
                [
                    ':ip' => get_client_ip(),
                ]
            );
        } catch (Throwable) {
            $flood_db = [];
        }
        if ($flood_db === []) {
            return [];
        }
        $is_flood = false;
        $flood_by = '';
        foreach (['minute', 'hour', 'day', 'week', 'month'] as $v) {
            if ($flood_db[$v] >= $flood_limit[$v]) {
                $flood_by = $v;
                $is_flood = true;

                break;
            }
        }
        if ($is_flood) {
            if (! isset(session()['flood_albums_notify'], session()['flood_albums_notify'][$flood_by])) {
                try {
                    $logged_user = Login::getUser();
                    $message_report = '<html><body>' . "\n";
                    $message_report .= strtr('Flooding IP <a href="' . get_public_url('search/images/?q=ip:%ip') . '">%ip</a>', [
                        '%ip' => get_client_ip(),
                    ]) . '<br>';
                    $message_report .= 'User <a href="' . $logged_user['url'] . '">' . $logged_user['name'] . '</a><br>';
                    $message_report .= '<br>';
                    $message_report .= '<b>Albums per time period</b><br>';
                    $message_report .= 'Minute: ' . $flood_db['minute'] . '<br>';
                    $message_report .= 'Hour: ' . $flood_db['hour'] . '<br>';
                    $message_report .= 'Week: ' . $flood_db['day'] . '<br>';
                    $message_report .= 'Month: ' . $flood_db['week'] . '<br>';
                    $message_report .= '</body></html>';
                    send_mail(getSetting('email_incoming_email'), 'Flood report user ID ' . $logged_user['id'], $message_report);
                    $addValue = session()['flood_albums_notify'];
                    $addValue[$flood_by] = true;
                    sessionVar()->put('flood_albums_notify', $addValue);
                } catch (Exception) {
                } // Silence
            }

            return [
                'flood' => true,
                'limit' => $flood_limit[$flood_by],
                'count' => $flood_db[$flood_by],
                'by' => $flood_by,
            ];
        }

        return [];
    }

    private static function fillNames(array &$album): void
    {
        $album['name_with_privacy_readable'] = ($album['name'] ?? '') . ' (' . ($album['privacy_readable'] ?? '') . ')';
        $album['name_with_privacy_readable_html'] = safe_html($album['name_with_privacy_readable']);
        $album['name_truncated'] = truncate($album['name'] ?? '', 28);
        $album['name_truncated_html'] = safe_html($album['name_truncated']);
    }

    private static function getAlbum(int $id): ?array
    {
        $db = DB::getInstance();
        $tableAlbums = DB::getTable('albums');
        $db->query(
            <<<SQL
            SELECT album_id AS id,
                album_name AS name,
                album_user_id AS user_id
            FROM {$tableAlbums}
            WHERE album_id = :album_id;
            SQL
        );
        $db->bind(':album_id', $id);

        return $db->fetchSingle() ?: null;
    }

    private static function getUser(int $id): ?int
    {
        $db = DB::getInstance();
        $tableAlbums = DB::getTable('albums');
        $db->query(
            <<<SQL
            SELECT album_user_id
            FROM {$tableAlbums}
            WHERE album_id = :album_id;
            SQL
        );
        $db->bind(':album_id', $id);
        $fetchSingle = $db->fetchSingle();
        if ($fetchSingle) {
            return $fetchSingle['album_user_id'];
        }

        return null;
    }
}
