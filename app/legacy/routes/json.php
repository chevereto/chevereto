<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Chevere\ThrowableHandler\Documents\PlainDocument;
use Chevereto\Config\Config;
use Chevereto\Http\ErrorSurface;
use Chevereto\Legacy\Classes\Akismet;
use Chevereto\Legacy\Classes\AlbumService;
use Chevereto\Legacy\Classes\ApiKey;
use Chevereto\Legacy\Classes\CacheType;
use Chevereto\Legacy\Classes\DB;
use Chevereto\Legacy\Classes\FollowService;
use Chevereto\Legacy\Classes\HybridauthSession;
use Chevereto\Legacy\Classes\ImageService;
use Chevereto\Legacy\Classes\Import;
use Chevereto\Legacy\Classes\IpBanService;
use Chevereto\Legacy\Classes\LikeService;
use Chevereto\Legacy\Classes\Listing;
use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\Classes\Notification;
use Chevereto\Legacy\Classes\Palettes;
use Chevereto\Legacy\Classes\Search;
use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\Classes\StorageService;
use Chevereto\Legacy\Classes\TwoFactor;
use Chevereto\Legacy\Classes\Upload;
use Chevereto\Legacy\Classes\UserService;
use Chevereto\Legacy\G\Handler;
use Chevereto\Permissions\AdminPermission;
use Chevereto\Permissions\ManagerPermission;
use Chevereto\Permissions\UserPermission;
use Chevereto\User\User;
use Hybridauth\Hybridauth;
use function Chevere\Message\message;
use function Chevere\Standard\randomString;
use function Chevere\ThrowableHandler\throwableHandler;
use function Chevere\Writer\writers;
use function Chevere\xrDebug\PHP\throwableHandler as XrThrowableHandler;
use function Chevereto\Legacy\decodeID;
use function Chevereto\Legacy\encodeID;
use function Chevereto\Legacy\G\array_filter_array;
use function Chevereto\Legacy\G\check_value;
use function Chevereto\Legacy\G\datetime;
use function Chevereto\Legacy\G\datetimegmt;
use function Chevereto\Legacy\G\fetch_url;
use function Chevereto\Legacy\G\get_base_url;
use function Chevereto\Legacy\G\get_bytes;
use function Chevereto\Legacy\G\get_client_ip;
use function Chevereto\Legacy\G\get_public_url;
use function Chevereto\Legacy\G\json_document_output;
use function Chevereto\Legacy\G\require_theme_file;
use function Chevereto\Legacy\G\safe_html;
use function Chevereto\Legacy\G\starts_with;
use function Chevereto\Legacy\G\truncate;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\getVariable;
use function Chevereto\Legacy\isDebug;
use function Chevereto\Legacy\isShowEmbedContent;
use function Chevereto\Legacy\rich_text_html;
use function Chevereto\Legacy\time_elapsed_string;
use function Chevereto\Vars\env;
use function Chevereto\Vars\files;
use function Chevereto\Vars\post;
use function Chevereto\Vars\request;
use function Chevereto\Vars\requestHeaders;

