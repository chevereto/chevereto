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

use Chevere\Standard\Errors;
use Chevereto\Exceptions\ServiceException;
use Chevereto\Http\Requester;
use Chevereto\Permissions\SettingsOverridePermission;
use Chevereto\Permissions\UserPermission;
use Chevereto\Url\UrlValidate;
use Chevereto\User\User;
use DateTimeZone;
use Exception;
use FFMpeg\Coordinate\TimeCode;
use FFMpeg\FFMpeg;
use FFMpeg\Media\Video;
use LogicException;
use PHPExif\Exif;
use Redis;
use Throwable;
use function Chevere\Message\message;
use function Chevere\Standard\randomString;
use function Chevereto\Encryption\decodeDecrypt;
use function Chevereto\Encryption\hasEncryption;
use function Chevereto\Legacy\assertNotStopWords;
use function Chevereto\Legacy\cheveretoVersionInstalled;
use function Chevereto\Legacy\decodeID;
use function Chevereto\Legacy\encodeID;
use function Chevereto\Legacy\fetchVariable;
use function Chevereto\Legacy\G\add_ending_slash;
use function Chevereto\Legacy\G\array_filter_array;
use function Chevereto\Legacy\G\array_utf8encode;
use function Chevereto\Legacy\G\dateinterval_to_seconds;
use function Chevereto\Legacy\G\datetime;
use function Chevereto\Legacy\G\datetime_add;
use function Chevereto\Legacy\G\datetime_diff;
use function Chevereto\Legacy\G\datetime_modify;
use function Chevereto\Legacy\G\datetime_sub;
use function Chevereto\Legacy\G\datetimegmt;
use function Chevereto\Legacy\G\datetimegmt_convert_tz;
use function Chevereto\Legacy\G\fetch_url;
use function Chevereto\Legacy\G\format_bytes;
use function Chevereto\Legacy\G\get_bytes;
use function Chevereto\Legacy\G\get_client_ip;
use function Chevereto\Legacy\G\get_ffmpeg_error;
use function Chevereto\Legacy\G\get_image_fileinfo;
use function Chevereto\Legacy\G\get_mimetype;
use function Chevereto\Legacy\G\get_public_url;
use function Chevereto\Legacy\G\is_animated_image;
use function Chevereto\Legacy\G\nullify_string;
use function Chevereto\Legacy\G\safe_html;
use function Chevereto\Legacy\G\seoUrlfy;
use function Chevereto\Legacy\G\starts_with;
use function Chevereto\Legacy\G\truncate;
use function Chevereto\Legacy\G\unlinkIfExists;
use function Chevereto\Legacy\G\url_to_relative;
use function Chevereto\Legacy\get_fileinfo;
use function Chevereto\Legacy\getFriendlyExif;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\hashFile;
use function Chevereto\Legacy\imageDecodeFirstFrame;
use function Chevereto\Legacy\imageManager;
use function Chevereto\Legacy\passwordHash;
use function Chevereto\Legacy\rich_text_sanitize;
use function Chevereto\Legacy\time_elapsed_string;
use function Chevereto\Vars\env;
use function Chevereto\Vars\session;
use function Chevereto\Vars\sessionVar;

class ImageService
{
    public const COLUMNS = [
        'images' => [
            'image_id',
            'image_name',
            'image_extension',
            'image_size',
            'image_width',
            'image_height',
            'image_date',
            'image_date_gmt',
            'image_title',
            'image_description',
            'image_nsfw',
            'image_user_id',
            'image_album_id',
            'image_uploader_ip',
            'image_storage_mode',
            'image_path',
            'image_storage_id',
            'image_checksum',
            'image_source_checksum',
            'image_original_filename',
            'image_original_exifdata',
            'image_views',
            'image_category_id',
            'image_chain',
            'image_thumb_size',
            'image_medium_size',
            'image_frame_size',
            'image_expiration_date_gmt',
            'image_likes',
            'image_is_animated',
            'image_is_approved',
            'image_is_360',
            'image_duration',
            'image_type',
        ],
        'users' => [
            'user_id',
            'user_name',
            'user_username',
            'user_date',
            'user_date_gmt',
            'user_email',
            'user_avatar_filename',
            'user_facebook_username',
            'user_twitter_username',
            'user_website',
            'user_background_filename',
            'user_bio',
            'user_timezone',
            'user_language',
            'user_status',
            'user_is_admin',
            'user_is_manager',
            'user_is_private',
            'user_palette_id',
            'user_newsletter_subscribe',
            'user_show_nsfw_listings',
            'user_image_count',
            'user_album_count',
            'user_image_keep_exif',
            'user_file_meta_tag_camera_model',
            'user_image_expiration',
            'user_registration_ip',
            'user_likes',
            'user_liked',
            'user_following',
            'user_followers',
            'user_content_views',
            // 'user_notifications_unread',
        ],
        'albums' => [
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
        ],
        'tags' => [
            'tag_id',
            'tag_name',
            'tag_description',
            'tag_user_id',
            'tag_date_gmt',
            'tag_files',
            'tag_views',
        ],
        'likes' => [
            'like_id',
            'like_date',
            'like_date_gmt',
            'like_user_id',
            'like_content_type',
            'like_content_id',
            'like_content_user_id',
            'like_ip',
        ],
        'storages' => [
            'storage_id',
            // 'storage_api_id',
            'storage_name',
            // 'storage_service',
            'storage_url',
            // 'storage_bucket',
            // 'storage_region',
            // 'storage_server',
            // 'storage_account_id',
            // 'storage_account_name',
            // 'storage_key',
            // 'storage_secret',
            // 'storage_is_https',
            'storage_is_active',
            'storage_capacity',
            // 'storage_space_used',
            'storage_type_chain',
            // 'storage_use_path_style_endpoint',
            // 'storage_deleted_at',
        ],
        'storage_apis' => [
            'storage_api_id',
            'storage_api_name',
            'storage_api_type',
        ],
    ];

    public const VIDEOS = ['mov', 'quicktime', 'mp4', 'webm'];

    public static array $table_chv_image = [
        'name',
        'extension',
        'album_id',
        'size',
        'width',
        'height',
        'date',
        'date_gmt',
        'nsfw',
        'user_id',
        'uploader_ip',
        'storage_mode',
        'storage_id',
        'checksum',
        'source_checksum',
        'original_filename',
        'original_exifdata',
        'category_id',
        'description',
        'chain',
        'thumb_size',
        'medium_size',
        'frame_size',
        'title',
        'expiration_date_gmt',
        'likes',
        'is_animated',
        'is_approved',
        'is_360',
        'duration',
        'type',
        'tags',
        'delete_hash',
    ];

    public static array $types = [
        1 => 'image',
        2 => 'video',
        3 => 'audio',
    ];

    public static array $chain_sizes = [
        'frame',    // 2^4
        'original', // 2^3
        'file',    // 2^2
        'medium',   // 2^1
        'thumb',    // 2^0
    ];

    protected static array $expirations = [
        ['minute', 5, 300],
        ['minute', 15, 900],
        ['minute', 30, 1800],
        ['hour', 1, 3600],
        ['hour', 3, 10800],
        ['hour', 6, 21600],
        ['hour', 12, 43200],
        ['day', 1, 86400],
        ['day', 2, 172800],
        ['day', 3, 259200],
        ['day', 4, 345600],
        ['day', 5, 432000],
        ['day', 6, 518400],
        ['week', 1, 604800],
        ['week', 2, 1209600],
        ['week', 3, 1814400],
        ['month', 1, 2630000],
        ['month', 2, 5260000],
        ['month', 3, 7890000],
        ['month', 4, 10520000],
        ['month', 5, 13150000],
        ['month', 6, 15780000],
        ['year', 1, 31536000],
    ];

    /**
     * Album privacy in effect for the image, considering forced private mode.
     */
    public static function getEffectivePrivacy(array $image): ?string
    {
        if (getSetting('website_privacy_mode') === 'private'
            && getSetting('website_content_privacy_mode') !== 'default'
        ) {
            return getSetting('website_content_privacy_mode');
        }

        return $image['album']['privacy'] ?? null;
    }

    /**
     * Determines whether the requester can view the image.
     *
     * @param array $image Image as returned by getById(pretty: true)
     * @param int $requesterId Requester user id, 0 for guests
     * @return ?ImageViewDenial Null when the image can be viewed
     */
    public static function getViewDenial(
        array $image,
        int $requesterId,
        bool $isContentManager,
    ): ?ImageViewDenial {
        $ownerId = $image['user']['id'] ?? null;
        $isOwner = $ownerId !== null
            && $requesterId !== 0
            && $ownerId == $requesterId;
        if (! (bool) env()['CHEVERETO_ENABLE_USERS']
            && ($ownerId ?? 'not-found') != getSetting('website_mode_personal_uid')
        ) {
            return ImageViewDenial::NotFound;
        }
        if (! $isContentManager && ! $image['is_approved']) {
            return ImageViewDenial::Forbidden;
        }
        if (! $isContentManager
            && ($image['user']['status'] ?? null) == 'banned'
        ) {
            return ImageViewDenial::NotFound;
        }
        $privacy = self::getEffectivePrivacy($image);
        if (getSetting('website_privacy_mode') == 'private'
            && $requesterId === 0
            && $privacy != 'private_but_link'
        ) {
            return ImageViewDenial::LoginRequired;
        }
        if ($isContentManager || $isOwner) {
            return null;
        }
        if ($privacy == 'password'
            && ! AlbumService::checkSessionPassword($image['album'])
        ) {
            return ImageViewDenial::PasswordRequired;
        }
        if (in_array($privacy, ['private', 'custom'], true)) {
            return ImageViewDenial::NotFound;
        }

        return null;
    }

    /**
     * Completes an image fetched with getById(pretty: true) and no requester,
     * once getViewDenial() allowed it: sums the view, sets the liked flag,
     * attaches the album slice and masks a private owner.
     *
     * @param array $image Image as returned by getById(pretty: true)
     */
    public static function present(
        array &$image,
        User $requester,
        bool $sumView = false,
        bool $includeAlbumSlice = false,
    ): void {
        $ownerId = isset($image['user']['id'])
            ? (int) $image['user']['id']
            : null;
        if ($sumView) {
            $db = DB::getInstance();
            $db->query(
                'UPDATE '
                . DB::getTable('images')
                . ' SET image_views = image_views + 1 WHERE image_id=:image_id'
            );
            $db->bind(':image_id', $image['id']);
            $db->exec();
            ++$image['views'];
            $image['views_label'] = _n('view', 'views', $image['views']);
            self::trackView($ownerId);
        }
        if ($requester->id > 0
            && version_compare(cheveretoVersionInstalled(), '3.7.0', '>=')
        ) {
            $db = DB::getInstance();
            $db->query(
                'SELECT 1 FROM '
                . DB::getTable('likes')
                . ' WHERE like_content_type = "image"'
                . ' AND like_content_id = :image_id'
                . ' AND like_user_id = :user_id LIMIT 1'
            );
            $db->bind(':image_id', $image['id']);
            $db->bind(':user_id', $requester->id);
            $image['liked'] = (bool) $db->fetchSingle();
        }
        if ($includeAlbumSlice) {
            self::attachAlbumSlice($image, $requester);
        }
        self::maskPrivateOwner($image, $requester);
    }

