<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Chevereto\Legacy\Classes\AlbumService;
use Chevereto\Legacy\Classes\CacheType;
use Chevereto\Legacy\Classes\DB;
use Chevereto\Legacy\Classes\Listing;
use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\Classes\RequestLog;
use Chevereto\Legacy\Classes\TagService;
use Chevereto\Legacy\Classes\UserService;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\captcha_check;
use function Chevereto\Legacy\encodeID;
use function Chevereto\Legacy\G\get_current_url;
use function Chevereto\Legacy\G\get_public_url;
use function Chevereto\Legacy\G\redirect;
use function Chevereto\Legacy\G\safe_html;
use function Chevereto\Legacy\G\starts_with;
use function Chevereto\Legacy\G\url_to_relative;
use function Chevereto\Legacy\get_share_links;
use function Chevereto\Legacy\is_rich_text;
use function Chevereto\Legacy\rich_text_html;
use function Chevereto\Legacy\rich_text_plain;
use function Chevereto\Legacy\getIdFromURLComponent;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\headersNoCache;
use function Chevereto\Legacy\is_max_invalid_request;
use function Chevereto\Legacy\isShowEmbedContent;
use function Chevereto\Legacy\must_use_captcha;
use function Chevereto\Legacy\virtualRouteHandleRedirect;
use function Chevereto\Vars\env;
use function Chevereto\Vars\get;
use function Chevereto\Vars\post;
use function Chevereto\Vars\server;
use function Chevereto\Vars\session;
use function Chevereto\Vars\sessionVar;