return function (Handler $handler) {
    try {
        $POST = post();
        $REQUEST = request();
        $REQUEST['action'] ??= requestHeaders()->get('X-Action') ?? '';
        if (! $handler::checkCSRFToken()) {
            throw new Exception(message: 'Invalid CSRF token', code: 401);
        }
        $logged_user = Login::getUser();
        $requester = Login::getRequester();
        $logged_user_source_db = [
            'user_name' => $logged_user['name'] ?? null,
            'user_username' => $logged_user['username'] ?? null,
            'user_email' => $logged_user['email'] ?? null,
        ];
        $doing = $REQUEST['action'];
        if ($logged_user && $logged_user['status'] !== 'valid') {
            $doing = 'deny';
        }
        if (in_array($doing, ['importStats', 'importEdit', 'importDelete', 'importReset', 'importResume'], true)) {
            if (Login::isAdmin() === false) {
                throw new Exception(code: 403);
            }
            $import = new Import();
        }
        if (in_array($doing, ['chunked-upload', 'upload-chunk', 'upload'], true)) {
            if (! $handler::cond('upload_allowed')) {
                throw new Exception(code: 403);
            }
            $REQUEST['type'] ??= requestHeaders()->get('X-Type') ?? '';
            if ($doing !== 'upload-chunk') {
                $isFiles = $REQUEST['type'] === 'file'
                    || in_array($REQUEST['what'] ?? '', ['avatar', 'background'], true);
                $source = $isFiles
                    ? files()['source']
                    : $REQUEST['source'];
            }
            /** @var ?int $ownerId */
            $ownerId = $logged_user['id'] ?? null;
            $REQUEST['owner'] ??= requestHeaders()->get('X-Owner') ?? null;
            if ((Login::isAdmin() || Login::isManager()) && ! empty($REQUEST['owner'])) {
                $ownerId = decodeID($REQUEST['owner']);
            }
        }
        $chunkUploadSize = getSetting('chunk_upload_size');
        switch ($doing) {
            case 'chunked-upload':
                $maxSize = get_bytes(getSetting('upload_max_filesize_mb') . ' MB');
                $checksum = $REQUEST['checksum'] ?? '';
                $size = (int) ($REQUEST['size'] ?? 0);
                if (! preg_match('/^[a-f0-9]{16,}$/', $checksum)) {
                    throw new Exception('Invalid file checksum' . $checksum, 100);
                }
                if ($size === 0) {
                    throw new Exception('Invalid file size', 100);
                }
                if ($source === '') {
                    throw new Exception('Invalid file name', 100);
                }
                $extension = strtolower(pathinfo($source, PATHINFO_EXTENSION));
                if ($extension === '') {
                    throw new Exception('Missing file extension', 100);
                }
                if (! in_array($extension, ImageService::getEnabledImageExtensions(), true)) {
                    throw new Exception('Unsupported file extension', 100);
                }
                if ($size > $maxSize) {
                    throw new Exception('File size exceeds maximum', 101);
                }
                $do_dupe_check = ! getSetting('enable_duplicate_uploads') && ! Login::isAdmin();
                if ($do_dupe_check && (ImageService::isDuplicatedChunkUpload($checksum) || ImageService::isDuplicatedUpload($checksum))) {
                    throw new Exception(_s('Duplicated upload'), 101);
                }
                $token = randomString(64);
                $uploadId = DB::insert('uploads', [
                    'user_id' => $ownerId,
                    'uploader_ip' => get_client_ip(),
                    'token' => $token,
                    'checksum' => $checksum,
                    'params' => json_encode([
                        'source' => $REQUEST['source'],
                    ]),
                    'chunks' => ceil($size / $chunkUploadSize),
                ]);
                $json_array['status_code'] = 200;
                $json_array['success'] = [
                    'message' => 'chunked upload',
                    'code' => 200,
                    'upload_id' => encodeID($uploadId),
                    'token' => $token,
                    'hash' => hash_hmac(
                        'sha256',
                        $uploadId . $token,
                        getVariable('hmac_secret_upload')->string()
                    ),
                ];

                break;
            case 'upload-chunk':
                if ($logged_user !== []) {
                    session_write_close();
                }
                $uploadId = decodeID(requestHeaders()->get('X-Upload-Id'));
                $index = (int) (requestHeaders()->get('X-Index') ?? 0);
                $token = requestHeaders()->get('X-Token') ?? '';
                $hash = requestHeaders()->get('X-Hash') ?? '';
                if ($index === 0) {
                    throw new Exception('Invalid chunk index', 100);
                }
                if ($token === '') {
                    throw new Exception('Invalid token', 100);
                }
                if ($hash === '') {
                    throw new Exception('Invalid hash', 100);
                }
                $calcHash = hash_hmac(
                    'sha256',
                    $uploadId . $token,
                    getVariable('hmac_secret_upload')->string()
                );
                if (! hash_equals($calcHash, $hash)) {
                    throw new Exception('Invalid hash', 100);
                }
                $uploadWhere = [
                    'id' => $uploadId,
                    'token' => $token,
                ];
                if ($logged_user !== []) {
                    $uploadWhere['user_id'] = $logged_user['id'];
                }
                $uploadRow = DB::get(
                    table: 'uploads',
                    where: $uploadWhere,
                    limit: 1,
                );
                if (! $uploadRow) {
                    throw new Exception('Missing upload id', 100);
                }
                if ($index > $uploadRow['upload_chunks']) {
                    throw new Exception('Invalid chunk index', 100);
                }
                $db = DB::getInstance();
                $tableUploadsChunks = DB::getTable('uploads_chunks');
                $db->query(
                    <<<SQL
                    SELECT COUNT(*) c FROM {$tableUploadsChunks}
                    WHERE upload_chunk_upload_id=:upload_id AND upload_chunk_index=:chunk_index;
                    SQL
                );
                $db->bind(':upload_id', $uploadId);
                $db->bind(':chunk_index', $index);
                if ($db->fetchSingle()['c'] > 0) {
                    throw new Exception('Chunk already uploaded', 100);
                }
                // Handle chunk upload as a stream (for "source" stream input)
                $chunkFile = Upload::getTempNam(suffix: "{$uploadId}_{$index}");
                $inputStream = fopen('php://input', 'rb');
                if ($inputStream === false) {
                    throw new Exception('Failed to open input stream', 100);
                }
                $outputStream = fopen($chunkFile, 'wb');
                if ($outputStream === false) {
                    fclose($inputStream);

                    throw new Exception('Failed to open chunk file for writing', 100);
                }
                stream_copy_to_stream($inputStream, $outputStream);
                fclose($inputStream);
                fclose($outputStream);
                if (! file_exists($chunkFile) || filesize($chunkFile) === 0) {
                    throw new Exception('Failed to write chunk file', 100);
                }
                DB::insert('uploads_chunks', [
                    'upload_id' => $uploadId,
                    'index' => $index,
                    'path' => $chunkFile,
                ]);
                $json_array['status_code'] = 200;
                $json_array['success'] = [
                    'message' => 'chunk uploaded',
                    'code' => 200,
                ];

                break;
            case 'upload': // EX 100
                // NOTE: This is considering assets and user uploads as the same "upload" action
                if (! $source) {
                    throw new Exception('No source provided', 600);
                }
                $type = $REQUEST['type'] ?? '';
                if (isset($REQUEST['what'])
                    && in_array($REQUEST['what'], ['avatar', 'background'], true)
                ) {
                    if ($logged_user === []) {
                        throw new Exception(_s('Login needed'), 403);
                    }
                    if (! $handler::cond('content_manager') && $ownerId !== $logged_user['id']) {
                        throw new Exception('Invalid content owner request', 115);
                    }
                    $user_picture_upload = UserService::uploadPicture(
                        $ownerId === $logged_user['id']
                            ? $logged_user
                            : $ownerId,
                        $REQUEST['what'],
                        $source,
                        $requester
                    );
                    $json_array['success'] = [
                        'image' => $user_picture_upload,
                        'message' => sprintf('%s picture uploaded', ucfirst($type)),
                        'code' => 200,
                    ];

                    break;
                }
                if ($handler::cond('forced_private_mode')) {
                    $REQUEST['privacy'] = getSetting('website_content_privacy_mode');
                }
                if (! empty($REQUEST['album_id'])) {
                    $REQUEST['album_id'] = decodeID($REQUEST['album_id']);
                }
                if (! $handler::cond('content_manager') && getSetting('akismet')) {
                    Akismet::checkImage(
                        title: $REQUEST['title'] ?? null,
                        description: $REQUEST['description'] ?? null,
                        tags: $REQUEST['tags'] ?? null,
                        source_db: $logged_user_source_db
                    );
                }
                $uploadToWebsite = ImageService::uploadToWebsite($type, $source, $logged_user, $REQUEST, isFiles: true);
                if ($logged_user !== []) {
                    session_write_close();
                }
                $uploaded_id = intval($uploadToWebsite[0]);
                $json_array['status_code'] = 200;
                $json_array['success'] = [
                    'message' => 'file uploaded',
                    'code' => 200,
                ];
                $image = ImageService::getById($uploaded_id);
                if ($image === []) {
                    throw new LogicException(
                        message('Missing image')
                    );
                }
                $image = ImageService::formatArray($image, true);
                $image['delete_url'] = ImageService::getDeleteUrl(
                    type: $image['type'],
                    idEncoded: encodeID($uploaded_id),
                    password: $uploadToWebsite[1]
                );
                if (! $image['is_approved']) {
                    unset($image['image']['url'], $image['thumb']['url'], $image['medium']['url'], $image['url'], $image['display']['url']);
                }
                $json_array['image'] = $image;

                break;
            case 'get-album-contents':
            case 'list': // EX 200
                if ($doing === 'get-album-contents') {
                    if (! isShowEmbedContent()) {
                        throw new Exception(code: 403);
                    }
                    $list_request = 'images';
                    $aux = $REQUEST['albumid'];
                    $REQUEST = null;
                    $REQUEST['albumid'] = $aux;
                } else {
                    $list_request = $REQUEST['list'];
                }
                if (! in_array($list_request, ['images', 'albums', 'users', 'tags'], true)) {
                    throw new Exception('Invalid list request', 100);
                }
                $gateAlbum = [];
                if (in_array($list_request, ['images', 'albums'], true)
                    && ! empty($REQUEST['albumid'])
                ) {
                    $gateAlbum = AlbumService::getById(decodeID($REQUEST['albumid']));
                    if ($gateAlbum !== [] && $handler::cond('forced_private_mode')) {
                        $gateAlbum['privacy'] = getSetting('website_content_privacy_mode');
                    }
                }
                if ($handler::cond('private_gate')
                    && ($gateAlbum['privacy'] ?? null) !== 'private_but_link'
                ) {
                    throw new Exception(code: 403);
                }
                if (! empty($REQUEST['albumid']) && $gateAlbum === []) {
                    throw new Exception(code: 404);
                }
                $hasListContext = match ($list_request) {
                    'images' => $gateAlbum !== []
                        || ! empty($REQUEST['userid'])
                        || ! empty($REQUEST['like_user_id'])
                        || ! empty($REQUEST['follow_user_id']),
                    'albums' => $gateAlbum !== []
                        || ! empty($REQUEST['userid']),
                    'users' => getSetting('enable_followers')
                        && (! empty($REQUEST['following_user_id'])
                            || ! empty($REQUEST['followers_user_id'])),
                    default => false,
                };
                $isSearchRequest = ! empty($REQUEST['q']);
                // Homepage lists carry no filters; the curated WHERE replaces them
                $isHomepageListRequest = in_array($list_request, ['images', 'albums'], true)
                    && ! $hasListContext
                    && ! $isSearchRequest
                    && Settings::get('homepage_style') === 'split'
                    && array_filter(getSetting('homepage_uids') ?? []) !== []
                    && ($POST['params_hidden']['route'] ?? null) === 'index';
                if ($isSearchRequest && ! $handler::cond('search_enabled')) {
                    throw new Exception(code: 403);
                }
                if (! $hasListContext
                    && ! $isHomepageListRequest
                    && ! $isSearchRequest
                    && ! $handler::cond('explore_enabled')
                ) {
                    throw new Exception(code: 403);
                }
                $output_tpl = $list_request;
                if (isset($REQUEST['params_hidden']) && is_array($REQUEST['params_hidden'])) {
                    $params_hidden = [];
                    foreach ($REQUEST['params_hidden'] as $k => $v) {
                        if (isset($REQUEST[$k])) {
                            $params_hidden[$k] = $v;
                        }
                    }
                }
                if (! empty($REQUEST['albumid'])) {
                    $album_id = decodeID($REQUEST['albumid']);
                }
                $ownerId = null;
                $where = '';
                switch ($list_request) {
                    case 'images':
                        $binds = [];
                        if (! empty($REQUEST['like_user_id'])) {
                            $likeUserId = decodeID($REQUEST['like_user_id']);
                            $likeUserId = UserService::getIdPrivateAware($likeUserId, $requester);
                            $where .= <<<SQL
                            WHERE like_user_id=:image_user_id
                            SQL;
                            $binds[] = [
                                'param' => ':image_user_id',
                                'value' => $likeUserId,
                            ];
                        }
                        if (! empty($REQUEST['follow_user_id'])) {
                            $followUserId = decodeID($REQUEST['follow_user_id']);
                            $followUserId = UserService::getIdPrivateAware($followUserId, $requester);
                            $where .= ($where === '' ? 'WHERE' : ' AND') . ' follow_user_id=:image_user_id';
                            $binds[] = [
                                'param' => ':image_user_id',
                                'value' => $followUserId,
                            ];
                        }
                        if (! empty($REQUEST['userid'])) {
                            $ownerId = decodeID($REQUEST['userid']);
                            $where .= ($where === '' ? 'WHERE' : ' AND') . ' image_user_id=:image_user_id';
                            $binds[] = [
                                'param' => ':image_user_id',
                                'value' => $ownerId,
                            ];
                        }
                        if (isset($album_id)) {
                            $where .= ($where === '' ? 'WHERE' : ' AND') . ' image_album_id=:image_album_id';
                            $binds[] = [
                                'param' => ':image_album_id',
                                'value' => $album_id,
                            ];
                            // Fetched (and privacy forced) by the gate above
                            $album = $gateAlbum;
                            if ($album['user']['id'] ?? false) {
                                $ownerId = $album['user']['id'];
                            }
                            if ($album['privacy'] === 'private'
                                && (
                                    ! $handler::cond('content_manager')
                                    && $ownerId !== ($logged_user['id'] ?? 0)
                                )
                            ) {
                                throw new Exception(code: 403);
                            }
                            if ($album['privacy'] === 'password'
                                && (
                                    ! $handler::cond('content_manager')
                                    && $ownerId !== ($logged_user['id'] ?? 0)
                                    && ! AlbumService::checkSessionPassword($album)
                                )
                            ) {
                                throw new Exception(code: 403);
                            }
                        }
                        if (! empty($REQUEST['category_id']) && is_numeric($REQUEST['category_id'])) {
                            $category = $REQUEST['category_id'];
                        }
                        if (isset($REQUEST['from'])) {
                            switch ($REQUEST['from']) {
                                case 'user':
                                    $output_tpl = 'user/images';

                                    break;
                                case 'album':
                                    $output_tpl = 'album/images';

                                    break;
                            }
                        }

                        break;
                    case 'albums':
                        $binds = [];
                        $where = '';
                        if (! empty($REQUEST['userid'])) {
                            $ownerId = decodeID($REQUEST['userid']);
                            $where .= 'WHERE album_user_id=:album_user_id';
                            $binds[] = [
                                'param' => ':album_user_id',
                                'value' => $ownerId,
                            ];
                        }
                        if (isset($REQUEST['from'])) {
                            switch ($REQUEST['from']) {
                                case 'user':
                                    $output_tpl = 'user/albums';

                                    break;
                                case 'album':
                                    $output_tpl = 'album';

                                    break;
                            }
                        }
                        if (isset($album_id)) {
                            $where .= ($where === '' ? 'WHERE' : ' AND') . ' album_parent_id=:album_id';
                            $binds[] = [
                                'param' => ':album_id',
                                'value' => $album_id,
                            ];
                        }

                        break;
                    case 'users':
                        $where = '';
                        if (getSetting('enable_followers')
                            && (! empty($REQUEST['following_user_id']) || ! empty($REQUEST['followers_user_id']))
                        ) {
                            $doing = ! empty($REQUEST['following_user_id'])
                                ? 'following'
                                : 'followers';
                            $user_id = decodeID(
                                $doing === 'following'
                                    ? $REQUEST['following_user_id']
                                    : $REQUEST['followers_user_id']
                            );
                            $where = 'WHERE follow'
                                . (
                                    $doing === 'following'
                                        ? ''
                                        : '_followed'
                                )
                                . '_user_id=:user_id';
                            $binds[] = [
                                'param' => ':user_id',
                                'value' => $user_id,
                            ];
                        }

                        break;
                }
                if (! empty($REQUEST['q'])) {
                    $search = new Search();
                    $search->q = $REQUEST['q'];
                    $search->type = $list_request;
                    $search->request = $REQUEST;
                    $search->requester = Login::getUser();
                    $search->build();
                    if (! check_value($search->q)) {
                        throw new Exception('Missing search term', 400);
                    }
                    $where .= $where === '' ? $search->wheres : preg_replace('/WHERE /', ' AND ', $search->wheres, 1);
                    $binds = array_merge($binds ?? [], $search->binds);
                }
                $listing = new Listing(); // TODO: CACHE ARGS
                $listing->setType($list_request);
                $listing->setParams(request(), jsonRequest: true);
                if ($listing->params()['sort'][0] === 'likes' && ! getSetting('enable_likes')) {
                    throw new Exception(code: 403);
                }
                $album_fetch = 0;
                if ($doing === 'get-album-contents' && isset($album['image_count'])) {
                    $album_fetch = min(1000, $album['image_count']);
                    $listing->setParam(
                        items_per_page: $album_fetch,
                        page: 0,
                        limit: $album_fetch,
                        offset: 0,
                        sort: ['date', 'desc'],
                    );
                }
                if (array_key_exists('approved', $REQUEST)) {
                    if (Login::isAdmin() || $logged_user['is_manager']) {
                        $listing->setApproved((int) $REQUEST['approved']);
                    } else {
                        throw new Exception(code: 403);
                    }
                }
                if (isset($category)) {
                    $listing->setCategory($category);
                }
                $home_uids = array_filter(getSetting('homepage_uids') ?? []);
                // Replaces $where, so never for guests behind the private gate
                if ($isHomepageListRequest && ! $handler::cond('private_gate')) {
                    if ($home_uids) {
                        $home_uid_bind = [];
                        foreach ($home_uids as $k => $v) {
                            $home_uid_bind[] = ':user_id_' . $k;
                        }
                        $home_uid_bind = implode(',', $home_uid_bind);
                        $prefix = DB::getFieldPrefix($list_request);
                        $where = 'WHERE ' . $prefix . '_user_id IN(' . $home_uid_bind . ')';
                        if ($home_uids === []) {
                            $where .= ' OR '
                                . $prefix
                                . '_user_id IS NULL';
                        }
                        foreach ($home_uids as $k => $v) {
                            $listing->bind(':user_id_' . $k, $v);
                        }
                    }
                }
                $listing->setWhere($where);
                if (isset($ownerId)) {
                    $ownerId = (int) $ownerId;
                    $listing->setOwner($ownerId);
                    $userIsPrivate = (bool) UserService::getAttribute($ownerId, 'is_private');
                    $is_owner = $logged_user !== [] && $ownerId === $logged_user['id'];
                    if (! $is_owner && ! $handler::cond('content_manager') && $userIsPrivate) {
                        throw new Exception(_s('Invalid content owner request'), 116);
                    }
                }
                $listing->setRequester($logged_user);
                if (in_array($list_request, ['images', 'albums'], true)
                    && (
                        $handler::cond('content_manager')
                        || ($logged_user !== [] && $ownerId === $logged_user['id'])
                    )
                ) {
                    $listing->setTools(true);
                }
                if (! empty($params_hidden)) {
                    $listing->setParamsHidden($params_hidden);
                }
                if ($list_request === 'images' && ! empty($REQUEST['albumid'])) {
                    if (isset($album['privacy'])) {
                        $listing->setPrivacy($album['privacy']);
                    }
                }
                if (isset($binds)) {
                    foreach ($binds as $bind) {
                        $listing->bind($bind['param'], $bind['value']);
                    }
                }
                $listing->setOutputAssoc(true);
                $listing->exec();
                $json_array['status_code'] = 200;
                if ($doing === 'get-album-contents'
                    && isset($album, $album['image_count'])) {
                    $json_array['album'] = array_filter_array($album, ['id', 'creation_ip', 'password', 'user', 'privacy_extra', 'privacy_notes'], 'rest');
                    $contents = [];
                    foreach ($listing->outputAssoc() as $v) {
                        $contents[] = array_filter_array($v, ['title', 'display', 'id_encoded', 'url', 'url_short', 'path_viewer', 'url_viewer', 'filename', 'medium', 'thumb', 'type', 'url_frame'], 'exclusion');
                    }
                    $json_array['is_output_truncated'] = $album['image_count'] > $album_fetch ? 1 : 0;
                    $json_array['contents'] = $contents;
                } else {
                    $json_array['html'] = $listing->htmlOutput($output_tpl);
                }
                $json_array['seekEnd'] = $listing->seekEnd;

                break;
            case 'edit': // EX 3X
                if ($logged_user === []) {
                    throw new Exception(_s('Login needed'), 403);
                }
                $editing_request = $REQUEST['editing'];
                $editing = $editing_request;
                $type = $REQUEST['edit'];
                $ownerId = ! empty($REQUEST['owner']) ? decodeID($REQUEST['owner']) : $logged_user['id'];
                if (! in_array($type, ['image', 'album', 'images', 'albums', 'ip_ban'], true)) {
                    throw new Exception('Invalid edit request', 100);
                }
                if ($editing['id'] == null) {
                    throw new Exception('Missing edit target id', 100);
                }
                $id = decodeID($editing['id']);

                $editing['new_album'] = isset($editing['new_album'])
                    && $editing['new_album'] == 'true';
                $allowed_to_edit = [
                    'image' => ['category_id', 'title', 'tags', 'description', 'album_id', 'nsfw'],
                    'album' => ['name', 'privacy', 'album_id', 'description', 'password'],
                    'ip_ban' => ['ip', 'expires', 'message'],
                ];
                if (Handler::cond('content_manager')) {
                    array_push($allowed_to_edit['album'], 'cta_enable', 'cta');
                }
                $allowed_to_edit['images'] = $allowed_to_edit['image'];
                $allowed_to_edit['albums'] = $allowed_to_edit['album'];
                if ($editing['new_album']) {
                    $new_album = ['new_album', 'album_name', 'album_privacy', 'album_password', 'album_description'];
                    $allowed_to_edit['image'] = array_merge($allowed_to_edit['image'], $new_album);
                    $allowed_to_edit['album'] = array_merge($allowed_to_edit['album'], $new_album);
                }
                $editing = array_filter_array($editing, $allowed_to_edit[$type], 'exclusion');
                if ($handler::cond('forced_private_mode')
                    && in_array($type, ['album', 'image'], true)
                ) {
                    $editing[$type === 'album' ? 'privacy' : 'album_privacy'] = getSetting('website_content_privacy_mode');
                }
                if (isset($editing['album_id']) && $editing['album_id'] !== '') {
                    $editing['album_id'] = decodeID($editing['album_id']);
                    if ($editing['album_id'] === 0) {
                        unset($editing['album_id']);
                    }
                }
                if (count($editing) === 0) {
                    throw new Exception('Invalid edit request', 403);
                }
                switch ($type) {
                    case 'image':
                        $source_image_db = ImageService::getById($id);
                        if ($source_image_db === []) {
                            throw new Exception(code: 404);
                        }
                        if (
                            isset($editing['nsfw'])
                            && $editing['nsfw'] != $source_image_db['image_nsfw']
                            && getSetting('image_lock_nsfw_editing')
                            && ! (Login::isAdmin() || $logged_user['is_manager'])
                        ) {
                            throw new Exception('Invalid request', 403);
                        }
                        if (! $handler::cond('content_manager')
                            && $source_image_db['image_user_id'] !== $logged_user['id']
                        ) {
                            throw new Exception('Invalid content owner request', 101);
                        }
                        if (isset($editing['new_album'])) {
                            if (! $handler::cond('content_manager') && getSetting('akismet')) {
                                Akismet::checkAlbum($editing['album_name'], $editing['album_description'], $source_image_db);
                            }
                            $inserted_album = AlbumService::insert([
                                'name' => $editing['album_name'] ?? null,
                                'user_id' => $source_image_db['image_user_id'] ?? null,
                                'privacy' => $editing['album_privacy'] ?? null,
                                'description' => $editing['album_description'] ?? null,
                                'password' => $editing['album_password'] ?? null,
                            ]);
                            $editing['album_id'] = $inserted_album;
                        }
                        if (! empty($editing['category_id'])
                            && ! array_key_exists($editing['category_id'], $handler::var('categories'))
                        ) {
                            throw new Exception('Invalid category', 102);
                        }
                        unset($editing['album_privacy'], $editing['new_album'], $editing['album_name']);
                        if (! $handler::cond('content_manager')
                            && getSetting('akismet')
                        ) {
                            Akismet::checkImage(
                                title: $editing['title'] ?? null,
                                description: $editing['description'] ?? null,
                                tags: $editing['tags'] ?? null,
                                source_db: $source_image_db
                            );
                        }
                        ImageService::update($id, $editing, $requester);
                        $image_edit_db = ImageService::getById($id);
                        if ($image_edit_db === []) {
                            throw new LogicException(
                                message('Missing image')
                            );
                        }
                        if ($source_image_db['image_album_id'] !== $image_edit_db['image_album_id'] && $image_edit_db['image_album_id']) {
                            global $image_album_slice, $image_id;
                            $image_album_slice = ImageService::getAlbumSlice($id, (int) $image_edit_db['image_album_id'], 2);
                            $image_id = $image_edit_db['image_id'];
                        }
                        $album_id = $image_edit_db['image_album_id'];
                        $json_array['status_code'] = 200;
                        $json_array['success'] = [
                            'code' => 200,
                        ];
                        $json_array['editing'] = $editing_request;
                        $json_array['image'] = ImageService::formatArray($image_edit_db, true);
                        $json_array['image']['description_html'] = rich_text_html(
                            $image_edit_db['image_description'] ?? null,
                            ! ($json_array['image']['user']['is_admin'] ?? false)
                        );
                        if (isset($image_album_slice)) {
                            // Add the album URL to the slice
                            $image_album_slice['url'] = AlbumService::getUrl(encodeID((int) $album_id));
                            ob_start();
                            require_theme_file('snippets/image_album_slice');
                            $html = ob_get_contents();
                            ob_end_clean();
                            $json_array['image']['album']['slice'] = [
                                'next' => $image_album_slice['next']['path_viewer'] ?? '',
                                'prev' => $image_album_slice['prev']['path_viewer'] ?? '',
                                'html' => $html,
                            ];
                        } elseif (isset($json_array['image']['album'])) {
                            $json_array['image']['album']['slice'] = null;
                        }
                        if (! isset($json_array['image']['album']['id_encoded'])) {
                            $streamName = isset($json_array['image']['user']['username'])
                                ? UserService::getStreamName($json_array['image']['user']['username'])
                                : '';
                            $json_array['image']['album'] = [
                                'id_encoded' => '',
                                'privacy' => 'public',
                                'url' => $json_array['image']['user']['url'] ?? '',
                                'name' => $streamName,
                                'name_truncated_html' => safe_html(truncate($streamName, 28)),
                                'slice' => null,
                            ];
                        }

                        break;
                    case 'album':
                        $source_album_db = AlbumService::getById(
                            id: $id,
                            pretty: false
                        );
                        if ($source_album_db === []) {
                            throw new Exception(code: 404);
                        }
                        if (! $handler::cond('content_manager') && $source_album_db['album_user_id'] !== $logged_user['id']) {
                            throw new Exception('Invalid content owner request', 102);
                        }
                        if (isset($editing['album_id']) || isset($editing['new_album'])) {
                            $album_move = true;
                            if (isset($editing['new_album'])) {
                                if (! $handler::cond('content_manager') && getSetting('akismet')) {
                                    Akismet::checkAlbum($editing['album_name'], $editing['album_description'], $source_album_db);
                                }
                                $editing['album_id'] = AlbumService::insert([
                                    'name' => $editing['album_name'],
                                    'user_id' => $source_album_db['album_user_id'],
                                    'privacy' => $editing['album_privacy'],
                                    'description' => $editing['album_description'],
                                    'password' => $editing['album_password'],
                                ]);
                            } else {
                                if ($editing['album_id'] === '') {
                                    $editing['album_id'] = null;
                                }
                            }
                            // Note: Includes move album to album
                            AlbumService::moveContents($id, $editing['album_id']);
                        } else {
                            unset($editing['album_privacy'], $editing['new_album'], $editing['album_name']);
                            if (! $handler::cond('content_manager') && getSetting('akismet')) {
                                Akismet::checkAlbum($editing['name'], $editing['description'], $source_album_db);
                            }
                            AlbumService::update($id, $editing);
                        }
                        $album_edited = AlbumService::getById((int) ($editing['album_id'] ?? $id));
                        if ($album_edited === []) {
                            throw new Exception("Edited album doesn't exists", 100);
                        }
                        $json_array['status_code'] = 200;
                        $json_array['success'] = [
                            'message' => _s('%s edited', _s('Content')),
                            'code' => 200,
                        ];
                        $json_array['album'] = $album_edited;
                        $json_array['album']['description_html'] = rich_text_html(
                            $album_edited['description'] ?? null,
                            ! ($album_edited['user']['is_admin'] ?? false)
                        );
                        if (isset($album_move)) {
                            $json_array['old_album'] = AlbumService::formatArray(
                                AlbumService::getById(id: $id, pretty: false),
                                true
                            );
                            $json_array['album']['html'] = Listing::getAlbumHtml($album_edited['id'] ?? '');
                            $json_array['old_album']['html'] = Listing::getAlbumHtml($id);
                        }

                        break;
                    case 'ip_ban':
                        if (! $handler::cond('content_manager')) {
                            throw new Exception('Invalid content owner request', 108);
                        }
                        $id = $REQUEST['editing']['id'];
                        IpBanService::validateIP($editing['ip']);
                        if (! empty($editing['expires'])
                            && ! preg_match('/^\d{4}\-\d{2}\-\d{2} \d{2}:\d{2}:\d{2}$/', $editing['expires'])
                        ) {
                            throw new Exception('Invalid expiration date format', 102);
                        }

                        try {
                            if (empty($editing['expires'])) {
                                $editing['expires'] = null;
                            }
                            $editing = array_merge($editing, [
                                'expires_gmt' => $editing['expires'] == null
                                    ? null
                                    : gmdate('Y-m-d H:i:s', strtotime($editing['expires'])),
                            ]);
                            if (! IpBanService::update([
                                'id' => $id,
                            ], $editing)) {
                                throw new Exception('Failed to edit IP ban', 400);
                            }
                            $json_array['status_code'] = 200;
                            $json_array['success'] = [
                                'message' => 'IP ban edited',
                                'code' => 200,
                            ];
                            $json_array['ip_ban'] = IpBanService::getSingle([
                                'id' => $id,
                            ]);
                        } catch (Exception $throwable) {
                            $json_array = [
                                'status_code' => 403,
                                'error' => [
                                    'message' => $throwable->getMessage(),
                                    $throwable->getCode(),
                                ],
                            ];

                            break;
                        }

                        break;
                }

                break;
            case 'add-user':
                if (! Login::isAdmin()) {
                    throw new Exception(code: 403);
                }
                $user = $REQUEST['user'];
                foreach (['username', 'email', 'password', 'role'] as $v) {
                    if (($user[$v] ?? '') === '') {
                        throw new Exception(_s('Missing values'), 100);
                    }
                }
                if (! UserService::isValidUsername($user['username'])) {
                    throw new Exception(_s('Invalid username'), 101);
                }
                if (! filter_var($user['email'], FILTER_VALIDATE_EMAIL)) {
                    throw new Exception(_s('Invalid email'), 102);
                }
                if (! preg_match('/' . Settings::USER_PASSWORD_PATTERN . '/', $user['password'] ?? '')) {
                    throw new Exception(_s('Invalid password'), 103);
                }
                if (! in_array($user['role'], ['user', 'manager', 'admin'], true)) {
                    throw new Exception(_s('Invalid role'), 104);
                }
                if (DB::get('users', [
                    'username' => $user['username'],
                ])) {
                    throw new Exception(_s('Username already being used'), 200);
                }
                if (DB::get('users', [
                    'email' => $user['email'],
                ])) {
                    throw new Exception(_s('Email already being used'), 200);
                }
                $is_manager = 0;
                $is_admin = 0;
                switch ($user['role']) {
                    case 'manager':
                        $is_manager = 1;

                        break;
                    case 'admin':
                        $is_admin = 1;

                        break;
                }
                $add_user = UserService::insert([
                    'username' => $user['username'],
                    'email' => $user['email'],
                    'is_admin' => $is_admin,
                    'is_manager' => $is_manager,
                ]);
                if ($add_user) {
                    Login::addPassword($add_user, $user['password'], false);
                }
                $json_array['status_code'] = 200;
                $json_array['success'] = [
                    'code' => 200,
                ];

                break;
            case 'add-ip_ban':
                if (! $handler::cond('content_manager')) {
                    throw new Exception(code: 403);
                }
                $ip_ban = array_filter_array($REQUEST['ip_ban'], ['ip', 'expires', 'message'], 'exclusion');
                IpBanService::validateIP($ip_ban['ip']);
                if (! empty($ip_ban['expires'])
                    && ! preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$/', $ip_ban['expires'])
                ) {
                    throw new Exception('Invalid expiration date format', 102);
                }

                try {
                    if (IpBanService::getSingle([
                        'ip' => $ip_ban['ip'],
                    ]) !== []) {
                        throw new Exception(_s('IP address already banned'), 103);
                    }
                    if (empty($ip_ban['expires'])) {
                        $ip_ban['expires'] = null;
                    }
                    $ip_ban = array_merge($ip_ban, [
                        'date' => datetime(),
                        'date_gmt' => datetimegmt(),
                        'expires_gmt' => $ip_ban['expires'] == null
                            ? null
                            : gmdate('Y-m-d H:i:s', strtotime($ip_ban['expires'])),
                    ]);
                    $add_ip_ban = IpBanService::insert($ip_ban);
                } catch (Exception $throwable) {
                    $json_array = [
                        'status_code' => 403,
                        'error' => [
                            'message' => $throwable->getMessage(),
                            $throwable->getCode(),
                        ],
                    ];

                    break;
                }
                $json_array['status_code'] = 200;
                $json_array['success'] = [
                    'message' => 'IP ban added',
                    'code' => 200,
                ];
                $json_array['ip_ban'] = IpBanService::getSingle([
                    'id' => $add_ip_ban,
                ]);

                break;
            case 'edit-category':
            case 'flag-safe':
            case 'flag-unsafe':
                if ($logged_user === []) {
                    throw new Exception(_s('Login needed'), 403);
                }
                $editing = $REQUEST['editing'];
                $ownerId = $logged_user['id'];
                $ids = [];
                foreach ($editing['ids'] as $id) {
                    $ids[] = decodeID($id);
                }
                $images = ImageService::getMultiple($ids);
                $images_ids = [];
                foreach ($images as $image) {
                    if (! $handler::cond('content_manager')
                        && $image['image_user_id'] !== $logged_user['id']
                    ) {
                        continue;
                    }
                    $images_ids[] = $image['image_id'];
                }
                if (! $images_ids) {
                    throw new Exception('Invalid content owner request', 111);
                }
                $prop = null;
                $message = '';
                switch ($doing) {
                    case 'flag-safe':
                    case 'flag-unsafe':
                        if (getSetting('image_lock_nsfw_editing')
                            && ! (Login::isAdmin() || $logged_user['is_manager'])
                        ) {
                            throw new Exception('Invalid request', 403);
                        }
                        $query_field = 'nsfw';
                        $prop = (int) ($editing['nsfw'] ?? 0);
                        $prop = intval($prop === 1);
                        $message = 'Content flag changed';

                        break;
                    case 'edit-category':
                        $query_field = 'category_id';
                        $prop = $editing['category_id'] ?: null;
                        $message = 'Content category edited';

                        break;
                }
                if (! isset($query_field)) {
                    throw new Exception('Invalid request', 403);
                }
                $db = DB::getInstance();
                $db->query('UPDATE `' . DB::getTable('images') . '` SET `image_' . $query_field . '`=:prop WHERE `image_id` IN (' . implode(',', $images_ids) . ')');
                $db->bind(':prop', $prop);
                $db->exec();
                Listing::deleteTypeIdCache(CacheType::IMAGE, ...$images_ids);
                $json_array['status_code'] = 200;
                $json_array['success'] = [
                    'message' => $message,
                    'code' => 200,
                ];
                if ($query_field === 'category_id') {
                    $json_array['category_id'] = $prop;
                }

                break;
            case 'move':
            case 'create-album':
                $type = $REQUEST['type'];
                if (! in_array($type, ['images', 'album', 'albums'], true)) {
                    throw new Exception('Invalid album ' . ($doing === 'move' ? 'move' : 'create') . ' request', 100);
                }
                $album = $REQUEST['album'];
                $album['new'] = $album['new'] == 'true';
                if ($logged_user === [] && $album['new'] === false) {
                    throw new Exception('Invalid request', 403);
                }
                if ($logged_user === [] && ! empty($album['parent_id'])) {
                    throw new Exception('Invalid parent album owner', 403);
                }
                $ownerId = ! empty($REQUEST['owner'])
                    ? decodeID($REQUEST['owner'])
                    : ($logged_user['id'] ?? null);
                if (! $handler::cond('content_manager') && $ownerId !== ($logged_user['id'] ?? null)) {
                    throw new Exception('Invalid content owner request', 112);
                }

                if ($handler::cond('forced_private_mode')) {
                    $album['privacy'] = getSetting('website_content_privacy_mode');
                }
                if (! $handler::cond('content_manager') && getSetting('akismet') && $album['new']) {
                    Akismet::checkAlbum(
                        $album['name'],
                        $album['description'],
                        $logged_user !== [] && $ownerId === $logged_user['id']
                            ? $logged_user_source_db
                            : null
                    );
                }
                // TODO: Empty albums left behind: when album[new]=true, the album is inserted before the IDs are checked. A request that then fails, such as a guest with no matching guest_images, a 403 from addImages or a 422 from moveContents, leaves an empty album behind.
                $album_id = $album['new']
                    ? AlbumService::insert([
                        'name' => $album['name'],
                        'user_id' => $ownerId,
                        'privacy' => $album['privacy'],
                        'description' => $album['description'],
                        'password' => $album['password'] ?? null,
                        'parent_id' => isset($album['parent_id'])
                            ? decodeID($album['parent_id'])
                            : null,
                    ])
                    : decodeID($album['id']);
                $album_db = AlbumService::getById(id: $album_id, pretty: false);
                if (! $album['new']
                    && $album_db !== []
                    && $album_db['album_user_id'] !== ($logged_user['id'] ?? 0)
                    && ! $handler::cond('content_manager')
                ) {
                    throw new Exception('Invalid content owner request', 104);
                }
                if (isset($album['ids']) && is_array($album['ids'])) {
                    if (count($album['ids']) === 0) {
                        throw new Exception('Invalid source album ids ' . ($doing === 'move' ? 'move' : 'create') . ' request', 100);
                    }
                    $ids = [];
                    foreach ($album['ids'] as $id) {
                        $ids[] = decodeID($id);
                    }
                }
                if (! empty($ids) && is_array($ids)) {
                    if ($type === 'images') {
                        if ($logged_user === []) {
                            $ids = ImageService::filterGuestImages(...$ids);
                            if ($ids === []) {
                                throw new Exception('Invalid content owner request', 104);
                            }
                        }
                        AlbumService::addImages(
                            $album_db === []
                                ? null
                                : (int) $album_db['album_id'],
                            $ownerId,
                            ...$ids
                        );
                    } else {
                        $album_move = true;
                        // Empty album id targets the stream (root)
                        $target_album_id = ! $album['new'] && ($album['id'] ?? '') === ''
                            ? null
                            : $album_id;
                        $albums = AlbumService::getMultiple($ids);
                        $albums_ids = [];
                        foreach ($albums as $album) {
                            if (! $handler::cond('content_manager') && $album['album_user_id'] !== $ownerId) {
                                continue;
                            }
                            $albums_ids[] = $album['album_id'];
                        }
                        if (! $albums_ids) {
                            throw new Exception('Invalid content owner request', 105);
                        }
                        AlbumService::moveContents($albums_ids, $target_album_id);
                    }
                }
                $album_move_db = isset($album_db['album_id'])
                    ? AlbumService::getById(id: (int) $album_db['album_id'], pretty: false)
                    : UserService::getStreamAlbum($ownerId);
                $json_array['status_code'] = 200;
                $json_array['success'] = [
                    'message' => 'Content added to album',
                    'code' => 200,
                ];
                if ($album_move_db !== []) {
                    $json_array['album'] = AlbumService::formatArray($album_move_db, true);
                    $json_array['album']['html'] = Listing::getAlbumHtml($album_move_db['album_id']);
                }
                if ($type === 'albums') {
                    $json_array['albums_old'] = [];
                    foreach ($albums_ids ?? [] as $album_id) {
                        $album_id = (int) $album_id;
                        $album_item = AlbumService::formatArray(
                            AlbumService::getById(id: $album_id, pretty: false),
                            true
                        );
                        $album_item['html'] = Listing::getAlbumHtml($album_id);
                        $json_array['albums_old'][] = $album_item;
                    }
                }

                break;
            case 'delete':
                if ($logged_user === []) {
                    throw new Exception(_s('Login needed'), 403);
                }
                $deleting = $REQUEST['deleting'] ?? null;
                $type = $REQUEST['delete'] ?? null;
                if ($type == null) {
                    throw new Exception('Invalid delete request', 100);
                }
                if (! $handler::cond('content_manager')
                    && ! getSetting('enable_user_content_delete')
                    && (starts_with('image', $type) || starts_with('album', $type))
                ) {
                    throw new Exception('Forbidden action', 403);
                }
                $ownerId = isset($REQUEST['owner'])
                    ? decodeID($REQUEST['owner'])
                    : $logged_user['id'];
                $multiple = ($REQUEST['multiple'] ?? null) == 'true';
                $single = ($REQUEST['single'] ?? null) == 'true';
                if (! $multiple) {
                    $single = true;
                }
                if (in_array($type, ['avatar', 'background', 'user', 'ip_ban', 'api_key', 'two_factor'], true)
                    && ! $handler::cond('content_manager')
                    && $ownerId !== $logged_user['id']
                ) {
                    throw new Exception('Invalid content owner request', 113);
                }
                if (in_array($type, ['avatar', 'background'], true)) {
                    UserService::deletePicture(
                        $ownerId === $logged_user['id']
                            ? $logged_user : $ownerId,
                        $type,
                        $requester
                    );
                    $json_array['status_code'] = 200;
                    $json_array['success'] = [
                        'message' => 'Profile background deleted',
                        'code' => 200,
                    ];

                    break;
                }
                if ($type === 'two_factor') {
                    $userTarget = intval(
                        $ownerId === $logged_user['id']
                            ? $logged_user['id']
                            : $ownerId
                    );
                    UserService::assertCanEdit($userTarget, $requester);
                    if (! TwoFactor::hasFor($userTarget)) {
                        $status_code = 404;
                        $message = 'Two-factor not enabled';
                    } else {
                        TwoFactor::delete($userTarget, $requester);
                        $status_code = 200;
                        $message = 'Two-factor deleted';
                    }
                    $json_array['status_code'] = $status_code;
                    $json_array['success'] = [
                        'message' => $message,
                        'code' => $status_code,
                    ];

                    break;
                }
                if ($type === 'api_key') {
                    $userTarget = intval(
                        $ownerId === $logged_user['id']
                            ? $logged_user['id']
                            : $ownerId
                    );
                    UserService::assertCanEdit($userTarget, $requester);
                    $apiKey = ApiKey::getUserKey($userTarget);
                    if ($apiKey !== []) {
                        ApiKey::delete($apiKey['id'], $userTarget, $requester);
                    }
                    $json_array['status_code'] = 200;
                    $json_array['success'] = [
                        'message' => 'API key deleted',
                        'code' => 200,
                    ];

                    break;
                }
                if ($type === 'user') {
                    $delete_user_id = $ownerId === $logged_user['id']
                        ? $logged_user
                        : $ownerId;
                    $delete_user = UserService::getSingle($delete_user_id);
                    if ($delete_user === []) {
                        throw new Exception(code: 404);
                    }
                    if ($delete_user['is_manager']
                        && ! $requester->hasPermission(ManagerPermission::Delete)
                    ) {
                        throw new Exception(code: 403);
                    }
                    if ($delete_user['is_admin']
                        && ! $requester->hasPermission(AdminPermission::Delete)
                    ) {
                        throw new Exception(code: 403);
                    }
                    UserService::delete($delete_user_id);

                    break;
                }
                if ($single) {
                    if (($deleting['id'] ?? null) == null) {
                        throw new Exception('Missing delete target id', 100);
                    }
                } else {
                    if (is_array($deleting['ids']) && count($deleting['ids']) === 0) {
                        throw new Exception('Missing delete target ids', 100);
                    }
                }
                if ($type === 'ip_ban') {
                    $ipBanDelete = IpBanService::delete(
                        [
                            'id' => $deleting['id'],
                        ],
                        $requester
                    );
                    if (! $ipBanDelete) {
                        throw new Exception('Error deleting IP ban', 400);
                    }

                    break;
                }
                if (! in_array($type, ['image', 'album', 'images', 'albums'], true)) {
                    throw new Exception('Invalid delete request', 100);
                }
                $db_field_prefix = in_array($type, ['image', 'images'], true)
                    ? 'image'
                    : 'album';
                switch ($type) {
                    case 'image':
                    case 'images':
                        $Class_fn = ImageService::class;

                        break;
                    case 'album':
                    case 'albums':
                        $Class_fn = AlbumService::class;

                        break;
                }
                if (! isset($Class_fn)) {
                    throw new Exception('Invalid delete request', 100);
                }
                if ($single) {
                    if (($deleting['id'] ?? '') === '') {
                        throw new Exception('Missing delete target id', 100);
                    }
                    $id = decodeID($deleting['id']);

                    $content_db = $Class_fn::getById($id, false, false);
                    if ($content_db) {
                        if (! $handler::cond('content_manager')
                            && $content_db[$db_field_prefix . '_user_id'] != $logged_user['id']
                        ) {
                            throw new Exception('Invalid content owner request', 114);
                        }
                        $delete = $Class_fn::delete($id);
                    } else {
                        throw new Exception("Content doesn't exists", 100);
                    }
                    $affected = $delete;
                } else {
                    if (! is_array($deleting['ids'])) {
                        throw new Exception('Expecting ids array values, ' . gettype($deleting['ids']) . ' given', 100);
                    }
                    $ids = [];
                    foreach ($deleting['ids'] ?? [] as $id) {
                        $ids[] = decodeID($id);
                    }
                    $contents_db = $Class_fn::getMultiple($ids);
                    $owned_ids = [];
                    foreach ($contents_db as $content_db) {
                        if (! $handler::cond('content_manager') and $content_db[$db_field_prefix . '_user_id'] !== $logged_user['id']) {
                            continue;
                        }
                        if (isset($content_db[$db_field_prefix . '_id'])) {
                            $owned_ids[] = $content_db[$db_field_prefix . '_id'];
                        }
                    }
                    if (! $owned_ids) {
                        throw new Exception('Invalid content owner request', 106);
                    }
                    $delete = $Class_fn::deleteMultiple($owned_ids);
                    $affected = $delete;
                }
                $json_array['success'] = [
                    'message' => ucfirst($type) . ' deleted',
                    'code' => 200,
                    'affected' => $affected,
                ];

                break;
            case 'disconnect':
                if ($logged_user === []) {
                    throw new Exception(_s('Login needed'), 403);
                }
                $disconnect = strtolower($REQUEST['disconnect']);
                $disconnect_label = ucfirst($disconnect);
                $user_id = $REQUEST['user_id']
                    ? decodeID($REQUEST['user_id'])
                    : null; // Optional param (allow admin to disconnect any user)
                if (! Login::isAdmin() && $user_id && $user_id !== $logged_user['id']) {
                    throw new Exception('Invalid request', 403);
                }
                $user = ! $user_id ? $logged_user : UserService::getSingle($user_id);
                $login_connection = $user['login'][$disconnect] ?? false;
                $providersEnabled = Login::getProviders('enabled');
                if (! array_key_exists($disconnect, $providersEnabled)) {
                    throw new Exception('Invalid disconnect value', 10);
                }
                if (! $login_connection) {
                    throw new Exception("Login connection doesn't exists", 11);
                }
                if ($user['connections_count'] === 1
                    && ! Login::hasPassword($user_id)
                ) {
                    throw new Exception(_s('Add a password or another social connection before deleting %s', $disconnect_label), 12);
                }
                $user_social_conn = 0;
                foreach (array_keys($providersEnabled) as $k) {
                    if (array_key_exists($k, $user['login'])) {
                        ++$user_social_conn;
                    }
                }
                if ($user_social_conn === 1
                    && Login::hasPassword($user['id'])) {
                    if (getSetting('require_user_email_confirmation')
                        && ! $user['email']) {
                        throw new Exception(_s('Add an email or another social connection before deleting %s', $disconnect_label), 12);
                    }
                }
                $loginCookie = 'cookie_' . $disconnect;
                Login::deleteCookies($loginCookie, [
                    'user_id' => $user['id'],
                ]);
                $delete_connection = Login::deleteConnection($disconnect, $user['id']);
                if ($delete_connection) {
                    if (in_array($disconnect, ['twitter', 'facebook'], true)) {
                        UserService::update(
                            $user['id'],
                            [
                                $disconnect . '_username' => null,
                            ]
                        );
                    }
                    $json_array['success'] = [
                        'message' => _s('%s has been disconnected.', $disconnect_label),
                        'code' => 200,
                        'redirect' => '',
                    ];
                    if ($loginCookie === Login::getSession()['type']) {
                        $config = [
                            'callback' => get_public_url('connect/' . $disconnect) . '/',
                            'providers' => [],
                        ];
                        $config['providers'][$disconnect] = [
                            'enabled' => $providersEnabled[$disconnect]['is_enabled'],
                            'keys' => [
                                'id' => $providersEnabled[$disconnect]['key_id'],
                                'secret' => $providersEnabled[$disconnect]['key_secret'],
                            ],
                        ];
                        $session = new HybridauthSession();
                        $hybridauth = new Hybridauth(config: $config, storage: $session);
                        $adapter = $hybridauth->getAdapter($disconnect);
                        if ($adapter->isConnected()) {
                            $adapter->disconnect();
                        }
                        $session->clear();
                        $json_array['success']['redirect'] = get_base_url('login');
                    }
                } else {
                    throw new Exception('Error deleting connection', 666);
                }

                break;
            case 'follow':
            case 'unfollow':
                if ($logged_user === []
                    || ! getSetting('enable_followers')
                    || (bool) $logged_user['is_private']
                ) {
                    throw new Exception('Invalid request', 403);
                }
                $follow_array = [
                    'user_id' => $logged_user['id'],
                    'followed_user_id' => decodeID($REQUEST[$doing]['id']),
                ];
                $followed_user = UserService::getSingle($follow_array['followed_user_id']);
                if ($followed_user === []
                    || (! (Login::isAdmin() || Login::isManager()) && $followed_user['is_private'])
                ) {
                    throw new Exception(code: 404);
                }
                $return = $doing === 'follow'
                    ? FollowService::insert(...$follow_array)
                    : FollowService::delete(...$follow_array);
                if ($return) {
                    unset($return['id']);
                    $json_array['success'] = [
                        'code' => 200,
                    ];
                    $json_array['user_followed'] = $return;
                }

                break;
            case 'album-cover-set':
            case 'album-cover-unset':
                if ($logged_user === []) {
                    throw new Exception('Invalid request', 403);
                }
                $image_pub_id = $POST[$doing]['image_id'];
                $album_pub_id = $POST[$doing]['album_id'];
                $image_id = decodeID($image_pub_id);
                $album_id = decodeID($album_pub_id);
                $image = ImageService::getById(id: $image_id, pretty: true);
                if ($image === []) {
                    throw new LogicException(
                        message('Missing image')
                    );
                }
                $album = AlbumService::getById($album_id);
                if ($image['album']['id'] !== ($album['id'] ?? 0)) {
                    throw new Exception(code: 422);
                }
                if (isset($logged_user['id'])) {
                    $isLoggedOwner = ($image['user']['id'] ?? null) === $logged_user['id']
                        || ($album['user']['id'] ?? null) === $logged_user['id'];
                } else {
                    $isLoggedOwner = false;
                }
                if (! $handler::cond('content_manager') && ! $isLoggedOwner) {
                    throw new Exception('Invalid content owner request', 101);
                }
                AlbumService::update($album_id, [
                    'cover_id' => $doing === 'album-cover-unset' ? null : $image_id,
                ]);
                $json_array['success'] = [
                    'code' => 200,
                ];

                break;
            case 'like':
            case 'dislike':
                if ($logged_user === [] || ! getSetting('enable_likes')) {
                    throw new Exception('Invalid request', 403);
                }
                $likeArgs = [
                    'contentId' => decodeID($REQUEST[$doing]['id']),
                    'contentType' => $REQUEST[$doing]['object'],
                    'requester' => $requester,
                ];
                $return = $doing === 'like'
                    ? LikeService::insert(...$likeArgs)
                    : LikeService::delete(...$likeArgs);
                if ($return) {
                    $return['id_encoded'] = encodeID((int) $return['id']);
                    unset($return['id']);
                    $json_array['success'] = [
                        'code' => 200,
                    ];
                    $json_array['content'] = $return;
                }

                break;
            case 'migrateStorage':
                if (! Login::isAdmin()) {
                    throw new Exception('Invalid request', 403);
                }
                $res = StorageService::migrateStorage($REQUEST['sourceStorageId'], $REQUEST['targetStorageId']);
                $json_array['success'] = [
                    'message' => $res,
                    'code' => 200,
                ];

                break;
            case 'notifications':
                if ($logged_user === []) {
                    throw new Exception('Invalid request', 403);
                }
                $notification_array = [
                    'user_id' => $logged_user['id'],
                ];
                $notifications = Notification::get($notification_array);
                Notification::markAsRead($notification_array);
                $json_array['status_code'] = 200;
                if ($notifications !== []) {
                    $json_array['html'] = '';
                    $template = '<li%class>%avatar<span class="notification-text">%message</span><span class="how-long-ago">%how_long_ago</span></li>';
                    $avatar_src_tpl = [
                        0 => '<span class="user-image default-user-image"><span class="icon fas fa-user-circle"></span></span>',
                        1 => '<img class="user-image" src="%user_avatar_url" alt="%user_name_short_html">',
                    ];
                    $avatar_tpl = [
                        0 => $avatar_src_tpl[0],
                        1 => '<a href="%user_url">%user_avatar</a>',
                    ];
                    foreach ($notifications as $k => $v) {
                        $content_type = $v['content_type'];
                        switch ($v['type']) {
                            case 'like':
                                $message = _s('%u liked your %t %c', [
                                    '%t' => _s($content_type),
                                    '%c' => '<a href="' . $v[$content_type]['url_short'] . '">'
                                        . $v[$content_type][($content_type === 'image' ? 'title' : 'name')
                                        . '_truncated_html'] . '</a>',
                                ]);

                                break;
                            case 'follow':
                                $message = _s('%u is now following you');

                                break;
                        }
                        if (! isset($v['user']['id'])) {
                            continue;
                        }
                        $v['message'] = strtr($message ?? '', [
                            '%u' => $v['user']['is_private']
                                ? _s('A private user')
                                : ('<a href="' . $v['user']['url'] . '">' . $v['user']['name_short_html'] . '</a>'),
                        ]);
                        if ($v['user']['is_private']) {
                            $avatar = $avatar_tpl[0];
                        } else {
                            $avatar = strtr($avatar_tpl[1], [
                                '%user_url' => $v['user']['url'],
                                '%user_avatar' => strtr($avatar_src_tpl[isset($v['user']['avatar']) ? 1 : 0], [
                                    '%user_avatar_url' => $v['user']['avatar']['url'] ?? '',
                                    '%user_name_short_html' => $v['user']['name_short_html'],
                                ]),
                            ]);
                        }
                        $json_array['html'] .= strtr($template, [
                            '%class' => ! $v['is_read'] ? ' class="new"' : null,
                            '%avatar' => $avatar,
                            '%user_url' => $v['user']['url'],
                            '%message' => $v['message'],
                            '%how_long_ago' => time_elapsed_string($v['date_gmt']),
                        ]);
                    }
                    unset($content_type);
                } else {
                    $json_array['html'] = null;
                }

                break;
            case 'importStats':
            case 'importEdit':
            case 'importDelete':
            case 'importReset':
            case 'importResume':
                if (($REQUEST['id'] ?? null) == null) {
                    throw new Exception('Missing id parameter', 100);
                }
                $import->id = (int) $REQUEST['id']; // @phpstan-ignore-line
                $import->get(); // @phpstan-ignore-line

                break;
            case 'paletteSet':
                if ($logged_user === [] || ! getSetting('theme_palette_user_select')) {
                    throw new Exception('Invalid request', 403);
                }
                $palette_id = (int) $REQUEST['palette_id'];
                if (! array_key_exists($palette_id, Palettes::HANDLES)) {
                    throw new Exception('Invalid palette id', 100);
                }
                UserService::update(
                    $logged_user['id'],
                    [
                        'palette_id' => $palette_id,
                    ]
                );
                $json_array['status_code'] = 200;
                $logged_user = UserService::getSingle($logged_user['id']);
                $json_array['palette_id'] = (int) $logged_user['palette_id'];

                break;
            case 'approve':
                if (! (Login::isAdmin() || $logged_user['is_manager'])) {
                    throw new Exception('Invalid request', 403);
                }
                $approve_ids = [];
                $approving = $REQUEST['approving'];
                if (($REQUEST['multiple'] ?? null) == 'true') {
                    $approve_ids = $approving['ids'];
                } else {
                    $approve_ids = [$approving['id']];
                }
                if ($approve_ids === []) {
                    throw new Exception('Missing approve target ids', 600);
                }
                $ids = [];
                foreach ($approve_ids as $value) {
                    $ids[] = decodeID($value);
                }
                $affected = DB::queryExecute(sprintf('UPDATE ' . DB::getTable('images') . ' SET image_is_approved = 1 WHERE image_id IN (%s)', implode(',', $ids)));
                $json_array['status_code'] = 200;
                $json_array['affected'] = $affected;

                break;
            case 'user_ban':
            case 'user_unban':
                if (! $handler::cond('content_manager')) {
                    throw new Exception('Invalid content owner request', 108);
                }
                $user_id = decodeID($REQUEST[$doing]['user_id'] ?? '');
                if ($user_id === 0) {
                    throw new Exception('Invalid user id', 109);
                }
                $user = UserService::getSingle($user_id);
                if ($user === []) {
                    throw new Exception(code: 404);
                }
                if (! $requester->hasPermission(UserPermission::Edit)) {
                    throw new Exception(code: 403);
                }
                if ($user['is_manager']
                    && ! $requester->hasPermission(ManagerPermission::Edit)
                ) {
                    throw new Exception(code: 403);
                }
                if ($user['is_admin']
                    && ! $requester->hasPermission(AdminPermission::Edit)
                ) {
                    throw new Exception(code: 403);
                }
                UserService::update(
                    $user_id,
                    [
                        'status' => $doing === 'user_ban' ? 'banned' : 'valid',
                    ]
                );
                $json_array['status_code'] = 200;

                break;
            case 'set-license-key':
                if (env()['CHEVERETO_CONTEXT'] === 'saas') {
                    throw new Exception(code: 404);
                }
                if (! Login::isAdmin()) {
                    throw new Exception(code: 403);
                }
                $licenseKey = trim($POST['key'] ?? '');
                if ($licenseKey !== '') {
                    $check = fetch_url(
                        url: 'https://chevereto.com/api/license/check',
                        options: [
                            CURLOPT_POSTFIELDS => http_build_query(
                                [
                                    'license' => $licenseKey,
                                ]
                            ),
                        ]
                    );
                    $check = json_decode($check);
                    if (isset($check->error)) {
                        throw new Exception(
                            $check->error->message,
                            $check->error->code
                        );
                    }
                    $checkVersion = $check->data->version;
                    if (version_compare($checkVersion, '4', '>=') === false) {
                        throw new Exception(
                            _s(
                                'Chevereto V%s license key detected. A Chevereto V%r license key is required.',
                                [
                                    '%s' => $checkVersion,
                                    '%r' => '4',
                                ]
                            ),
                            403
                        );
                    }
                }
                touch(PATH_APP_LICENSE_KEY);
                $licenseContents = "<?php return '{$licenseKey}';";
                if (file_put_contents(PATH_APP_LICENSE_KEY, $licenseContents) !== false) {
                    $json_array['status_code'] = 200;
                    $licenseAction = $licenseKey === ''
                        ? _s('License key removed')
                        : _s('License key updated');
                    $json_array['success'] = [
                        'message' => $licenseAction,
                        'code' => 200,
                    ];
                } else {
                    throw new Exception('Error updating license key', 500);
                }

                break;
            case 'deny':
                throw new Exception(code: 403);
            default: // EX X
                throw new Exception(
                    ! check_value($doing)
                        ? 'empty action'
                        : "invalid action {$doing}",
                );
        }
        if (isset($import->id)) {
            switch ($doing) {
                case 'importStats':
                    $json_array['status_code'] = 200;
                    $json_array['import'] = $import->parsedImport;

                    break;
                case 'importEdit':
                    if ($REQUEST['values'] === false) {
                        throw new Exception('Missing values parameter', 101);
                    }
                    if (is_array($REQUEST['values']) === false) {
                        throw new Exception('Expecting array values', 102);
                    }
                    $status = $REQUEST['values']['status'] ?? null;
                    if (! in_array($status, ['working', 'paused', 'canceled'], true)) {
                        throw new Exception('Invalid status value', 103);
                    }
                    $import->edit([
                        'status' => $status,
                    ]);
                    $import->get();
                    $json_array['import'] = $import->parsedImport;
                    $json_array['status_code'] = 200;

                    break;
                case 'importReset':
                    $import->reset();
                    $json_array['import'] = $import->parsedImport;
                    $json_array['status_code'] = 200;

                    break;
                case 'importResume':
                    $import->resume();
                    $json_array['import'] = $import->parsedImport;
                    $json_array['status_code'] = 200;

                    break;
                case 'importDelete':
                    $import->delete();
                    $json_array['status_code'] = 200;
                    $json_array['import'] = $import->parsedImport;

                    break;
            }
        }
        if (isset($json_array['success'])
            && ! isset($json_array['status_code'])
        ) {
            $json_array['status_code'] = 200;
        }
        $json_array['request'] = $REQUEST;
    } catch (Throwable $throwable) {
        $throwableHandler = throwableHandler($throwable);
        $docInternal = new PlainDocument($throwableHandler);
        if ($throwable->getCode() < 100 || $throwable->getCode() >= 500) {
            writers()->error()
                ->write($docInternal->__toString() . "\n\n");
            XrThrowableHandler(
                $throwable,
                <<<HTML
                <div class="throwable-message">Incident ID: {$throwableHandler->id()}</div>
                HTML
            );
        }
        $error = new ErrorSurface($throwable);
        $debugLevel = Config::system()->debugLevel();
        $isDebug = in_array($debugLevel, [2, 3], true) || isDebug();
        $message = ($isDebug && $throwable->getMessage() !== '')
            ? $throwable->getMessage()
            : $error->message;
        if (! $isDebug && $error->code === 500) {
            $message = '⭕️ '
                . $error->message
                . ' • '
                . strtr(
                    'Incident ID:%id%',
                    [
                        '%id%' => '' . $throwableHandler->id(),
                    ]
                );
        }
        if ($error->canSurface) {
            $message .= " [{$throwable->getCode()}]";
        }
        $json_array = [
            'status_code' => $error->code,
            'error' => [
                'message' => $message,
                'type' => $throwable::class,
                'time' => $throwableHandler->dateTimeUtc()
                    ->format(DateTimeInterface::ATOM),
                'code' => $throwable->getCode(),
                'id' => $throwableHandler->id(),
            ],
        ];
    }
    json_document_output($json_array);
};