    public static function getById(
        int $id,
        bool $sumView = false,
        bool $pretty = false,
        ?User $requester = null,
        bool $includeAlbumSlice = false,
    ): array {
        $tables = DB::getTables();
        $joins = [
            'LEFT JOIN '
                . $tables['storages']
                . ' ON '
                . $tables['images']
                . '.image_storage_id = '
                . $tables['storages']
                . '.storage_id',
            'LEFT JOIN '
                . $tables['storage_apis']
                . ' ON '
                . $tables['storages']
                . '.storage_api_id = '
                . $tables['storage_apis']
                . '.storage_api_id',
            'LEFT JOIN '
                . $tables['users']
                . ' ON '
                . $tables['images']
                . '.image_user_id = '
                . $tables['users']
                . '.user_id',
            'LEFT JOIN '
                . $tables['albums']
                . ' ON '
                . $tables['images']
                . '.image_album_id = '
                . $tables['albums']
                . '.album_id',
        ];
        $storageApiColumns = self::COLUMNS['storage_apis'];
        $find = array_search('storage_api_id', $storageApiColumns);
        unset($storageApiColumns[$find]);
        $storageApiColumns[] = DB::getTable('storages') . '.' . 'storage_api_id';
        $columns = array_merge(
            self::COLUMNS['images'],
            ['image_delete_hash'],
            self::COLUMNS['storages'],
            $storageApiColumns,
            self::COLUMNS['users'],
            self::COLUMNS['albums']
        );
        $isLoggedRequester = ($requester?->id ?? 0) > 0;
        if ($isLoggedRequester) {
            if (version_compare(cheveretoVersionInstalled(), '3.7.0', '>=')) {
                $joins[] = 'LEFT JOIN '
                    . $tables['likes']
                    . ' ON '
                    . $tables['likes']
                    . '.like_content_type = "image" AND '
                    . $tables['images']
                    . '.image_id = '
                    . $tables['likes']
                    . '.like_content_id AND '
                    . $tables['likes']
                    . '.like_user_id = '
                    . $requester->id;
                $columns = array_merge($columns, self::COLUMNS['likes']);
            }
        }
        $columnsString = implode(', ', $columns);
        $query = "SELECT {$columnsString} FROM "
            . $tables['images']
            . "\n";

        $query .= implode("\n", $joins) . "\n";
        $query .= 'WHERE image_id=:image_id;' . "\n";
        if ($sumView) {
            $query .= 'UPDATE '
                . $tables['images']
                . ' SET image_views = image_views + 1 WHERE image_id=:image_id';
        }
        $db = DB::getInstance();
        $db->query($query);
        $db->bind(':image_id', $id);
        $image_db = $db->fetchSingle();
        if (empty($image_db)) {
            return [];
        }
        if ($sumView) {
            ++$image_db['image_views'];
            self::trackView($image_db['image_user_id']);
        }
        if ($isLoggedRequester) {
            $image_db['image_liked'] = (bool) $image_db['like_user_id'];
        }
        $image_tags = [];
        $image_tags_string = '';
        if (version_compare(cheveretoVersionInstalled(), '4.2.0', '>=')) {
            $tagsFilesTable = $tables['tags_files'];
            $tagsTable = $tables['tags'];
            $tagsSql = <<<SQL
            SELECT `tag_id` id, `tag_name` name, `tag_user_id` user_id
            FROM `{$tagsFilesTable}` tf
            JOIN `{$tagsTable}` t
                ON tf.tag_file_tag_id = t.tag_id
                AND tf.tag_file_file_id = :image_id;

            SQL;
            $db = DB::getInstance();
            $db->query($tagsSql);
            $db->bind(':image_id', $id);
            $image_tags = $db->fetchAll() ?: [];
            foreach ($image_tags as $k => $v) {
                $image_tags[$k] = array_merge($v, TagService::row($v['name']));
            }
            $image_tags_string = implode(', ', array_column($image_tags, 'name'));
        }
        $image_db['image_tags'] = $image_tags;
        $image_db['image_tags_string'] = $image_tags_string;
        $return = $image_db;
        $return = $pretty
            ? self::formatArray($return, fillAlbumCover: false)
            : $return;
        if (! isset($return['file_resource'])) {
            $return['file_resource'] = self::getSrcTargetSingle($image_db);
        }
        if ($pretty) {
            $return += [
                'liked' => null,
                'user' => null,
                'album' => null,
                'frame' => null,
                'medium' => null,
            ];
            if (isset($return['album'])) {
                $return['album']['cta_enable'] ??= null;
            }
        }
        if ($includeAlbumSlice) {
            self::attachAlbumSlice($return, $requester);
        }
        $exifKey = $pretty ? 'original_exifdata' : 'image_original_exifdata';
        $exif = getFriendlyExif($return[$exifKey] ?? null);
        $return[$exifKey] = $exif === null
            ? null
            : json_decode(json_encode($exif), true);
        if ($pretty && $requester !== null) {
            self::maskPrivateOwner($return, $requester);
        }

        return $return;
    }

    public static function getMultiple(array $ids, bool $pretty = false): array
    {
        if ($ids === []) {
            throw new Exception('Null $ids provided in Image::get_multiple', 600);
        }
        $tables = DB::getTables();
        $columns = array_merge(
            self::COLUMNS['images'],
            self::COLUMNS['users'],
            self::COLUMNS['albums']
        );
        $columnsString = implode(', ', $columns);
        $query = "SELECT {$columnsString} FROM "
            . $tables['images']
            . "\n";
        $joins = [
            'LEFT JOIN ' . $tables['users'] . ' ON ' . $tables['images'] . '.image_user_id = ' . $tables['users'] . '.user_id',
            'LEFT JOIN ' . $tables['albums'] . ' ON ' . $tables['images'] . '.image_album_id = ' . $tables['albums'] . '.album_id',
        ];
        $query .= implode("\n", $joins) . "\n";
        $query .= 'WHERE image_id IN (' . implode(',', $ids) . ')' . "\n";
        $db = DB::getInstance();
        $db->query($query);
        $images_db = $db->fetchAll();
        if (! empty($images_db)) {
            foreach ($images_db as $k => $v) {
                $images_db[$k] = array_merge($v, self::getSrcTargetSingle($v, true)); // todo
            }
        }
        if ($pretty) {
            $return = [];
            foreach ($images_db as $k => $v) {
                $return[] = self::formatArray($v);
            }

            return $return;
        }

        return $images_db;
    }

    public static function getAlbumSlice(
        int $image_id,
        ?int $album_id = null,
        int $padding = 2,
        ?User $requester = null,
        bool $safe = false,
    ): array {
        if (! isset($album_id)) {
            $tables = DB::getTables();
            $db = DB::getInstance();
            $db->query('SELECT image_album_id FROM ' . $tables['images'] . ' WHERE image_id=:image_id');
            $db->bind(':image_id', $image_id);
            $image_album_db = $db->fetchSingle();
            $album_id = $image_album_db['image_album_id'];
            if (! isset($album_id)) {
                return [];
            }
        }

        return self::getSlice($image_id, "image_album_id={$album_id}", $padding, $requester, $safe);
    }

    public static function getSrcTargetSingle(array $fileArray, bool $prefix = true): array
    {
        $prefix = $prefix ? 'image_' : null;
        $folder = CHV_PATH_IMAGES;
        $pretty = ! isset($fileArray['image_id']);
        $mode = $fileArray[$prefix . 'storage_mode'];
        $chain_mask = str_split(
            (string) str_pad(
                decbin((int) ($fileArray[$pretty ? 'chain' : 'image_chain'])),
                5,
                '0',
                STR_PAD_LEFT
            )
        );
        $chain_to_suffix = [
            'frame' => '.fr.',
            'original' => '.or.',
            'file' => '.',
            'thumb' => '.th.',
            'medium' => '.md.',
        ];
        if ($pretty) {
            $type = isset($fileArray['storage']['id']) ? 'url' : 'path';
        } else {
            $type = isset($fileArray['storage_id']) ? 'url' : 'path';
        }
        if ($type === 'url') {
            $folder = add_ending_slash($pretty ? $fileArray['storage']['url'] : $fileArray['storage_url']);
        }
        switch ($mode) {
            case 'datefolder':
                $datetime = $fileArray[$prefix . 'date'];
                $datefolder = preg_replace('/(.*)(\s.*)/', '$1', str_replace('-', '/', $datetime));
                $folder .= add_ending_slash($datefolder); // Y/m/d/

                break;
            case 'old':
                $folder .= 'old/';

                break;
            case 'direct':
                // use direct $folder
                break;
            case 'path':
                $folder = add_ending_slash($fileArray['path']);

                break;
        }
        $targets = [
            'type' => $type,
            'chain' => array_combine(
                static::$chain_sizes,
                array_fill(0, count(static::$chain_sizes), null)
            ),
        ];
        foreach ($chain_mask as $k => $v) {
            if (! (bool) $v) {
                unset($targets['chain'][self::$chain_sizes[$k]]);
            }
        }
        foreach (array_keys($targets['chain']) as $k) {
            $extension = $fileArray[$prefix . 'extension'];
            if ($k !== 'file'
                && in_array($extension, self::VIDEOS, true)
            ) {
                $extension = 'jpeg';
            }
            $targets['chain'][$k] = $folder
                . $fileArray[$prefix . 'name']
                . $chain_to_suffix[$k]
                . $extension;
        }

        return $targets;
    }

    public static function getUrlViewer(string $type, string $id_encoded, string $title = ''): string
    {
        $seo = seoUrlfy($title);
        $url = $seo === ''
            ? $id_encoded
            : ($seo . '.' . $id_encoded);

        return get_public_url(
            (getSetting('root_route') === 'image'
                ? ''
                : getSetting('route_' . $type) . '/')
            . $url,
        );
    }

    public static function getDeleteUrl(string $type, string $idEncoded, string $password): string
    {
        return self::getUrlViewer($type, $idEncoded)
            . '/delete/'
            . $password;
    }

    public static function getAvailableExpirations(): array
    {
        static $cache;

        if (isset($cache)) {
            return $cache;
        }
        $string = _s('After %n %t');
        _n('minute', 'minutes', 1);
        _n('hour', 'hours', 1);
        _n('day', 'days', 1);
        _n('week', 'weeks', 1);
        _n('month', 'months', 1);
        _n('year', 'years', 1);
        $return = [
            '' => _s("Don't auto delete"),
        ];
        $table = self::$expirations;
        foreach ($table as $expire) {
            $unit = $expire[0];
            $interval_spec = self::getPastTimeSpec($unit, $expire[1]);
            $return[$interval_spec] = strtr($string, [
                '%n' => $expire[1],
                '%t' => _n($unit, $unit . 's', $expire[1]),
            ]);
        }

        return $cache = $return;
    }

