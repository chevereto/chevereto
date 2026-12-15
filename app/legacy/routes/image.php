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
use Chevereto\Legacy\Classes\ImageService;
use Chevereto\Legacy\Classes\ImageViewDenial;
use Chevereto\Legacy\Classes\IpBanService;
use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\Classes\UserService;
use Chevereto\Legacy\G\Handler;
use Chevereto\User\User;
use function Chevereto\Legacy\encodeID;
use function Chevereto\Legacy\flatten_array;
use function Chevereto\Legacy\G\get_current_url;
use function Chevereto\Legacy\G\get_global;
use function Chevereto\Legacy\G\get_route_name;
use function Chevereto\Legacy\G\get_route_path;
use function Chevereto\Legacy\G\redirect;
use function Chevereto\Legacy\G\require_theme_file;
use function Chevereto\Legacy\G\safe_html;
use function Chevereto\Legacy\G\str_replace_first;
use function Chevereto\Legacy\get_share_links;
use function Chevereto\Legacy\getComments;
use function Chevereto\Legacy\getIdFromURLComponent;
use function Chevereto\Legacy\getIpButtonsArray;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\headersNoCache;
use function Chevereto\Legacy\isShowEmbedContent;
use function Chevereto\Legacy\rich_text_html;
use function Chevereto\Legacy\rich_text_plain;
use function Chevereto\Legacy\virtualRouteHandleRedirect;
use function Chevereto\Vars\env;
use function Chevereto\Vars\session;
use function Chevereto\Vars\sessionVar;

