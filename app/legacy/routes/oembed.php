<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Chevereto\Legacy\Classes\ImageService;
use Chevereto\Legacy\Classes\ImageViewDenial;
use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\Classes\UserService;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\G\get_public_url;
use function Chevereto\Legacy\G\json_document_output;
use function Chevereto\Legacy\G\safe_html;
use function Chevereto\Legacy\G\set_status_header;
use function Chevereto\Legacy\G\str_replace_first;
use function Chevereto\Legacy\G\str_replace_last;
use function Chevereto\Legacy\G\xml_document_output;
use function Chevereto\Legacy\getIdFromURLComponent;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Vars\get;

return function (Handler $handler) {
    if ($handler->isRequestLevel(2)) {
        $handler->issueError(404);

        return;
    }
    $viewerImage = ImageService::getUrlViewer(type: 'image', id_encoded: '%id');
    $viewerImage = str_replace('/', '\/', $viewerImage);
    $regex = str_replace_last('%id', '(.*)', $viewerImage);
    $regex = str_replace_first('https:', 'https?:', $regex);
    $regex = str_replace_first('http:', 'https?:', $regex);
    if (! preg_match('#^' . $regex . '$#', get()['url'] ?? '', $matches)) {
        set_status_header(403);
        exit();
    }
    $id = getIdFromURLComponent($matches[1]);
    if ($id == 0) {
        set_status_header(404);
        exit();
    }
    $image = ImageService::getById(id: $id, pretty: true);
    if ($image === []) {
        set_status_header(404);
        exit();
    }
    $denial = ImageService::getViewDenial(
        $image,
        (int) (Login::getUser()['id'] ?? 0),
        (bool) $handler::cond('content_manager'),
    );
    if ($denial !== null) {
        set_status_header(match ($denial) {
            ImageViewDenial::Forbidden => 403,
            ImageViewDenial::NotFound => 404,
            ImageViewDenial::LoginRequired,
            ImageViewDenial::PasswordRequired => 401,
        });
        exit();
    }
    if ($image['user']['is_private'] ?? false) {
        unset($image['user']);
        $image['user'] = UserService::getPrivate();
    }
    $data = [
        'version' => '1.0',
        'provider_name' => safe_html(Settings::get('website_name')),
        'provider_url' => get_public_url(),
        'title' => safe_html($image['title']),
        'web_page' => $image['url_viewer'],
        'width' => $image['width'],
        'height' => $image['height'],
    ];
    switch ($image['type']) {
        case 'video':
            $data['html'] = '<video src="'
                . $image['url']
                . '" width="'
                . $image['width']
                . '" height="'
                . $image['height']
                . '" controls poster="'
                . $image['url_frame']
                . '"></video>';
            $data['type'] = 'video';

            break;
        case 'image':
            $data['url'] = $image['display']['url'];
            $data['type'] = 'photo';

            break;
    }
    if (isset($image['user'])) {
        $data = array_merge($data, [
            'author_name' => safe_html($image['user']['username']),
            'author_url' => $image['user']['url'],
        ]);
    }
    $thumb = 'display';
    $maxWidth = isset(get()['maxwidth']) ? (int) get()['maxwidth'] : $image['width'];
    $maxHeight = isset(get()['maxHeight']) ? (int) get()['maxHeight'] : $image['height'];
    if ($image['display']['width'] > $maxWidth || $image['display']['height'] > $maxHeight) {
        $thumb = null;
        if (getSetting('upload_thumb_width') <= $maxWidth && getSetting('upload_thumb_height') <= $maxHeight) {
            $thumb = 'thumb';
        }
    }
    if ($thumb !== null) {
        if ($thumb == 'thumb') {
            $displayUrl = $image['thumb']['url'];
            $displayWidth = (int) getSetting('upload_thumb_width');
            $displayHeight = (int) getSetting('upload_thumb_height');
        } else {
            $displayUrl = $image['display']['url'];
            $displayWidth = (int) $image['display']['width'];
            $displayHeight = (int) $image['display']['height'];
        }
        $data = array_merge($data, [
            'thumbnail_url' => $displayUrl,
            'thumbnail_width' => $displayWidth,
            'thumbnail_height' => $displayHeight,
        ]);
    }
    $format = get()['format'] ?? '';
    if ($format === 'xml') {
        if (isset($data['html'])) {
            $data['html'] = htmlentities($data['html']);
        }
        xml_document_output([
            'oembed' => $data,
        ]);
    } else {
        json_document_output($data);
    }
    exit();
};