    public static function watermarkTempFile(): string
    {
        return
            sys_get_temp_dir()
            . '/chv'
            . env()['CHEVERETO_TENANT']
            . '_image_'
            . basename((string) getSetting('watermark_image'));
    }

    public static function watermarkFromDb(): string
    {
        $assetsDb = DB::get('assets', [
            'key' => 'watermark_image',
        ], 'AND', [], 1);
        if ($assetsDb === false) {
            return PATH_PUBLIC_CONTENT_IMAGES_SYSTEM . getSetting('watermark_image');
        }
        $file = static::watermarkTempFile();
        if (file_exists($file)
            && hashFile($file) !== $assetsDb['asset_checksum']
            && ! starts_with('default/', getSetting('watermark_image'))
        ) {
            unlinkIfExists($file);
        }
        if (! file_exists($file)) {
            $fh = fopen($file, 'w');
            $st = $fh && fwrite($fh, $assetsDb['asset_blob']) !== false;
            fclose($fh);
            if (! $st) {
                throw new LogicException(
                    message(_s("Can't open %s for writing", $file)),
                    600
                );
            }
        }
        if (! is_readable($file)) {
            throw new Exception("Can't read watermark file at " . $file, 600);
        }

        return $file;
    }

    public static function watermark(string $image_path, array $options = []): bool
    {
        $options = array_merge([
            'ratio' => getSetting('watermark_percentage') / 100,
            'position' => explode(' ', getSetting('watermark_position')),
            'file' => self::watermarkFromDb(),
        ], $options);
        $image = imageDecodeFirstFrame($image_path);
        $options['ratio'] = min(1, (is_numeric($options['ratio']) ? max(0.01, $options['ratio']) : 0.01));
        if (! in_array($options['position'][0] ?? null, ['left', 'center', 'right'], true)) {
            $options['position'][0] = 'right';
        }
        if (! in_array($options['position'][1] ?? null, ['top', 'center', 'bottom'], true)) {
            $options['position'][1] = 'bottom';
        }
        $watermarkPos = [];
        if ($options['position'][1] !== 'center') {
            $watermarkPos[] = $options['position'][1];
        }
        if ($options['position'][0] !== 'center') {
            $watermarkPos[] = $options['position'][0];
        }
        $watermark = imageManager()->decode($options['file']);
        $watermark_area = $image->width() * $image->height() * $options['ratio'];
        $watermark_image_ratio = $watermark->width() / $watermark->height();
        $watermark_new_height = round(sqrt($watermark_area / $watermark_image_ratio), 0);
        if ($watermark_new_height > $image->height()) {
            $watermark_new_height = $image->height();
        }
        if (getSetting('watermark_margin')
            && $options['position'][1] !== 'center'
            && $watermark_new_height + getSetting('watermark_margin') > $image->height()
        ) {
            $watermark_new_height -= $watermark_new_height + 2 * getSetting('watermark_margin') - $image->height();
        }
        $watermark_new_width = round($watermark_image_ratio * $watermark_new_height, 0);
        if ($watermark_new_width > $image->width()) {
            $watermark_new_width = $image->width();
        }
        if (getSetting('watermark_margin')
            && $options['position'][0] !== 'center'
        && $watermark_new_width + getSetting('watermark_margin') > $image->width()
        ) {
            $watermark_new_width -= $watermark_new_width + 2 * getSetting('watermark_margin') - $image->width();
            $watermark_new_height = $watermark_new_width / $watermark_image_ratio;
        }
        if ($watermark_new_width !== $watermark->width()) {
            $watermark->scaleDown(width: (int) $watermark_new_width);
        }
        $image
            ->insert(
                image: $watermark,
                x: (int) getSetting('watermark_margin'),
                y: (int) getSetting('watermark_margin'),
                alignment: $watermarkPos === []
                    ? 'center'
                    : implode('-', $watermarkPos),
                transparency: getSetting('watermark_opacity') / 100,
            )
            ->save($image_path, quality: 90);

        return true;
    }

    /**
     * @param int $storage_id Storage ID, use zero for asset storage, null for local storage (legacy old)
     */
    public static function upload(
        array|string $source,
        string $destination,
        string|null $filename = null,
        array $options = [],
        int|null $storage_id = null,
        bool $guestSessionHandle = true,
        ?string $checksum = null,
        bool $isFiles = true,
    ): array {
        if ((! (bool) env()['CHEVERETO_ENABLE_LOCAL_STORAGE'])) {
            if ($storage_id === null) {
                throw new LogicException('Local storage API is forbidden', 900);
            }
        }
        $default_options = Upload::getDefaultOptions();
        $options = array_merge($default_options, $options);
        if ($filename != null && ! $options['filenaming']) {
            $options['filenaming'] = 'original';
        }
        $upload = new Upload();
        $upload->setIsFiles($isFiles);
        $upload->setSource($source);
        $upload->setDestination($destination);
        $upload->setOptions($options);
        if ($storage_id != null) {
            $upload->setStorageId($storage_id);
        }
        if ($filename != null) {
            $upload->setFilename($filename);
        }
        if ($guestSessionHandle === false) {
            $upload->detectFlood = false;
        }
        if ($checksum != null) {
            $upload->setChecksum($checksum);
        }
        $upload->exec();

        return [
            'uploaded' => $upload->uploaded(),
            'source' => $upload->source(),
        ];
    }

    public static function isDuplicatedChunkUpload(string $checksum, string $timePeriod = 'P1D'): bool
    {
        $db = DB::getInstance();
        $tableUploads = DB::getTable('uploads');
        $db->query(
            <<<SQL
            SELECT 1 FROM `{$tableUploads}`
            WHERE upload_checksum=:checksum
                AND upload_uploader_ip=:ip
                AND upload_date_gmt > :date_gmt;
            SQL
        );
        $db->bind(':checksum', $checksum);
        $db->bind(':ip', get_client_ip());
        $db->bind(':date_gmt', datetime_sub(datetimegmt(), $timePeriod));
        $db->exec();

        return (bool) $db->fetchColumn();
    }

    // Mostly for people uploading two times the same image to test or just bug you
    // $mixed => $_FILES or checksum string
    public static function isDuplicatedUpload(array|string $source, string $timePeriod = 'P1D'): bool
    {
        if (is_string($source)) {
            $checksum = $source;
        } else {
            if ($source['tmp_name'] ?? false) {
                $filename = $source['tmp_name'];
                if (stream_resolve_include_path($filename) === false) {
                    throw new Exception("Concurrency: {$filename} is gone", 666);
                }
            }
            $checksum = $source['checksum']
                ?? hashFile($filename);
        }
        if ($checksum === false) {
            throw new Exception('Unable to process checksum', 600);
        }
        $db = DB::getInstance();
        $tableImages = DB::getTable('images');
        $db->query(
            <<<SQL
            SELECT 1 FROM `{$tableImages}`
            WHERE (image_checksum=:checksum OR image_source_checksum=:checksum)
                AND image_uploader_ip=:ip
                AND image_date_gmt > :date_gmt;
            SQL
        );
        $db->bind(':checksum', $checksum);
        $db->bind(':ip', get_client_ip());
        $db->bind(':date_gmt', datetime_sub(datetimegmt(), $timePeriod));
        $db->exec();

        return (bool) $db->fetchColumn();
    }

    public static function validateParamsUploadToWebsite(array &$params = [], array $user = [], bool $guestSessionHandle = true): void
    {
        // Validate user_id existence
        // Validate category_id existence
        // params:
        // {"type":"chunked","privacy":"","timestamp":"1744383904543","expiration":"","category_id":"","nsfw":"0","album_id":"","tags":"","mimetype":"image\/jpeg","source":"Sony HV-30 DSC00271.JPG","size":"23122540"}
        $params['use_file_date'] = $params['use_file_date'] ?? false;
        nullify_string($params['album_id']);
        if (! isset($params['album_id'])) {
            return;
        }
        if ($user === [] && $guestSessionHandle) {
            $params['album_id'] = null;

            return;
        }
        $album = AlbumService::getById((int) $params['album_id']);
        if ($album === [] || ($album['user']['id'] ?? null) !== ($user['id'] ?? null)) {
            $params['album_id'] = null;
        }
    }