return function (Handler $handler) {
    virtualRouteHandleRedirect('image', $handler->requestArray()[0]);
    $imageIndex = getSetting('root_route') === 'image'
        ? 0
        : 1;
    $request_handle = $imageIndex == 0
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
    if (! isset(session()['image_view_stock'])) {
        sessionVar()->put('image_view_stock', []);
    }
    $logged_user = Login::getUser();
    UserService::statusRedirect($logged_user['status'] ?? null);
    $image = ImageService::getById(id: $id, pretty: true);
    if ($image === [] || ! isset($image['url'])) {
        $handler->issueError(404);

        return;
    }
    if (! (bool) env()['CHEVERETO_ENABLE_USERS']
        && ($image['user']['id'] ?? 'not-found') != getSetting('website_mode_personal_uid')) {
        $handler->issueError(404);

        return;
    }
    if ($handler->isRequestLevel(3)) {
        if ($request_handle[1] === 'delete') {
            $password = $request_handle[2] ?? '';
            if (ImageService::verifyPassword($image['delete_hash'], $password)) {
                ImageService::delete($id);
                redirect($image['path_viewer'] . '?deleted', 301);
            }
        }

        $handler->issueError(404);

        return;
    }
    $denial = ImageService::getViewDenial(
        $image,
        (int) ($logged_user['id'] ?? 0),
        (bool) $handler::cond('content_manager'),
    );
    switch ($denial) {
        case ImageViewDenial::Forbidden:
            $handler->issueError(403);

            return;
        case ImageViewDenial::NotFound:
            $handler->issueError(404);

            return;
        case ImageViewDenial::LoginRequired:
            headersNoCache();
            redirect('login', 302);

            return;
        case ImageViewDenial::PasswordRequired:
            sessionVar()->put('redirect_password_to', $image['path_viewer']);
            headersNoCache();
            redirect($image['album']['url'], 302);

            return;
        case null:
            break;
    }
    ImageService::present(
        $image,
        requester: $logged_user === []
            ? User::newGuest()
            : User::fromArray($logged_user),
        sumView: ! in_array($id, session()['image_view_stock']),
    );
    if ($image['path_viewer'] != get_current_url(true, ['lang'])) {
        redirect($image['path_viewer'], 302);
    }
    $handler::setVar('canonical', $image['url_viewer']);
    sessionVar()->put('last_viewed_image', encodeID((int) $id));
    $is_owner = ($logged_user['id'] ?? 0) > 0
        && ($image['user']['id'] ?? null) == $logged_user['id'];
    $privacy = $handler::cond('forced_private_mode')
        ? ImageService::getEffectivePrivacy($image)
        : ($image['album']['privacy'] ?? 'public');
    if (isset($image['album'])) {
        $image['album']['privacy'] = $privacy;
    }
    if (isset($image['user']['id'])
        && ($handler::cond('content_manager') || $is_owner)) {
        $image['user']['albums'] = UserService::getAlbums($image['user']);
    }
    $is_album_cover = false;
    if (isset($image['album']['id'])) {
        $album = AlbumService::getById((int) $image['album']['id']);
        $is_album_cover = ($album['cover_id'] ?? 0) == $image['id'];
        $get_album_slice = ImageService::getAlbumSlice((int) $image['id'], (int) $image['album']['id'], 2);
        $image_album_slice = array_merge($image['album'], $get_album_slice);
    }
    $handler::setCond('album_cover', $is_album_cover);
    $image_safe_html = safe_html($image);
    $image['alt'] = isset($image['description'])
        ? safe_html(rich_text_plain($image['description']))
        : ($image_safe_html['title'] ?? $image_safe_html['name']);
    $hostedAt = _s('%f hosted at %w', [
        '%f' => $image_safe_html['name'] . '.' . $image['extension'],
        '%w' => getSetting('website_name'),
    ]);
    $pre_doctitle = isset($image['title'])
        ? strip_tags($image['title'])
        : $hostedAt;
    $tabs = [];
    $tabs[] = [
        'icon' => 'fas fa-list-ul',
        'label' => _s('About'),
        'id' => 'tab-about',
        'current' => true,
        'url' => '#about',
    ];
    $commentsArgs = [
        'url' => $image['url_short'],
        'id' => $image['type'] . ':' . $image['id_encoded'],
        'title' => $image['title_truncated_html'],
    ];
    // $commentsArgs['id'] = str_replace_first(get_route_path(), get_route_name(), get_route_path(true)); // Legacy fix
    $comments = getComments(...$commentsArgs);
    if ($comments !== '') {
        $tabs[] = [
            'icon' => 'fas fa-comments',
            'label' => _s('Comments'),
            'id' => 'tab-comments',
            'url' => '#comments',
        ];
    }
    $handler::setVar('comments', $comments);
    if (isShowEmbedContent()) {
        $tabs[] = [
            'icon' => 'fas fa-code',
            'label' => _s('Embed codes'),
            'id' => 'tab-embeds',
            'url' => '#embeds',
        ];
    }
    $image_exif = [];
    if (getSetting('theme_show_exif_data')) {
        $image_exif = isset($image['original_exifdata'])
            ? json_decode(json_encode($image['original_exifdata']))
            : [];
        if ($image_exif !== []) {
            $tabs[] = [
                'icon' => 'fas fa-camera',
                'label' => _s('EXIF data'),
                'id' => 'tab-exif',
                'url' => '#exif',
            ];
        }
    }
    $handler::setVar('image_exif', $image_exif);
    if ($handler::cond('content_manager')) {
        if ($handler::cond('admin')) {
            $tabs[] = [
                'icon' => 'fas fa-info-circle',
                'label' => _s('Info'),
                'id' => 'tab-info',
                'url' => '#info',
            ];
        }
        $bannedIp = IpBanService::getSingle([
            'ip' => $image['uploader_ip'],
        ]);
        $image_admin_list_values = [
            [
                'label' => _s('File ID'),
                'content' => "{$image['id_encoded']} [{$image['id']}]",
            ],
            getIpButtonsArray($bannedIp, $image['uploader_ip']),
            [
                'label' => _s('Upload date'),
                'content' => $image['date'],
            ],
            [
                'label' => '',
                'content' => $image['date_gmt'] . ' (UTC)',
            ],
        ];
        $handler::setVar('content_ip', $image['uploader_ip']);
        $handler::setVar('image_admin_list_values', $image_admin_list_values);
        $handler::setCond('banned_ip', $bannedIp !== []);
    }
    $firstTabSetting = getSetting('image_first_tab');
    if (! $handler::cond('admin') && $firstTabSetting == 'info') {
        $firstTabSetting = 'embeds';
    }
    if (! isShowEmbedContent() && $firstTabSetting == 'embeds') {
        $firstTabSetting = 'about';
    }
    if ($comments === '' && $firstTabSetting == 'comments') {
        $firstTabSetting = 'about';
    }
    $firstTab = 'tab-' . $firstTabSetting;
    $currentTab = [];
    $currentTabId = '';
    if (count($tabs) === 1) {
        $tabs[0]['current'] = true;
        $currentTabId = $tabs[0]['id'];
    } else {
        foreach ($tabs as $k => &$v) {
            if ($v['id'] !== $firstTab) {
                $v['current'] = false;

                continue;
            }
            $currentKey = $k;
            $currentTabId = $v['id'];
            $v['current'] = true;
            $currentTab = $v;
        }
        if (isset($currentKey)) {
            unset($tabs[$currentKey]);
        }
        if ($currentTab !== []) {
            array_unshift($tabs, $currentTab);
        }
    }
    $handler::setVar('current_tab', str_replace_first('tab-', '', $currentTabId));
    $handler::setCond('owner', $is_owner);
    $handler::setVar('pre_doctitle', $pre_doctitle);
    $handler::setVar('image', $image);
    $handler::setVar('image_safe_html', $image_safe_html);
    $handler::setVar('image_description_html', rich_text_html(
        $image['description'] ?? null,
        ! ($image['user']['is_admin'] ?? false)
    ));
    $handler::setVar('image_album_slice', safe_html($image_album_slice ?? [], skip: ['prev', 'next', 'images']));
    $handler::setVar('tabs', $tabs);
    $handler::setVar('owner', $image['user'] ?? []);
    if (isset($image['description'])) {
        $meta_description = rich_text_plain($image['description']);
    } else {
        $image_tr = [
            '%s' => _s(mb_ucfirst($image['type'])),
            '%i' => $image[$image['title'] === null ? 'filename' : 'title'],
            '%a' => $image['album']['name'] ?? '',
            '%u' => $image['user']['name'] ?? '',
            '%w' => getSetting('website_name'),
            '%c' => $image['category']['name'] ?? '',
        ];
        if (isset($image['album']['id'])) {
            $meta_description = _s('%s %i in %a album', $image_tr);
        } elseif (isset($image['user']['id'])
            && ! ((bool) ($image['user']['is_private'] ?? false))
        ) {
            $meta_description = _s('%s %i shared by %u', $image_tr);
        } elseif (isset($image['category']['id'])) {
            $meta_description = _s('%s %i in %c category', $image_tr);
        } else {
            $meta_description = _s('%s %i hosted in %w', $image_tr);
        }
    }
    $handler::setVar('meta_description', $meta_description ?? '');
    if ($handler::cond('content_manager') || $is_owner) {
        $handler::setVar('user_items_editor', [
            'user_albums' => $image['user']['albums'] ?? null,
            'type' => 'image',
            'album' => $image['album'] ?? null,
            'category_id' => $image['category_id'] ?? null,
        ]);
    }
    $handler::setVar('share_links_array', get_share_links());
    $handler::setVar('privacy', $privacy);
    require_theme_file('snippets/embed');
    $embed_share_tpl = get_global('embed_share_tpl');
    $sharing = [];
    $sharingHtml = [];
    foreach (flatten_array($image) as $imageKey => $imageValue) {
        $key = '%' . strtoupper($imageKey) . '%';
        $sharing[$key] = $imageValue;
        $sharingHtml[$key] = safe_html($imageValue);
    }
    $embed = [];
    $hasSizes = [
        'frame' => $image['url_frame'] !== '',
        'medium' => $image['medium']['url'] !== null,
        'thumb' => $image['thumb']['url'] !== null,
    ];
    foreach ($embed_share_tpl as $code => $group) {
        $entries = [];
        $groupLabel = $group['label'];
        foreach ($group['options'] as $option => $optionValue) {
            foreach ($hasSizes as $sizeKey => $sizeValue) {
                if (! $sizeValue && str_ends_with($option, '-' . $sizeKey)) {
                    continue 2;
                }
            }
            $value = $optionValue['template'];
            if (is_array($value)) {
                $value = $value[$image['type']];
            }
            $value = strtr(
                $value,
                str_contains($option, 'html') ? $sharingHtml : $sharing
            );
            if ($value === '') {
                continue;
            }
            $value = htmlentities($value);
            $label = $optionValue['label'];
            $label = str_ireplace($groupLabel, '', $label);
            $label = ucfirst(trim($label));
            $entry = [
                'label' => $label,
                'value' => $value,
                'id' => $option,
            ];
            if ($code === 'links'
                && ! in_array($option, ['links-viewer', 'links-delete'])
            ) {
                $entry['url_download'] = $value;
            }
            $entries[] = $entry;
        }
        $embed[$code] = [
            'label' => $group['label'],
            'entries' => $entries,
        ];
    }
    $handler::setVar('oembed', [
        'title' => $handler::var('pre_doctitle'),
        'url' => $image['url_viewer'],
    ]);
    $handler::setVar('embed', $embed);
    $addValue = session()['image_view_stock'] ?? [];
    $addValue[] = $id;
    sessionVar()->put('image_view_stock', $addValue);
    if ($image['tags_string'] !== '') {
        $handler::setVar('meta_keywords', $image['tags_string']);
    }
};