return function (Handler $handler) {
    virtualRouteHandleRedirect('album', $handler->requestArray()[0]);
    $albumIndex = getSetting('root_route') === 'album'
        ? 0
        : 1;
    $request_handle = $albumIndex === 0
        ? $handler->requestArray()
        : $handler->request();
    if (($request_handle[0] ?? null) === null) {
        $handler->issueError(404);

        return;
    }
    $id = getIdFromURLComponent($request_handle[0]);
    if ($id == 0) {
        $handler->issueError(404);

        return;
    }
    if ($handler->isRequestLevel(4)) {
        $handler->issueError(404);

        return;
    }
    if (isset($request_handle[1])
        && ! in_array($request_handle[1], ['embeds', 'sub', 'info'])
    ) {
        $handler->issueError(404);

        return;
    }
    $logged_user = Login::getUser();
    UserService::statusRedirect($logged_user['status'] ?? null);
    if (! isset(session()['album_view_stock'])) {
        sessionVar()->put('album_view_stock', []);
    }
    $album = AlbumService::getById(
        id: $id,
        sumView: ! in_array($id, session()['album_view_stock']),
        requester: $logged_user
    );
    if ($album === []) {
        $handler->issueError(404);

        return;
    }
    if (! (bool) env()['CHEVERETO_ENABLE_USERS']
        && ($album['user']['id'] ?? 'not-found') != getSetting('website_mode_personal_uid')) {
        $handler->issueError(404);

        return;
    }
    if (! starts_with($album['url'], get_public_url(get_current_url()))) {
        if (server()['QUERY_STRING'] ?? false) {
            $redirect = rtrim($album['url'], '/') . '/?' . server()['QUERY_STRING'];
        } else {
            $redirect = $album['url'];
        }

        redirect($redirect, 302);
    }
    $banned = isset($album['user']['status']) && $album['user']['status'] === 'banned';
    if (! $handler::cond('content_manager') && ($album == false || $banned)) {
        $handler->issueError(404);

        return;
    }
    $is_owner = $album['user']['id'] && $album['user']['id'] == ($logged_user['id'] ?? 0);
    if (getSetting('website_privacy_mode') == 'private') {
        if ($handler::cond('forced_private_mode')) {
            $album['privacy'] = getSetting('website_content_privacy_mode');
        }
        if (! Login::getUser()
            && $album['privacy'] != 'private_but_link'
        ) {
            headersNoCache();
            redirect('login', 302);
        }
    }
    if (! $handler::cond('content_manager') && ! $is_owner && $album['privacy'] == 'password' && isset($album['password'])) {
        $POST = post();
        $is_error = false;
        $error_message = null;
        $failed_access_requests = RequestLog::getCounts('content-password', 'fail');
        if (is_max_invalid_request($failed_access_requests['day'])) {
            $handler->issueError(403);

            return;
        }
        if ($POST !== [] && ! $handler::checkCSRFToken()) {
            $handler->issueError(403);

            return;
        }
        $captcha_needed = $handler::cond('captcha_needed');
        if ($captcha_needed && ($POST['content-password'] ?? false)) {
            $captcha = captcha_check();
            if (! $captcha->is_valid) {
                $is_error = true;
                $error_message = _s('%s says you are a robot', 'CAPTCHA');
            }
        }
        if (! $is_error) {
            if (isset($POST['content-password']) && hash_equals($album['password'], $POST['content-password'])) {
                AlbumService::storeUserPassword($album['id'], $POST['content-password']);
            } elseif (! AlbumService::checkSessionPassword($album)) {
                $is_error = true;
                if (isset($POST['content-password'])) {
                    RequestLog::insert([
                        'type' => 'content-password',
                        'user_id' => ($logged_user['id'] ?? null),
                        'content_id' => $album['id'],
                        'result' => 'fail',
                    ]);
                    $error_message = _s('Invalid password');
                }
            }
        }
        $handler::setCond('error', $is_error);
        $handler::setVar('error', $error_message);
        if ($is_error) {
            if ((getSetting('captcha') ?? false) && must_use_captcha($failed_access_requests['day'] + 1)) {
                $captcha_needed = true;
            }
            $handler::setCond('captcha_needed', $captcha_needed);
            $handler->setTemplate('password-gate');
            $handler::setVar('pre_doctitle', _s('Password required'));

            return;
        }
        $redirect_password = session()['redirect_password_to'] ?? null;
        if (isset($redirect_password)) {
            sessionVar()->remove('redirect_password_to', null);
            headersNoCache();
            redirect($redirect_password, 302);
        }
    }
    if ($album['user']['is_private']
        && ! $handler::cond('content_manager')
        && $album['user']['id'] != ($logged_user['id'] ?? null)
    ) {
        unset($album['user']);
        $album['user'] = UserService::getPrivate();
    }
    if (! $handler::cond('content_manager')
        && in_array($album['privacy'], ['private', 'custom'])
        && ! $is_owner
    ) {
        $handler->issueError(404);

        return;
    }
    $tags_id = [];
    $tags_active = [];
    $isDisplayUsedTags = true;
    if ((get()['tag'] ?? '') !== '') {
        $tags = TagService::get(get()['tag']);
        if ($tags !== []) {
            $tags_active = array_column($tags, 'name');
            $tags_id = array_column($tags, 'id');
            $tags_id_encoded = array_map(function ($id): string {
                return encodeID($id);
            }, $tags_id);
            $params_hidden['tag_id'] = implode(',', $tags_id_encoded);
        }
    }
    $tag_string = implode(', ', $tags_active);
    $tag_string_no_spaces = implode(',', $tags_active);
    $tagsTable = DB::getTable('tags');
    $tagsAlbumsTable = DB::getTable('tags_albums');
    $userId = (int) $album['user']['id'];
    $albumId = (int) $album['id'];
    $base_album_url = url_to_relative($album['url']);
    $tags_display = [];
    if ($isDisplayUsedTags) {
        $tagsSql = <<<SQL
        SELECT t.tag_name name, ta.tag_album_count count
        FROM `{$tagsTable}` t
        INNER JOIN `{$tagsAlbumsTable}` ta
            ON ta.tag_album_tag_id=t.tag_id
            AND ta.tag_album_album_id={$albumId}
            AND ta.tag_album_count > 0
            AND ta.tag_album_user_id={$userId}
        ORDER BY `tag_album_count` DESC, `tag_name` ASC
        LIMIT 20;

        SQL;
        $tags_display = DB::queryFetchAll($tagsSql);
        foreach ($tags_display as &$tag) {
            $base_tag_filter_url = $base_album_url . '/?tag=';
            $tag = TagService::row($tag['name'], $base_tag_filter_url . '%s');
            TagService::addUrlFilters($tag, $base_album_url, $tags_active);
        }
    }
    $safe_html_album = safe_html($album);
    if (is_rich_text($album['description'] ?? null)) {
        $album_description_html = rich_text_html(
            $album['description'],
            ! ($album['user']['is_admin'] ?? false)
        );
    } else {
        $safe_html_album['description'] = preg_replace(
            '/[ \t]+/',
            ' ',
            preg_replace('/\s*$^\s*/m', "\n", $safe_html_album['description'] ?? '')
        );
        $album_description_html = nl2br(trim($safe_html_album['description']));
    }
    $type = 'images';
    $where = <<<SQL
    WHERE image_album_id=:image_album_id
    SQL;
    $output_tpl = 'album/image';
    if (isset($request_handle[1]) && $request_handle[1] == 'sub') {
        $type = 'albums';
        $where = <<<SQL
        WHERE album_parent_id=:image_album_id
        SQL;
        $output_tpl = 'user/album';
    }
    $baseUrl = url_to_relative($album['url']);
    $listing = new Listing(CacheType::ALBUM, $album['id']);
    $listing->setParams(get());
    $listing->setTabs([
        'listing' => 'images',
        'basename' => $baseUrl,
        'params_hidden' => [
            'list' => 'images',
            'from' => 'album',
            'albumid' => $album['id_encoded'],
        ],
        'tools_available' => $album['user']['id']
            ? []
            : [
                'album' => false,
            ],
        'tag' => rawurldecode($tag_string_no_spaces),
    ]);
    $tabs = $listing->tabs();
    $handler::setVar('list_params', $listing->params());
    $listing->setType($type);
    $listing->setOwner((int) $album['user']['id']);
    $listing->setTagsIds(...$tags_id);
    $listing->setTagsString($tag_string_no_spaces);
    $listing->setRequester(Login::getUser());
    $listing->setWhere($where);
    $listing->setPrivacy($album['privacy']);
    $listing->bind(':image_album_id', $album['id']);
    $listing->setOutputTpl($output_tpl);
    if ($is_owner || $handler::cond('content_manager')) {
        $listing->setTools(true);
    }
    $listing->exec();
    $handler::setVar('listing', $listing);
    if (isShowEmbedContent()) {
        $tabs[] = [
            'icon' => 'fas fa-code',
            'list' => false,
            'tools' => false,
            'label' => _s('Embed codes'),
            'url' => $baseUrl . '/embeds',
            'id' => 'tab-embeds',
        ];
    }
    $subListing = new Listing();
    $subListing->setTabs([
        'listing' => 'albums',
        'basename' => $baseUrl . '/sub',
        'params_hidden' => [
            'list' => 'albums',
            'from' => 'album',
            'albumid' => $album['id_encoded'],
        ],
        'tools_available' => $album['user']['id']
            ? []
            : [
                'album' => false,
            ],
    ]);
    foreach ($subListing->tabs() as $array) {
        if ($array['label'] == 'AZ') {
            $array = array_merge($array, [
                'icon' => 'fas fa-folder-tree',
                'label' => _s('Sub %s', _s('albums')),
                'id' => 'tab-sub',
                'url' => $album['url'] . '/sub',
            ]);
            $tabs[] = $array;

            break;
        }
    }
    if (Login::isAdmin()) {
        $tabs[] = [
            'icon' => 'fas fa-info-circle',
            'list' => false,
            'tools' => false,
            'label' => _s('Info'),
            'id' => 'tab-info',
            'url' => $album['url'] . '/info',
        ];
    }
    $currentKey = 0;
    $handler::setVar('current_tab', 0);
    foreach ($tabs as $k => &$v) {
        if (isset($request_handle[1])) {
            $v['current'] = $v['id'] == ('tab-' . $request_handle[1]);
        }
        if (isset($v['current']) && $v['current'] === true) {
            $handler::setVar('current_tab', $v['id']);
            $currentKey = $k;
        }
        if (! isset($v['params'])) {
            continue;
        }
        $class_tabs[$k]['disabled'] = $album['image_count'] == 0 ? ! $v['current'] : false;
    }
    $handler::setCond('owner', $is_owner);
    $handler::setVars([
        'pre_doctitle' => strip_tags($album['name']),
        'album' => $album,
        'safe_html_album' => $safe_html_album,
        'tabs' => $tabs,
        'list' => $listing,
        'owner' => $album['user'],
    ]);
    if (isset($album['description'])) {
        $meta_description = rich_text_plain($album['description']);
    } else {
        $meta_description = _s('%a album hosted in %w', [
            '%a' => $album['name'],
            '%w' => getSetting('website_name'),
        ]);
    }
    $handler::setVar('meta_description', $meta_description);
    $handler::setVar('album_description_html', $album_description_html);
    if ($handler::cond('content_manager') || $is_owner) {
        $handler::setVar('user_items_editor', [
            'user_albums' => UserService::getAlbums($album['user']),
            'type' => $type,
        ]);
    }
    $share_element = [
        'HTML' => '<a href="__url__" title="__title__">__title__ ('
            . $album['image_count']
            . ' '
            . _n('image', 'images', $album['user']['image_count_display'])
            . ')</a>',
    ];
    $share_links_array = get_share_links($share_element);
    $handler::setVar('share_links_array', $share_links_array);
    $handler::setVar('privacy', $album['privacy']);
    $sessionValue = session()['album_view_stock'];
    $sessionValue[] = $id;
    sessionVar()->put('album_view_stock', $sessionValue);
    $handler::setVar('tags_display', $tags_display);
    $handler::setVar('tags_active', $tags_active);
    if ($tag_string !== '') {
        $handler::setVar('meta_keywords', $tag_string);
    }
    $canonical = get_public_url($tabs[$currentKey]['url']);
    $handler::setVar('canonical', $canonical);
    $ancestors = [];
    $breadcrumbs = [];
    if (isset($album['parent_id'])) {
        $safe_breadcrumbs_limit = 8;

        try {
            $ancestors = AlbumService::getAncestors(
                $album['id'],
                $logged_user,
                $safe_breadcrumbs_limit + 1
            );
        } catch (Throwable $e) {
            $ancestors = [];
        }
        if (count($ancestors) > $safe_breadcrumbs_limit - 1) {
            $ancestors[count($ancestors) - 1]['name_html'] = '...';
        }
        foreach ($ancestors as $ancestor) {
            $breadcrumbs[] = [
                'url' => $ancestor['url'],
                'name_html' => $ancestor['name_html'],
            ];
        }
        $breadcrumbs = array_reverse($breadcrumbs);
    }
    $handler::setVar('ancestors', $ancestors);
    $handler::setVar('breadcrumbs', $breadcrumbs);
};