    /**
     * Uploads an image to the Chevereto website.
     *
     * Handles the entire image upload process including storage selection,
     * file validation, image processing, watermarking, and database insertion.
     *
     * @param string $type The type of upload: 'chunked', 'file', or 'url'
     * @param array|string $source Either an array with file data or a URL string to fetch
     * @param array $user User array data, empty for guest uploads
     * @param array $params Upload parameters that may include:
     *        - album_id: ID of target album
     *        - title: Image title
     *        - description: Image description
     *        - category_id: Image category ID
     *        - nsfw: NSFW flag (0 or 1)
     *        - expiration: Expiration time (seconds)
     *        - expiration_date_gmt: Direct expiration date in UTC format
     *        - width: Target width for resizing
     *        - height: Target height for resizing
     *        - use_file_date: Use file's EXIF date instead of current date
     *        - privacy: public, password, private, private_but_link
     *        - mimetype: Force specific mimetype for the upload
     *        - tags: Comma-separated tags
     *        - timestamp: Upload timestamp
     * @param bool $guestSessionHandle Whether to handle guest session tracking
     * @param string|null $ip Override for uploader IP address
     * @param bool $isFiles Whether the source is expected to be a file upload (default true)
     * @return array Array containing [inserted_id, delete_password]
     * @throws Exception For various error conditions including duplicates, storage issues, moderation rejection
     */
    public static function uploadToWebsite(
        string $type,
        array|string $source,
        array $user = [],
        array $params = [],
        bool $guestSessionHandle = true,
        string|null $ip = null,
        bool $isFiles = true
    ): array {
        self::validateParamsUploadToWebsite($params, $user, $guestSessionHandle);
        $dateFolder = '';
        if (! in_array($type, ['chunked', 'file', 'url'], true)) {
            throw new Exception('Invalid upload type', 400);
        }
        if ($type !== 'file' && ! is_string($source)) {
            throw new Exception('Invalid source for upload', 400);
        }
        if ($type === 'file'
            && $isFiles
            && (! is_array($source)
            || ! is_uploaded_file($source['tmp_name']))
        ) {
            throw new Exception('Invalid source for file upload', 400);
        }

        try {
            $storage_mode = getSetting('upload_storage_mode');
            $uploadPath = '';
            switch ($storage_mode) {
                case 'direct':
                    $uploadPath = CHV_PATH_IMAGES;

                    break;
                case 'datefolder':
                    $stockDate = datetime();
                    $stockDateGmt = datetimegmt();
                    if (is_array($source) && $params['use_file_date'] && $source['type'] === 'image/jpeg') {
                        try {
                            $exifSource = \exif_read_data($source['tmp_name']);
                        } catch (Throwable) {
                        }
                        if (isset($exifSource['DateTime'])) {
                            $stockDateGmt = date_create_from_format('Y:m:d H:i:s', $exifSource['DateTime'], new DateTimeZone('UTC'));
                            $stockDateGmt = $stockDateGmt->format('Y-m-d H:i:s');
                            $stockDate = datetimegmt_convert_tz($stockDateGmt, getSetting('default_timezone'));
                        }
                    }
                    $datefolder_stock = [
                        'date' => $stockDate,
                        'date_gmt' => $stockDateGmt,
                    ];
                    $dateFolder = date('Y/m/d/', strtotime($datefolder_stock['date']));
                    $uploadPath = CHV_PATH_IMAGES . $dateFolder;

                    break;
            }
            if (is_string($source)) {
                if ($type === 'chunked') {
                    if (! preg_match('/^CHUNKED_([^_]+)_([a-zA-Z0-9]{64})_([a-zA-Z0-9]{64})$/', $source, $matches)) {
                        throw new Exception('Invalid source for chunked upload', 400);
                    }
                    [$tempName, $uploadParams] = Uploads::join(
                        uploadPath: $uploadPath,
                        uploadId: decodeID($matches[1]),
                        token: $matches[2],
                        hash: $matches[3],
                    );
                    $source = $uploadParams['source'];
                } else {
                    if (! getSetting('enable_uploads_url')) {
                        throw new Exception(
                            message('URL uploading is disabled'),
                            403
                        );
                    }
                    $tempName = Upload::getTempNam($uploadPath);
                    fetch_url(
                        $source,
                        $tempName,
                        (new UrlValidate($source))->getCurlOptions()
                    );
                }
                $mimetype = get_mimetype($tempName);
                $source = [
                    'name' => basename($source),
                    'type' => $mimetype,
                    'tmp_name' => $tempName,
                    'error' => 'UPLOAD_ERR_OK',
                    'size' => filesize($tempName),
                ];
            }
            if ($user !== []
                && getSetting('upload_max_filesize_mb_bak') !== null
                && getSetting('upload_max_filesize_mb') == getSetting('upload_max_filesize_mb_guest')
            ) {
                Settings::setValue('upload_max_filesize_mb', getSetting('upload_max_filesize_mb_bak'));
            }
            $do_dupe_check = ! getSetting('enable_duplicate_uploads') && ! ($user['is_admin'] ?? false);
            $source['checksum'] = hashFile($source['tmp_name']);
            if ($do_dupe_check && self::isDuplicatedUpload($source)) {
                throw new Exception(_s('Duplicated upload'), 101);
            }
            $storage_id = null;
            $upload_types = [
                'image' => 1,
                'video' => 2,
                // 'audio' => 4,
                // 'document' => 8,
                // 'other' => 16,
            ];
            // @deprecate $params['mimetype']
            $mimetype = strtok($params['mimetype'] ?? 'image', '/');
            $type_chain = $upload_types[$mimetype] ?? 1;
            $get_active_storages = StorageService::get([
                'is_active' => 1,
                'type_chain' => $type_chain,
            ]);
            $enabled_storage_apis = array_keys(StorageApis::getEnabled());
            foreach ($get_active_storages as $i => $get_active_storage) {
                if (! in_array($get_active_storage['api_id'], $enabled_storage_apis, true)) {
                    unset($get_active_storages[$i]);
                }
            }
            if ($get_active_storages !== []) {
                if (count($get_active_storages) > 1) {
                    $last_used_storage = fetchVariable('last_used_storage')->nullInt();
                } else {
                    $last_used_storage = null;
                    $storage_id = (int) $get_active_storages[0]['id'];
                }
                $last_used_storage_is_active = false;
                $active_storages = [];
                foreach ($get_active_storages as $i => $get_active_storage) {
                    $pointer = (int) $get_active_storage['id'];
                    $active_storages[$pointer] = $get_active_storage;
                    if ($pointer === $last_used_storage) {
                        $last_used_storage_is_active = true;
                    }
                }
                if (! $last_used_storage_is_active) {
                    $storage_id = $get_active_storages[0]['id'];
                } else {
                    unset($active_storages[$last_used_storage]);
                    $storage_keys = array_keys($active_storages);
                    shuffle($storage_keys);
                    $storage_id = $storage_keys[0];
                }
                $storage = $active_storages[$storage_id];
            }
            if ($storage_id === null && (! (bool) env()['CHEVERETO_ENABLE_LOCAL_STORAGE'])) {
                throw new LogicException('No storage available', 900);
            }
            $fileNaming = getSetting('upload_filenaming');
            if ($fileNaming !== 'id'
                && in_array($params['privacy'] ?? '', ['password', 'private', 'private_but_link'], true)
            ) {
                $fileNaming = 'random';
            }
            $upload_options = [
                'max_size' => get_bytes(getSetting('upload_max_filesize_mb') . ' MB'),
                'exif' => (getSetting('upload_image_exif_user_setting') && $user !== [])
                    ? $user['image_keep_exif']
                    : getSetting('upload_image_exif'),
            ];
            if ($fileNaming === 'id') {
                try {
                    $dummy = [
                        'name' => '',
                        'extension' => '',
                        'size' => 0,
                        'width' => 0,
                        'height' => 0,
                        'date' => '0000-01-01 00:00:00',
                        'date_gmt' => '0000-01-01 00:00:00',
                        'nsfw' => 0,
                        'uploader_ip' => '',
                        'checksum' => '',
                        'original_filename' => '',
                        'chain' => 0,
                        'thumb_size' => 0,
                        'medium_size' => 0,
                        'frame_size' => 0,
                        'duration' => 0,
                    ];
                    $dummy_insert = DB::insert('images', $dummy);
                    DB::delete('images', [
                        'id' => $dummy_insert,
                    ]);
                    $target_id = $dummy_insert;
                } catch (Throwable) {
                    $fileNaming = 'original';
                }
            }
            $upload_options['filenaming'] = $fileNaming;
            $upload_options['allowed_formats'] = self::getEnabledImageExtensions();
            $image_upload = self::upload(
                $source,
                $uploadPath,
                ($fileNaming === 'id' && isset($target_id))
                    ? encodeID((int) $target_id)
                    : null,
                $upload_options,
                $storage_id,
                $guestSessionHandle,
                isFiles: false,
            ); // slow: 6s
            $chain_mask = [0, 0, 1, 0, 1]; // frame, original, image, medium, thumb
            // if ($do_dupe_check && self::isDuplicatedUpload($image_upload['uploaded']['fileinfo']['checksum'])) {
            //     throw new Exception(_s('Duplicated upload'), 102);
            // }
            $image_ratio = $image_upload['uploaded']['fileinfo']['ratio'];
            $must_resize = false;
            $image_max_size_cfg = [
                'width' => Settings::get('upload_max_image_width') ?: $image_upload['uploaded']['fileinfo']['width'],
                'height' => Settings::get('upload_max_image_height') ?: $image_upload['uploaded']['fileinfo']['height'],
            ];
            if ($image_max_size_cfg['width'] < $image_upload['uploaded']['fileinfo']['width']
                || $image_max_size_cfg['height'] < $image_upload['uploaded']['fileinfo']['height']
            ) {
                $image_max = $image_max_size_cfg;
                $image_max['width'] = (int) round($image_max_size_cfg['height'] * $image_ratio);
                $image_max['height'] = (int) round($image_max_size_cfg['width'] / $image_ratio);
                if ($image_max['height'] > $image_max_size_cfg['height']) {
                    $image_max['height'] = $image_max_size_cfg['height'];
                    $image_max['width'] = (int) round($image_max['height'] * $image_ratio);
                }
                if ($image_max['width'] > $image_max_size_cfg['width']) {
                    $image_max['width'] = $image_max_size_cfg['width'];
                    $image_max['height'] = (int) round($image_max['width'] / $image_ratio);
                }
                if ($image_max !== [
                    'width' => $image_upload['uploaded']['fileinfo']['width'],
                    'height' => $image_max_size_cfg['height'],
                ]) { // loose just in case..
                    $must_resize = true;
                    $params['width'] = $image_max['width'];
                    $params['height'] = $image_max['height'];
                }
            }
            foreach (['width', 'height'] as $k) {
                if (! isset($params[$k]) || ! is_numeric($params[$k])) {
                    continue;
                }
                if ($params[$k] != $image_upload['uploaded']['fileinfo'][$k]) {
                    $must_resize = true;
                }
            }
            $is_360 = (bool) $image_upload['uploaded']['fileinfo']['is_360'];
            if (is_animated_image($image_upload['uploaded']['file'])) {
                $must_resize = false;
            }
            $resizeSourceImage = $image_upload['uploaded']['file'];
            $uploadDir = dirname($resizeSourceImage);
            $chainExtension = $image_upload['uploaded']['extension'];
            $is_video = $image_upload['source']['type'] === 'video';
            if ($is_video) {
                $must_resize = false;
                $chainExtension = 'jpeg';
                $frameImage = $uploadDir
                    . '/'
                    . $image_upload['uploaded']['name']
                    . '.fr.'
                    . $chainExtension;
                rename($image_upload['uploaded']['frame'], $frameImage);
                chmod($frameImage, 0644);
                $resizeSourceImage = $frameImage;
                $chain_mask[0] = 1;
            }
            if ($must_resize) {
                $sourceChecksum = $image_upload['uploaded']['fileinfo']['checksum'];
                if ($do_dupe_check && self::isDuplicatedUpload($sourceChecksum)) {
                    throw new Exception(_s('Duplicated upload'), 103);
                }
                $image_ratio = $image_upload['uploaded']['fileinfo']['ratio'];
                if (isset($params['width'], $params['height'])) {
                    $image_resize_options = [
                        'width' => $params['width'],
                        'height' => $params['height'],
                    ];
                } else {
                    $image_resize_options = [
                        'width' => $params['width'],
                    ];
                }
                $image_resize_options['extension'] = $image_upload['uploaded']['extension'];
                $image_resize_options['chmod'] = 0644;
                $image_upload['uploaded'] = self::resize(
                    source: $resizeSourceImage,
                    destination: dirname($resizeSourceImage),
                    filename: null,
                    options: $image_resize_options
                );
                $image_upload['uploaded']['fileinfo']['is_360'] = $is_360;
            }
            $image_thumb_options = [
                'forced' => true,
                'over_resize' => true,
                'fitted' => true,
                'width' => getSetting('upload_thumb_width'),
                'height' => getSetting('upload_thumb_height'),
                'extension' => $chainExtension,
                'chmod' => 0644,
            ];
            $medium_size = getSetting('upload_medium_size');
            $medium_fixed_dimension = getSetting('upload_medium_fixed_dimension');
            $is_animated_image = is_animated_image($image_upload['uploaded']['file']);
            $image_thumb = self::resize(
                source: $resizeSourceImage,
                destination: $uploadDir,
                filename: $image_upload['uploaded']['name'] . '.th',
                options: $image_thumb_options
            );
            $originalChecksum = $image_upload['source']['fileinfo']['checksum'];
            $watermark_enable = getSetting('watermark_enable');
            if ($watermark_enable) {
                $watermark_user = $user !== []
                    ? ($user['is_admin'] ? 'admin' : 'user')
                    : 'guest';
                $watermark_enable = getSetting('watermark_enable_' . $watermark_user);
            }
            $watermark_gif = (bool) getSetting('watermark_enable_file_gif');
            $apply_watermark = $watermark_enable;
            if ($is_video || $is_animated_image || $is_360) {
                $apply_watermark = false;
            }
            if ($apply_watermark) {
                foreach (['width', 'height'] as $k) {
                    $min_value = getSetting('watermark_target_min_' . $k);
                    if ($min_value == 0) { // Skip on zero
                        continue;
                    }
                    if ($image_upload['uploaded']['fileinfo'][$k] < $min_value) {
                        $apply_watermark = false;

                        break;
                    }
                }
                if ($apply_watermark
                    && $image_upload['uploaded']['fileinfo']['extension'] === 'gif'
                    && ! $watermark_gif
                ) {
                    $apply_watermark = false;
                }
            }
            if ($apply_watermark && self::watermark($resizeSourceImage)) {
                $image_upload['uploaded']['fileinfo'] = get_image_fileinfo($resizeSourceImage);
                $image_upload['uploaded']['fileinfo']['checksum'] = $originalChecksum;
            }
            if ($image_upload['uploaded']['fileinfo'][$medium_fixed_dimension] > $medium_size
                || $is_animated_image
            ) {
                $image_medium_options = [
                    'chmod' => 0644,
                ];
                $image_medium_options[$medium_fixed_dimension] = $medium_size;
                if ($is_animated_image) {
                    $image_medium_options['forced'] = true;
                    $image_medium_options[$medium_fixed_dimension] = min(
                        $image_medium_options[$medium_fixed_dimension],
                        $image_upload['uploaded']['fileinfo'][$medium_fixed_dimension]
                    );
                }
                $image_medium_options['extension'] = $chainExtension;
                $image_medium = self::resize(
                    source: $resizeSourceImage,
                    destination: $uploadDir,
                    filename: $image_upload['uploaded']['name'] . '.md',
                    options: $image_medium_options
                );
                $chain_mask[3] = 1;
            }
            $chain_value = bindec((string) implode('', $chain_mask));
            $disk_space_needed = $image_upload['uploaded']['fileinfo']['size'];
            if (isset($image_thumb['fileinfo']['size'])) {
                $disk_space_needed += $image_thumb['fileinfo']['size'];
            }
            if (isset($image_medium['fileinfo']['size'])) {
                $disk_space_needed += $image_medium['fileinfo']['size'];
            }
            if (isset($storage_id)
                && ! empty($storage['capacity'])
                && $disk_space_needed > ($storage['capacity'] - $storage['space_used'])
            ) {
                if (isset($active_storages) && $active_storages !== []) {
                    $capable_storages = [];
                    foreach ($active_storages as $k => $v) {
                        if ($v['id'] == $storage_id || $disk_space_needed > ($v['capacity'] - $v['space_used'])) {
                            continue;
                        }
                        $capable_storages[] = $v['id'];
                    }
                    if (count($capable_storages) === 0) {
                        throw new Exception(
                            _s('No space left on storage'),
                            104
                        );
                    }
                    $storage_id = (int) $capable_storages[0];
                    $storage = $active_storages[$storage_id];
                }
            }
            $deletePassword = randomString(48);
            $deleteHash = passwordHash($deletePassword);
            $image_insert_values = [
                'storage_mode' => $storage_mode,
                'storage_id' => $storage_id ?? null,
                'user_id' => $user['id'] ?? null,
                'album_id' => $params['album_id'] ?? null,
                'nsfw' => $params['nsfw'] ?? null,
                'category_id' => $params['category_id'] ?? null,
                'title' => $params['title'] ?? null,
                'tags' => $params['tags'] ?? null,
                'description' => $params['description'] ?? null,
                'chain' => $chain_value,
                'thumb_size' => $image_thumb['fileinfo']['size'] ?? 0,
                'medium_size' => $image_medium['fileinfo']['size'] ?? 0,
                'frame_size' => $image_upload['uploaded']['frameinfo']['size'] ?? 0,
                'is_animated' => $is_animated_image,
                'source_checksum' => $sourceChecksum ?? null,
                'is_360' => $is_360,
                'duration' => $image_upload['uploaded']['fileinfo']['duration'] ?? 0,
                'delete_hash' => $deleteHash,
            ];
            if (isset($datefolder_stock)) {
                foreach ($datefolder_stock as $k => $v) {
                    $image_insert_values[$k] = $v;
                }
            }
            if (getSetting('enable_expirable_uploads')) {
                if ($user === [] && getSetting('auto_delete_guest_uploads') !== null) {
                    $params['expiration'] = getSetting('auto_delete_guest_uploads');
                }
                if (! isset($params['expiration']) && isset($user['image_expiration'])) {
                    $params['expiration'] = $user['image_expiration'];
                }
                $min_expiration_time = (int) static::$expirations[0][2];
                $max_expiration_time = (int) end(static::$expirations)[2];

                try {
                    if (! empty($params['expiration'])) {
                        $handle = $params['expiration'];
                        if (is_numeric($handle)) {
                            $handle = (int) $handle;
                        } elseif (array_key_exists($params['expiration'], self::getAvailableExpirations())) {
                            $handle = strtoupper($params['expiration']);
                        } else {
                            try {
                                $handle = dateinterval_to_seconds((string) $params['expiration']);
                            } catch (Exception) {
                                $handle = 0;
                            }
                        }
                        if (is_int($handle)) {
                            if ($handle > $max_expiration_time) {
                                $handle = $max_expiration_time;
                            }
                            if ($handle < $min_expiration_time) {
                                $handle = $min_expiration_time;
                            }
                            $handle = 'PT' . $handle . 'S';
                        }
                        $params['expiration_date_gmt'] = datetime_add(datetimegmt(), $handle);
                    }
                    if (! empty($params['expiration_date_gmt'])) {
                        $expirable_diff = datetime_diff(datetimegmt(), $params['expiration_date_gmt'], 'm');
                        $image_insert_values['expiration_date_gmt'] = $expirable_diff < 5
                            ? datetime_modify(datetimegmt(), '+5 minutes')
                            : $params['expiration_date_gmt'];
                    }
                } catch (Exception) {
                } // Silence
            }
            if (isset($storage_id, $storage)) {
                $toStorage = [];
                foreach (self::$chain_sizes as $k => $v) {
                    if (! (bool) $chain_mask[$k]) {
                        continue;
                    }
                    switch ($v) {
                        case 'file':
                            $prop = $image_upload['uploaded'];

                            break;
                        case 'frame':
                            /** @var string $frameImage */
                            $prop = [
                                'file' => $frameImage, // @phpstan-ignore-line
                                'filename' => basename($frameImage), // @phpstan-ignore-line
                                'fileinfo' => $image_upload['uploaded']['frameinfo'],
                            ];

                            break;
                        default:
                            $prop = ${"image_{$v}"};

                            break;
                    }
                    $toStorage[$v] = [
                        'file' => $prop['file'],
                        'filename' => $prop['filename'],
                        'mime' => $prop['fileinfo']['mime'],
                    ];
                }
                StorageService::uploadFiles($toStorage, $storage, [
                    'keyprefix' => $storage_mode === 'datefolder'
                        ? $dateFolder
                        : null,
                ]);
            }
            $image_title = $params['title']
                ?? preg_replace('/[-_\s]+/', ' ', trim($image_upload['source']['name']));
            /** @var ?Exif */
            $exifRead = $image_upload['source']['image_exif'];
            if ($exifRead instanceof Exif) {
                if (! array_key_exists('title', $params)) {
                    $exifTitle = $exifRead->getTitle();
                    if ($exifTitle !== false) {
                        $title_from_exif = trim($exifTitle);
                        $title_from_exif = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $title_from_exif);
                        if ($title_from_exif !== '') {
                            $image_title = $title_from_exif;
                        }
                    }
                }
                if (! array_key_exists('description', $params)) {
                    $description_from_exif = null;
                    if ($exifRead->getDescription() !== false) {
                        $description_from_exif = trim($exifRead->getDescription());
                    }
                    if ($description_from_exif !== null) {
                        $description_from_exif = preg_replace('/[\x00-\x1F\x80-\xFF]/', '', $description_from_exif);
                        $image_insert_values['description'] = $description_from_exif;
                    }
                }
            }
            $image_insert_values['title'] = $image_title;
            if ($fileNaming === 'id' && isset($target_id)) { // Insert as a reserved ID
                $image_insert_values['id'] = $target_id;
            }
            $image_insert_values['title'] = mb_substr($image_insert_values['title'] ?? '', 0, 100, 'UTF-8');
            // album_id ownership already validated by validateParamsUploadToWebsite()
            if (isset($image_insert_values['album_id'])) {
                $album = AlbumService::getById((int) $image_insert_values['album_id']);
            }
            if (isset($ip)) {
                $image_insert_values['uploader_ip'] = $ip;
            }
            $uploaded_id = self::insert($image_upload, $user, $image_insert_values);
            if (isset($toStorage)) {
                foreach ($toStorage as $k => $v) {
                    unlinkIfExists($v['file']); // Remove files from local when doing external storage
                }
            }
            $privacyTargets = ['private', 'private_but_link'];
            if (in_array($params['privacy'] ?? '', $privacyTargets, true)
                && (! in_array($album['privacy'] ?? '', $privacyTargets, true))
            ) {
                $upload_timestamp = $params['timestamp'] ?? time();
                $session_handle = 'upload_' . $upload_timestamp;
                $album = isset(session()[$session_handle])
                    ? AlbumService::getById((int) session()[$session_handle])
                    : null;
                if (empty($album)
                    || ! in_array($album['privacy'] ?? '', $privacyTargets, true)
                    || (int) ($album['user']['id'] ?? 0) !== (int) ($user['id'] ?? 0)
                ) {
                    $inserted_album = AlbumService::insert([
                        'name' => _s('Private upload') . ' ' . datetime('Y-m-d'),
                        'user_id' => $user['id'],
                        'privacy' => $params['privacy'],
                    ]);
                    sessionVar()->put($session_handle, $inserted_album);
                    $image_insert_values['album_id'] = $inserted_album;
                } else {
                    $image_insert_values['album_id'] = $album['id'];
                }
            }

            if (isset($image_insert_values['album_id'])) {
                AlbumService::addImages(
                    $image_insert_values['album_id'],
                    $user['id'] ?? null,
                    $uploaded_id
                );
            }
            if ($user !== []) {
                DB::increment('users', [
                    'image_count' => '+1',
                ], [
                    'id' => $user['id'],
                ]);
            } elseif ($guestSessionHandle === true) {
                self::addGuestImage((int) $uploaded_id);
            }

            return [$uploaded_id, $deletePassword];
        } catch (Exception $e) {
            if (isset($image_upload['uploaded'], $image_upload['uploaded']['file'])) {
                unlinkIfExists($image_upload['uploaded']['file']);
            }
            if (isset($image_medium['file'])) {
                unlinkIfExists($image_medium['file']);
            }
            if (isset($image_thumb['file'])) {
                unlinkIfExists($image_thumb['file']);
            }

            throw $e;
        }
    }

    /**
     * Uses an atomic Redis set when available
     * as concurrent requests overwrite each other's session writes.
     */
    public static function addGuestImage(int $id): void
    {
        $store = self::getGuestImagesRedis();
        if ($store !== null) {
            [$redis, $key] = $store;
            $redis->sAdd($key, $id);
            $redis->expire($key, 86400);

            return;
        }
        $addValue = session()['guest_images'] ?? [];
        $addValue[] = $id;
        sessionVar()->put('guest_images', $addValue);
    }

    /**
     * @return int[] The subset of $ids uploaded by the current guest
     */
    public static function filterGuestImages(int ...$ids): array
    {
        $store = self::getGuestImagesRedis();
        $guestImages = $store !== null
            ? $store[0]->sMembers($store[1])
            : (session()['guest_images'] ?? []);

        return array_values(array_intersect($ids, $guestImages));
    }

    public static function getEnabledImageExtensions(): array
    {
        $formats = Settings::get('upload_enabled_image_formats');
        if (! is_array($formats)) {
            throw new LogicException('Setting upload_enabled_image_formats must be an array');
        }
        if (in_array('jpg', $formats, true)
            && ! in_array('jpeg', $formats, true)
        ) {
            $formats[] = 'jpeg';
        }
        if (in_array('mov', $formats, true)
            && ! in_array('quicktime', $formats, true)
        ) {
            $formats[] = 'quicktime';
        }

        return array_values($formats);
    }

    public static function getEnabledImageAcceptAttribute(): string
    {
        $extensions = self::getEnabledImageExtensions();
        $accept = [];
        foreach ($extensions as $extension) {
            $type = in_array($extension, self::VIDEOS, true)
                ? 'video'
                : 'image';
            if ($extension === 'mov') {
                $extension = 'quicktime';
            }
            $accept[] = "{$type}/{$extension}";
        }

        return implode(',', $accept);
    }

    public static function resize(
        string $source,
        ?string $destination,
        ?string $filename = null,
        array $options = []
    ): array {
        $resize = new ImageResize($source);
        $resize->setDestination($destination ?? '');
        if ($filename) {
            $resize->setFilename($filename);
        }
        $resize->setOptions($options);
        if (isset($options['width'])) {
            $resize->setWidth((int) $options['width']);
        }
        if (isset($options['height'])) {
            $resize->setHeight((int) $options['height']);
        }
        if (isset($options['forced']) && $options['forced'] === true) {
            $resize->setOption('forced', true);
        }
        $resize->exec();

        return $resize->resized();
    }

    public static function update(int $id, array $values, ?Requester $requester = null): int
    {
        $errors = new Errors();
        $image = self::getById($id, pretty: true);
        $old_album_id = $image['album']['id'] ?? null;
        $user_id = $image['user']['id'] ?? null;
        $category_id = $values['category_id'] ?? null;
        $tags = null;
        if ($user_id !== ($requester?->id ?? 0)
            && ! $requester->hasPermission(UserPermission::EditContent)
        ) {
            throw new ServiceException(code: 403);
        }
        if ($category_id) {
            try {
                CategoryService::getById($category_id);
            } catch (Throwable $e) {
                $errors = $errors->with('/category_id', 'Category does not exist');
            }
        }
        if (
            isset($values['nsfw'])
            && getSetting('image_lock_nsfw_editing')
            && ! $requester->hasPermission(SettingsOverridePermission::FileLockNSFWEditing)
        ) {
            $errors = $errors->with('/nsfw', 'NSFW editing is locked');
        }
        if (array_key_exists('description', $values)) {
            $values['description'] = rich_text_sanitize($values['description']);
        }
        foreach (['title', 'description'] as $k) {
            try {
                assertNotStopWords($values[$k] ?? '');
            } catch (Throwable $e) {
                $errors = $errors->with("/{$k}", $e);
            }
        }
        if ($user_id && isset($values['tags'])) {
            try {
                $tags = TagService::parse($values['tags']);
            } catch (Throwable $e) {
                $errors = $errors->with('/tags', $e);
            }
        }
        unset($values['tags']);
        $values = array_filter_array($values, self::$table_chv_image, 'exclusion');
        foreach (['title', 'description', 'category_id', 'album_id'] as $v) {
            if (! array_key_exists($v, $values)) {
                continue;
            }
            nullify_string($values[$v]);
        }
        if ($values['album_id'] ?? null) {
            $values['album_id'] = match (true) {
                is_string($values['album_id']) => decodeID($values['album_id']),
                default => $values['album_id'],
            };
            $album = AlbumService::getById($values['album_id']);
            if ($album === []) {
                $errors = $errors->with('/album_id', 'Album does not exist');
            } elseif ($album['user']['id'] === null) {
                $errors = $errors->with('/album_id', 'Album does not belong to any user');
            } elseif ($album['user']['id'] !== $user_id) {
                $errors = $errors->with('/album_id', 'Album does not belong to the image user');
            }
        }
        if (getSetting('akismet')
            && ! $requester->hasPermission(SettingsOverridePermission::Akismet)
        ) {
            Akismet::checkImage(
                title: $values['title'] ?? null,
                description: $values['description'] ?? null,
                tags: $tags ? implode(',', $tags) : null,
                source_db: $image
            );
        }
        if (count($errors) > 0) {
            throw new ServiceException(code: 422, errors: $errors);
        }
        $return = 0;
        if ($values !== []) {
            $return = DB::update(
                'images',
                $values,
                [
                    'id' => $id,
                ]
            ) ?: 0;
        }
        if ($return) {
            if (array_key_exists('album_id', $values)
                && $old_album_id !== $values['album_id']
            ) {
                $albumIds = [];
                if ($old_album_id != null) {
                    AlbumService::updateImageCount($old_album_id, 1, '-');
                    DB::update(
                        'albums',
                        [
                            'cover_id' => null,
                        ],
                        [
                            'id' => $old_album_id,
                            'cover_id' => $id,
                        ]
                    );
                    AlbumService::populateCover($old_album_id);
                    $albumIds[] = $old_album_id;
                }
                if ($values['album_id'] !== null) {
                    AlbumService::updateImageCount($values['album_id'], 1);
                    AlbumService::populateCover($values['album_id']);
                    $albumIds[] = $values['album_id'];
                }
                if ($albumIds !== []) {
                    Listing::deleteTypeIdCache('a', ...$albumIds);
                }
            }
            Listing::deleteTypeIdCache('i', $id);
        }
        $tagsCount = 0;
        if ($user_id && isset($tags)) {
            $tagsCount = static::tag($id, ...$tags);
        }

        return $return ?: $tagsCount ?: 0;
    }

    public static function delete(int $id, bool $update_user = true): int
    {
        $image = self::getById(id: $id, pretty: true);
        $disk_space_used = $image['size']
            + $image['thumb_size']
            + $image['medium_size']
            + $image['frame_size'];
        if ($image['file_resource']['type'] === 'path') {
            foreach ($image['file_resource']['chain'] as $file_delete) {
                if (file_exists($file_delete) && ! unlinkIfExists($file_delete)) {
                    throw new Exception("Can't delete file", 600);
                }
            }
        } else {
            $targets = [];
            foreach ($image['file_resource']['chain'] as $k => $v) {
                $targets[$k] = [
                    'key' => preg_replace('#' . add_ending_slash($image['storage']['url']) . '#', '', $v),
                    'size' => $image[$k]['size'],
                ];
            }
            StorageService::deleteFiles($targets, $image['storage']['id']);
        }
        if ($update_user && isset($image['user']['id'])) {
            DB::increment('users', [
                'image_count' => '-1',
            ], [
                'id' => $image['user']['id'],
            ]);
        }
        if (isset($image['album']['id']) && $image['album']['id'] > 0) {
            AlbumService::updateImageCount((int) $image['album']['id'], 1, '-');
        }
        Stat::track([
            'action' => 'delete',
            'table' => 'images',
            'value' => '-1',
            'date_gmt' => $image['date_gmt'],
            'disk_sum' => $disk_space_used,
            'likes' => $image['likes'],
        ]);
        DB::queryExecute(
            'UPDATE '
            . DB::getTable('users')
            . ' INNER JOIN '
            . DB::getTable('likes')
            . ' ON user_id = like_user_id AND like_content_type = "image" AND like_content_id = '
            . $image['id']
            . ' SET user_liked = GREATEST(cast(user_liked AS SIGNED) - 1, 0);'
        );
        if (isset($image['user']['id'])) {
            $autoLiked = DB::get('likes', [
                'user_id' => $image['user']['id'],
                'content_type' => 'image',
                'content_id' => $image['id'],
            ])[0] ?? [];
            $likes_counter = (int) $image['likes'];
            if ($autoLiked !== []) {
                --$likes_counter;
            }
            if ($likes_counter > 0) {
                $likes_counter = 0 - $likes_counter;
            }
            if ($likes_counter !== 0) {
                DB::increment('users', [
                    'likes' => $likes_counter,
                ], [
                    'id' => $image['user']['id'],
                ]);
            }
            Notification::delete([
                'table' => 'images',
                'image_id' => $image['id'],
                'user_id' => $image['user']['id'],
            ]);
        }
        if (isset($image['user']['id'])) {
            static::tag($id);
        }
        DB::delete('likes', [
            'content_type' => 'image',
            'content_id' => $image['id'],
        ]);
        DB::insert('deletions', [
            'date_gmt' => datetimegmt(),
            'content_id' => $image['id'],
            'content_date_gmt' => $image['date_gmt'],
            'content_user_id' => $image['user']['id'] ?? null,
            'content_ip' => $image['uploader_ip'],
            'content_views' => $image['views'],
            'content_checksum' => $image['checksum'],
            'content_likes' => $image['likes'],
            'content_original_filename' => $image['original_filename'],
        ]);
        $result = DB::delete('images', [
            'id' => $id,
        ]);
        if ($result) {
            if (isset($image['album']['cover_id']) && $image['album']['cover_id'] === $image['id']) {
                AlbumService::populateCover((int) $image['album']['id']);
            }
            Listing::deleteTypeIdCache('i', $id);
        }

        return $result;
    }

    public static function deleteMultiple(array $ids): int
    {
        $affected = 0;
        foreach ($ids as $id) {
            if (self::delete((int) $id) !== 0) {
                ++$affected;
            }
        }

        return $affected;
    }

    public static function deleteExpired(int $limit = 50): void
    {
        if (! $limit || ! is_numeric($limit)) {
            $limit = 50;
        }
        $db = DB::getInstance();
        $db->query(
            'SELECT image_id FROM '
            . DB::getTable('images')
            . ' WHERE image_expiration_date_gmt IS NOT NULL AND image_expiration_date_gmt < :datetimegmt ORDER BY image_expiration_date_gmt DESC LIMIT '
            . $limit
            . ';'
        );
        $db->bind(':datetimegmt', datetimegmt());
        $expired_db = $db->fetchAll();
        if ($expired_db) {
            $expired = [];
            foreach ($expired_db as $k => $v) {
                $expired[] = $v['image_id'];
            }
            self::deleteMultiple($expired);
        }
    }

    public static function verifyPassword(?string $hash, string $password): bool
    {
        if ($hash === null || $hash === '') {
            return false;
        }

        return password_verify($password, $hash);
    }

    public static function fill(array &$image): void
    {
        $image['id_encoded'] = encodeID((int) $image['id']);
        $targets = self::getSrcTargetSingle($image, false);
        $image['sizes'] = array_keys($targets['chain']);
        $medium_size = getSetting('upload_medium_size');
        $medium_fixed_dimension = getSetting('upload_medium_fixed_dimension');
        $image_fileinfo = [
            'ratio' => $image['width'] / $image['height'],
            'size' => (int) $image['size'],
            'size_formatted' => format_bytes($image['size']),
        ];
        $image = array_merge($image, get_fileinfo($targets['chain']['file']), $image_fileinfo);
        $image['file_resource'] = $targets;
        foreach ($targets['chain'] as $k => $v) {
            $image[$k] = get_fileinfo($v);
            if ($k === 'thumb') {
                $image['thumb'] = array_merge(
                    $image['thumb'],
                    [
                        'width' => getSetting('upload_thumb_width'),
                        'height' => getSetting('upload_thumb_height'),
                    ]
                );
            }
            $image[$k]['size'] = $image[($k == 'file' ? '' : $k . '_') . 'size'];
            $image[$k]['size_formatted'] = format_bytes($image[$k]['size']);
        }
        $image['file'] = array_merge($image['file'], [
            'width' => $image['width'],
            'height' => $image['height'],
            'ratio' => $image['ratio'],
        ]);
        $image['url_frame'] = $image['frame']['url'] ?? '';
        $image['size_formatted'] = format_bytes($image['size']);
        $display_url = $image['frame']['url']
            ?? $image['url']
            ?? '';
        $display_mime = $image['frame']['mime']
            ?? $image['mime']
            ?? '';
        $display_width = $image['width'];
        $display_height = $image['height'];
        if (isset($image['medium']['url'])) {
            $display_url = $image['medium']['url'];
            $display_mime = $image['medium']['mime'];
            $image_ratio = $image['width'] / $image['height'];
            switch ($medium_fixed_dimension) {
                case 'width':
                    $display_width = $medium_size;
                    $display_height = (int) round($medium_size / $image_ratio);

                    break;
                case 'height':
                    $display_height = $medium_size;
                    $display_width = (int) round($medium_size * $image_ratio);

                    break;
            }
            $displaySize = $image['medium']['size'];
        } elseif (
            isset($image['thumb']['url'], $image['thumb']['size'])
            && $image['size'] > get_bytes('200 KB')
            && ($image['type'] ?? 1) === 1
        ) {
            $display_url = $image['thumb']['url'];
            $display_mime = $image['thumb']['mime'];
            $display_width = getSetting('upload_thumb_width');
            $display_height = getSetting('upload_thumb_height');
            $displaySize = $image['thumb']['size'];
        }
        if (isset($image['frame']['size'], $displaySize)
            && $image['frame']['size'] < $displaySize
        ) {
            $display_url = $image['frame']['url'];
            $display_mime = $image['frame']['mime'];
            $display_width = $image['width'];
            $display_height = $image['height'];
        }
        $image['duration'] = (int) ($image['duration'] ?? 0);
        $seconds = $image['duration'];
        if ($seconds > 0) {
            $minutes = floor($seconds / 60);
            $duration_time = sprintf('%02d', $minutes) . ':' . sprintf('%02d', $seconds % 60);
        } else {
            $duration_time = '';
        }
        $image['medium'] ??= null;
        $image['thumb'] ??= null;
        $image['frame'] ??= null;
        $image['duration_time'] = $duration_time;
        $min_type = max(1, $image['type'] ?? 1);
        $image['type'] = self::$types[$min_type];
        $image['url_viewer'] = self::getUrlViewer(
            type: $image['type'],
            id_encoded: $image['id_encoded'],
            title: getSetting('seo_image_urls')
            ? ($image['title'] ?? '')
            : ''
        );
        $image['path_viewer'] = url_to_relative($image['url_viewer']);
        $image['url_short'] = self::getUrlViewer(
            type: $image['type'],
            id_encoded: $image['id_encoded'],
        );
        $image['views_label'] = _n('view', 'views', $image['views']);
        $image['likes_label'] = _n('like', 'likes', $image['likes']);
        $image['how_long_ago'] = time_elapsed_string($image['date_gmt']);
        $image['date_fixed_peer'] = Login::isLoggedUser()
            ? datetimegmt_convert_tz($image['date_gmt'], Login::getUser()['timezone'])
            : $image['date_gmt'];
        $image['title_truncated'] = truncate($image['title'] ?? '', 28);
        $image['title_truncated_html'] = safe_html($image['title_truncated']);
        $image['is_use_loader'] = getSetting('image_load_max_filesize_mb') !== ''
            ? ($image['size'] > get_bytes(getSetting('image_load_max_filesize_mb') . 'MB'))
            : false;
        $image['display'] = [
            'url' => $display_url,
            'width' => $display_width,
            'height' => $display_height,
            'title' => $image['title']
                ?? ($image['name'] . '.' . $image['extension']),
            'mime' => $display_mime,
        ];
    }

    public static function formatArray(array $dbRow, bool $safe = false, bool $fillAlbumCover = true): array
    {
        if ($dbRow['category_id'] === null) {
            unset(
                $dbRow['category_id'],
                $dbRow['category_name'],
                $dbRow['category_url_key']
            );
        }
        $output = DB::formatRow($dbRow);
        $output['category'] ??= null;
        if (isset($output['user']['id'])) {
            UserService::fill($output['user']);
        } else {
            unset($output['user']);
        }
        if (isset($output['album']['id'])) {
            $output['user'] ??= [];
            if (isset($output['album']['password']) && hasEncryption()) {
                try {
                    $output['album']['password'] = decodeDecrypt($output['album']['password']);
                } catch (Throwable) {
                    $output['album']['password'] = $output['album']['password'];
                }
            }
            $user = $output['user'];
            AlbumService::fill($output['album'], $user); // do not "refill" user
        } else {
            $output['album'] = null;
        }
        self::fill($output);
        $output['storage'] = self::storageSummary($output);
        foreach (['nsfw', 'is_360', 'is_approved', 'is_animated'] as $key) {
            $output[$key] = (bool) ($output[$key] ?? false);
        }
        if ($safe) {
            unset(
                $output['storage'], $output['id'], $output['path'], $output['uploader_ip'],
                $output['album']['id'], $output['album']['privacy_extra'], $output['album']['user_id'], $output['album']['creation_ip'],
                $output['album']['password'], $output['album']['cover_id'], $output['album']['parent_id'],
                $output['user']['id'], $output['user']['email'],
                $output['file_resource'],
                $output['file']['resource']['chain'],
            );
        }

        return $output;
    }

    /**
     * API v1 contract: boolean flags as 0/1 integers, absent sizes and
     * category are omitted (not null).
     */
    public static function formatArrayApiV1(array $image): array
    {
        foreach (['nsfw', 'is_360', 'is_approved', 'is_animated'] as $key) {
            if (array_key_exists($key, $image)) {
                $image[$key] = (int) $image[$key];
            }
        }
        foreach (['thumb', 'medium', 'frame', 'category'] as $key) {
            if (array_key_exists($key, $image) && $image[$key] === null) {
                unset($image[$key]);
            }
        }

        return $image;
    }

    public static function getVideoFrame(string $file, int $time): string
    {
        $frameFile = Upload::getTempNam();

        try {
            $ffmpeg = FFMpeg::create(
                [
                    'ffmpeg.binaries' => env()['CHEVERETO_BINARY_FFMPEG'],
                    'ffprobe.binaries' => env()['CHEVERETO_BINARY_FFPROBE'],
                ]
            );
        } catch (Throwable $e) {
            throw new Exception('FFprobe error: ' . get_ffmpeg_error($e), 600);
        }

        /** @var Video $video */
        $video = $ffmpeg->open($file);
        $video
            ->frame(TimeCode::fromSeconds($time))
            ->save($frameFile);

        return $frameFile;
    }

    // TODO: When moving images from one album to another, we need to update the tags_albums table to reflect the new album_id for each tag associated with the image. This is not currently handled in the tag() method, which only updates counts and associations based on the current album_id of the image. We should consider adding logic to handle this case in the future.
    public static function tag(int $id, string ...$tag): int
    {
        $tag = array_filter($tag);
        $tag = array_unique($tag);
        $imagesTable = DB::getTable('images');
        $tagsFilesTable = DB::getTable('tags_files');
        $tagsUsersTable = DB::getTable('tags_users');
        $tagsAlbumsTable = DB::getTable('tags_albums');
        $tagsTable = DB::getTable('tags');
        $userIdSQL = <<<SQL
        SELECT `image_user_id` user_id
        FROM {$imagesTable}
        WHERE image_id = {$id};

        SQL;
        $user_id = DB::queryFetchSingle($userIdSQL)['user_id']
            ?? throw new LogicException('Tag requires user_id', 600);
        TagService::insert($user_id, ...$tag);
        $binds = [
            ':file_id' => $id,
            ':user_id' => $user_id,
        ];
        $sql = <<<SQL
        SET @TAGS_IDS = (SELECT GROUP_CONCAT(`tag_file_tag_id`)
                FROM `{$tagsFilesTable}`
                WHERE `tag_file_file_id` = :file_id);
        SET @ALBUM_ID = (SELECT `image_album_id`
                FROM `{$imagesTable}`
                WHERE `image_id` = :file_id);

        UPDATE `{$tagsUsersTable}` SET `tag_user_count` = `tag_user_count` - 1
        WHERE `tag_user_user_id` = :user_id
        AND FIND_IN_SET(`tag_user_tag_id`, @TAGS_IDS);

        UPDATE `{$tagsAlbumsTable}`
        SET `tag_album_count` = `tag_album_count` - 1
        WHERE `tag_album_album_id` = @ALBUM_ID
        AND `tag_album_user_id` = :user_id
        AND FIND_IN_SET(`tag_album_tag_id`, @TAGS_IDS)
        AND @ALBUM_ID IS NOT NULL;

        UPDATE `{$tagsTable}` SET `tag_files` = `tag_files` - 1
        WHERE FIND_IN_SET(`tag_id`, @TAGS_IDS);

        DELETE FROM `{$tagsFilesTable}`
        WHERE `tag_file_file_id` = :file_id;

        SQL;
        if ($tag !== []) {
            $template = <<<SQL
            SET @TAG_ID = (SELECT `tag_id` FROM `{$tagsTable}` WHERE `tag_name` = :tag_name_%);

            INSERT IGNORE INTO `{$tagsFilesTable}` (`tag_file_tag_id`, `tag_file_file_id`)
            VALUES (@TAG_ID, :file_id);

            INSERT INTO `{$tagsUsersTable}` (`tag_user_tag_id`, `tag_user_user_id`, `tag_user_count`)
            VALUES (@TAG_ID, :user_id, 1)
            ON DUPLICATE KEY UPDATE `tag_user_count` = `tag_user_count` + 1;

            INSERT INTO `{$tagsAlbumsTable}` (`tag_album_tag_id`, `tag_album_album_id`, `tag_album_user_id`, `tag_album_count`)
            SELECT @TAG_ID, @ALBUM_ID, :user_id, 1
            WHERE @ALBUM_ID IS NOT NULL
            ON DUPLICATE KEY UPDATE `tag_album_count` = `tag_album_count` + 1;

            UPDATE `{$tagsTable}` SET `tag_files` = `tag_files` + 1
            WHERE `tag_id` = @TAG_ID;

            SQL;
            foreach ($tag as $pos => $name) {
                $sql .= str_replace('%', $pos, $template);
                $binds[':tag_name_' . $pos] = $name;
            }
        }
        $db = DB::getInstance();
        $db->query($sql);
        foreach ($binds as $key => $value) {
            $db->bind($key, $value);
        }
        $db->exec();

        $countSQL = <<<SQL
        SELECT COUNT(*) `count`
        FROM `{$tagsFilesTable}`
        WHERE `tag_file_file_id` = {$id};
        SQL;

        return (int) (DB::queryFetchSingle($countSQL)['count'] ?? 0);
    }

    protected static function getPastTimeSpec(string $unit, string $value): string
    {
        return 'P' .
            (in_array($unit, ['second', 'minute', 'hour'], true)
                ? 'T'
                : '')
            . $value . strtoupper($unit[0]);
    }

    protected static function insert(array $image_upload, array $user = [], array $values = []): int
    {
        Stat::assertMax('CHEVERETO_MAX_FILES');
        if ($user['id'] ?? false) {
            $tags = (string) ($values['tags'] ?? '');
        }
        $table_chv_image = self::$table_chv_image;
        foreach ($table_chv_image as $k => $v) {
            $table_chv_image[$k] = 'image_' . $v;
        }
        if (empty($values['uploader_ip'])) {
            $values['uploader_ip'] = get_client_ip();
        }
        /** @var ?Exif $exifRead */
        $exifRead = $image_upload['source']['image_exif'];
        $exifRaw = null;
        if ($exifRead instanceof Exif) {
            $exifRaw = $exifRead->getRawData();
            unset($exifRaw['MakerNote']);
            if (isset($tags)
                && ($user['file_meta_tag_camera_model'] ?? false)
            ) {
                $cameraMakeModel = array_filter([$exifRead->getMake(), $exifRead->getCamera()]);
                $cameraMakeModel = implode(' ', $cameraMakeModel);
                $tags .= ',' . $cameraMakeModel;
                $tags = trim($tags, ',');
            }
        }
        if (isset($tags)) {
            $tags = TagService::parse($tags);
        }
        unset($values['tags']);
        $original_exifdata = $exifRaw != null
            ? json_encode(array_utf8encode($exifRaw))
            : null;
        $values['nsfw'] = in_array(strval($values['nsfw']), ['0', '1'], false)
            ? $values['nsfw']
            : 0;
        $is360 = false;
        if (isset($image_upload['uploaded']['fileinfo']['is_360'])) {
            $is360 = (bool) $image_upload['uploaded']['fileinfo']['is_360'];
        }
        $populate_values = [
            'uploader_ip' => $values['uploader_ip'],
            'checksum' => $image_upload['uploaded']['fileinfo']['checksum'],
            'original_filename' => $image_upload['source']['filename'],
            'original_exifdata' => $original_exifdata,
            'is_360' => $is360,
            'extension' => $image_upload['uploaded']['extension'],
        ];
        if (! isset($values['date'])) {
            $populate_values = array_merge($populate_values, [
                'date' => datetime(),
                'date_gmt' => datetimegmt(),
            ]);
        }
        $values = array_merge($image_upload['uploaded']['fileinfo'], $populate_values, $values);
        if (isset($values['description'])) {
            $values['description'] = rich_text_sanitize($values['description']);
        }
        assertNotStopWords(
            $values['name'] ?? '',
            $values['original_filename'] ?? '',
            $values['title'] ?? '',
            $values['description'] ?? ''
        );
        foreach (['title', 'description', 'category_id', 'album_id'] as $v) {
            nullify_string($values[$v]);
        }
        foreach (array_keys($values) as $k) {
            if (! in_array('image_' . $k, $table_chv_image, true) && $k !== 'id') {
                unset($values[$k]);
            }
        }
        $values['is_approved'] = 1;
        switch (Settings::get('moderate_uploads')) {
            case 'all':
                $values['is_approved'] = (int) (($user['is_admin'] ?? 0) || ($user['is_manager'] ?? 0));

                break;
            case 'guest':
                $values['is_approved'] = (int) isset($values['user_id']);

                break;
        }
        $insert = DB::insert('images', $values) ?: 0;
        $disk_space_used = $values['size']
            + $values['thumb_size']
            + $values['medium_size']
            + $values['frame_size'];
        Stat::track([
            'action' => 'insert',
            'table' => 'images',
            'value' => '+1',
            'date_gmt' => $values['date_gmt'],
            'disk_sum' => $disk_space_used,
        ]);
        if ($values['album_id'] != null && $insert) {
            AlbumService::updateImageCount((int) $values['album_id'], 1);
        }

        if (isset($tags)) {
            static::tag($insert, ...$tags);
        }

        return $insert;
    }

    /**
     * Masks the owner of an image whose user profile is private, unless the
     * requester is the owner or a content manager.
     *
     * @param array $image Image as built by getById(pretty: true)
     * @return bool True when the owner got masked
     */
    private static function maskPrivateOwner(
        array &$image,
        User $requester,
    ): bool {
        $requesterId = $requester->id;
        $isContentManager = $requester->is_admin || $requester->is_manager;
        $ownerId = $image['user']['id'] ?? null;
        $isOwner = $ownerId !== null
            && $requesterId !== 0
            && $ownerId == $requesterId;
        if ($isContentManager
            || $isOwner
            || ! ($image['user']['is_private'] ?? false)
        ) {
            return false;
        }
        $image['user'] = UserService::getPrivate();

        return true;
    }

    private static function trackView(int|string|null $ownerId): void
    {
        Stat::track([
            'action' => 'update',
            'table' => 'images',
            'value' => '+1',
            'user_id' => $ownerId,
        ]);
    }

    private static function attachAlbumSlice(
        array &$image,
        ?User $requester,
    ): void {
        if (! isset($image['album']['id'])) {
            return;
        }
        $image['album']['slice'] = self::getAlbumSlice($image['id'], $image['album']['id'], 2, $requester, safe: true);
    }

    private static function getSlice(
        int $image_id,
        string $scope,
        int $padding,
        ?User $requester,
        bool $safe,
    ): array {
        $listingRequester = $requester ?? Login::getUser();
        if (! is_numeric($padding)) {
            $padding = 2;
        }
        $prevListing = new Listing();
        $prevListing->setType('images');
        $prevListing->setLimit(($padding * 2) + 1);
        $prevListing->setSortType('date');
        $prevListing->setSortOrder('desc');
        $prevListing->setRequester($listingRequester);
        $prevListing->setWhere(
            <<<SQL
            WHERE {$scope} AND image_id <= {$image_id}
            SQL
        );
        $prevListing->exec();
        $nextListing = new Listing();
        $nextListing->setType('images');
        $nextListing->setLimit($padding * 2);
        $nextListing->setSortType('date');
        $nextListing->setSortOrder('asc');
        $nextListing->setRequester($listingRequester);
        $nextListing->setWhere(
            <<<SQL
            WHERE {$scope} AND image_id > {$image_id}
            SQL
        );
        $nextListing->exec();
        if (is_array($prevListing->output)) {
            $prevListing->output = array_reverse($prevListing->output);
        }
        $list = array_merge($prevListing->output, $nextListing->output);
        $album_offset = [
            'top' => $prevListing->count - 1,
            'bottom' => $nextListing->count,
        ];
        $album_chop_count = count($list);
        $album_iteration_times = $album_chop_count - ($padding * 2 + 1);
        if ($album_chop_count > ($padding * 2 + 1)) {
            if ($album_offset['top'] > $padding && $album_offset['bottom'] > $padding) {
                for ($i = 0; $i < $album_offset['top'] - $padding; $i++) {
                    unset($list[$i]);
                }
                for ($i = 1; $i <= $album_offset['bottom'] - $padding; $i++) {
                    unset($list[$album_chop_count - $i]);
                }
            } elseif ($album_offset['top'] <= $padding) {
                for ($i = 0; $i < $album_iteration_times; $i++) {
                    unset($list[$album_chop_count - 1 - $i]);
                }
            } elseif ($album_offset['bottom'] <= $padding) {
                for ($i = 0; $i < $album_iteration_times; $i++) {
                    unset($list[$i]);
                }
            }
            $list = array_values($list);
        }
        $images = [];
        foreach ($list as $v) {
            $format = self::formatArray($v, safe: $safe, fillAlbumCover: false);
            unset($format['album'], $format['user'], $format['like']);
            $images[$format['id_encoded']] = $format;
        }
        $slice = [
            'prev' => null,
            'next' => null,
        ];
        if ($prevListing->output !== [] && $prevListing->count > 1) {
            $prevLastKey = $prevListing->count - 2;
            $prevLastId = encodeID((int) $prevListing->output[$prevLastKey]['image_id']);
            $slice['prev'] = $images[$prevLastId] ?? null;
        }
        if ($nextListing->output) {
            $slice['next'] = $images[encodeID((int) $nextListing->output[0]['image_id'])] ?? null;
        }
        $slice['images'] = array_values($images);

        return $slice;
    }

    /**
     * Null when the file is on local storage.
     */
    private static function storageSummary(array $file): ?array
    {
        $storage = $file['storage'] ?? [];
        if (! isset($storage['id'])) {
            return null;
        }

        return [
            'id' => (int) $storage['id'],
            'name' => (string) $storage['name'],
            'url' => (string) $storage['url'],
            'api_name' => (string) $storage['api_name'],
            'api_type' => (string) $storage['api_type'],
            'is_active' => (bool) $storage['is_active'],
        ];
    }

    /**
     * Resolves the cache Redis holding the guest images set. Null falls
     * back to the session, which is locked by both the files handler and
     * the redis handler (redis.session.locking_enabled).
     *
     * @return null|array{0: Redis, 1: string}
     */
    private static function getGuestImagesRedis(): ?array
    {
        $sessionId = session_id();
        if ($sessionId === '' || $sessionId === false) {
            return null;
        }
        if (! Cache::isEnabled()) {
            return null;
        }

        return [
            Cache::instance()->redis(),
            Cache::instance()->getKey('guest_images', $sessionId),
        ];
    }
}
