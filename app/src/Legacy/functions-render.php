<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

namespace Chevereto\Legacy;

use Chevereto\Config\Config;
use Chevereto\Legacy\Classes\AlbumService;
use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\Classes\UserService;
use Chevereto\Legacy\G\Handler;
use LogicException;
use Throwable;
use function Chevere\Message\message;
use function Chevereto\Legacy\G\absolute_to_url;
use function Chevereto\Legacy\G\add_trailing_slashes;
use function Chevereto\Legacy\G\array_filter_array;
use function Chevereto\Legacy\G\check_value;
use function Chevereto\Legacy\G\dsq_hmacsha1;
use function Chevereto\Legacy\G\get_base_url;
use function Chevereto\Legacy\G\get_public_url;
use function Chevereto\Legacy\G\get_route_name;
use function Chevereto\Legacy\G\get_set_status_header_desc;
use function Chevereto\Legacy\G\is_route;
use function Chevereto\Legacy\G\json_document_output;
use function Chevereto\Legacy\G\json_prepare;
use function Chevereto\Legacy\G\require_theme_file;
use function Chevereto\Legacy\G\safe_html;
use function Chevereto\Legacy\G\sanitize_path_slashes;
use function Chevereto\Legacy\G\set_status_header;
use function Chevereto\Legacy\G\truncate;
use function Chevereto\Legacy\G\url_to_relative;
use function Chevereto\Vars\cookie;
use function Chevereto\Vars\env;
use function Chevereto\Vars\server;

function get_email_body_str($file)
{
    ob_start();
    require_theme_file($file);
    $mail_body = ob_get_contents();
    ob_end_clean();

    return $mail_body;
}

function get_theme_inline_code($file, $type = null)
{
    if (! isset($type)) {
        $type = pathinfo(rtrim($file, '.php'), PATHINFO_EXTENSION);
    }
    require_theme_file($file);
}
function show_theme_inline_code($file, $type = null)
{
    require_theme_file($file);
}

function get_theme_file_url($file, $options = [])
{
    $filepath = PATH_PUBLIC_LEGACY_THEME . $file;
    $filepath_override = PATH_PUBLIC_LEGACY_THEME . 'overrides/' . $file;
    if (file_exists($filepath_override)) {
        $filepath = $filepath_override;
    }

    return get_static_url($filepath, $options);
}
function get_static_url($filepath, $options = [])
{
    $options = array_merge([
        'versionize' => true,
    ], $options);
    $url = getLocalUrl();
    if (defined('PATH_PUBLIC_LEGACY_THEME')
        && str_starts_with($filepath, PATH_PUBLIC_CONTENT_LEGACY_THEMES_PEAFOWL_LIB)
    ) {
        $relative = substr($filepath, strlen(PATH_PUBLIC_CONTENT_LEGACY_THEMES_PEAFOWL_LIB));
        $override = PATH_PUBLIC_LEGACY_THEME . 'overrides/lib/' . $relative;
        if (file_exists($override)) {
            $filepath = $override;
        }
    }
    $return = absolute_to_url($filepath, $url);
    if ($options['versionize']) {
        $return = versionize_src($return);
        // $return .= '&v=' . rand();
    }

    return $return;
}
function theme_file_exists($var)
{
    return file_exists(PATH_PUBLIC_LEGACY_THEME . $var);
}

function get_html_tags()
{
    $palette = Handler::var('theme_palette_handle');
    $font = Handler::var('theme_font');
    $device = 'device-' . (Handler::cond('mobile_device') ? 'mobile' : 'nonmobile');
    $nsfwBlur = 'unsafe-blur-' . (getSetting('theme_nsfw_blur') ? 'on' : 'off');
    $classes = strtr(
        '%device %palette %nsfwBlur %font',
        [
            '%device' => $device,
            '%palette' => 'palette-' . $palette,
            '%nsfwBlur' => $nsfwBlur,
            '%font' => 'font-' . $font,
        ]
    );
    if (getSetting('captcha')) {
        $classes .= ' recaptcha recaptcha--' . getSetting('captcha_api');
    }
    if (Handler::cond('show_powered_by_footer')) {
        $classes .= ' powered-by-footer';
    }

    return get_lang_html_tags() . ' class="' . $classes . '" data-palette="' . $palette . '"';
}

function get_lang_html_tags()
{
    $lang = get_language_used();

    return 'xml:lang="' . $lang['base'] . '" lang="' . $lang['base'] . '" dir="' . $lang['dir'] . '"';
}

function get_select_options_html(array $arr, $selected)
{
    $html = '';
    foreach ($arr as $k => $v) {
        $selected = is_bool($selected)
            ? intval($selected)
            : $selected;
        $html .= '<option value="'
            . $k
            . '"'
            . ($selected == $k ? ' selected' : '')
            . '>'
            . $v
            . '</option>'
            . "\n";
    }

    return $html;
}
function get_checkbox_html($options = [])
{
    if (! array_key_exists('name', $options)) {
        return 'ERR:CHECKBOX_NAME_MISSING';
    }
    $options = array_merge([
        'value_checked' => 1,
        'value_unchecked' => 0,
        'label' => $options['name'],
        'checked' => false,
        'attr' => '',
    ], $options);
    $tooltip = isset($options['tooltip']) ? (' rel="tooltip" title="' . $options['tooltip'] . '"') : null;

    return '<div class="checkbox-label">' . "\n" .
        '	<label for="' . $options['name'] . '"' . $tooltip . '>' . "\n" .
        '		<input type="hidden" name="' . $options['name'] . '" value="' . $options['value_unchecked'] . '">' . "\n" .
        '		<input type="checkbox" name="' . $options['name'] . '" id="' . $options['name'] . '" ' . ((bool) $options['checked'] ? ' checked' : null) . ' value="' . $options['value_checked'] . '"' . $options['attr'] . '>' . $options['label'] . "\n" .
        '	</label>' . "\n" .
        '</div>';
}
function get_captcha_component()
{
    return match (getSetting('captcha_api')) {
        '2', 'hcaptcha', 'turnstile' => [
            'captcha_html', strtr('<div id="g-recaptcha" data-recaptcha-element class="captcha captcha-api--%api"></div>', [
                '%api' => getSetting('captcha_api'),
            ]),
        ],
        '3' => ['recaptcha_invisible_html', get_captcha_invisible_html()],
        default => throw new LogicException(message('Invalid captcha API')),
    };
}
function get_captcha_invisible_html()
{
    return '<script>
    const recaptchaAction = "' . get_route_name() . '";
    const recaptchaLocal = "' . get_base_url('captcha-verify') . '";
    grecaptcha.ready(function() {
        grecaptcha.execute("' . getSetting('captcha_sitekey') . '", {action: recaptchaAction})
        .then(function(token) {
            fetch(recaptchaLocal + "/?action=" + recaptchaAction + "&token="+token).then(function(response) {
                response.json().then(function(data) {
                    // console.log(data);
                });
            });
        });
    });
    </script>';
}

function get_share_links(array $share_element = [])
{
    if (function_exists('get_share_links')) {
        return \get_share_links($share_element);
    }
    $share_element = array_merge([
        'HTML' => '<a href="__url__" title="__title__"><img src="__image__" /></a>',
        'referer' => get_public_url(),
        'url' => '__url__',
        'image' => '__image__',
        'title' => '__title__',
    ], $share_element);
    if (! isset($share_element['twitter'])) {
        $share_element['twitter'] = getSetting('twitter_account');
    }
    $elements = [];
    foreach ($share_element as $key => $value) {
        if ($value == null) {
            continue;
        }
        $elements[$key] = rawurlencode($value);
    }
    global $share_links_networks;

    try {
        require_theme_file('custom_hooks/share_links');
    } catch (Throwable $e) {
    }
    if (! isset($share_links_networks)) {
        $share_links_networks = [
            'share' => [
                'url' => 'share:title=%TITLE%&url=%URL%',
                'label' => _s('Share'),
                'mobileonly' => true,
            ],
            'mail' => [
                'url' => 'mailto:?subject=%TITLE%&body=%URL%',
                'label' => 'Email',
            ],
            'facebook' => [
                'url' => 'https://www.facebook.com/share.php?u=%URL%',
                'label' => 'Facebook',
            ],
            'x-twitter' => [
                'url' => 'https://x.com/intent/tweet?original_referer=%URL%&url=%URL%&text=%TITLE%' . ($share_element['twitter'] ? '&via=%TWITTER%' : null),
                'label' => 'X',
            ],
            'whatsapp' => [
                'url' => 'whatsapp://send?text=%TITLE% - '
                    . _s('view on %s', getSetting('website_name', true))
                    . ': %URL%',
                'label' => 'WhatsApp',
                'mobileonly' => true,
            ],
            'telegram' => [
                'url' => 'https://t.me/share/url?url=%URL%&text=%TITLE%',
                'label' => 'Telegram',
                'mobileonly' => true,
            ],
            'weixin' => [
                'url' => 'https://api.qrserver.com/v1/create-qr-code/?size=154x154&data=%URL%',
                'label' => '分享到微信',
            ],
            'weibo' => [
                'url' => 'https://service.weibo.com/share/share.php?url=%URL%&title=%TITLE%&pic=%IMAGE%&searchPic=true',
                'label' => '分享到微博',
            ],
            'qzone' => [
                'url' => 'https://sns.qzone.qq.com/cgi-bin/qzshare/cgi_qzshare_onekey?url=%URL%&pics=%IMAGE%&title=%TITLE%',
                'label' => '分享到QQ空间',
                'icon' => 'star',
            ],
            'qq' => [
                'url' => 'https://connect.qq.com/widget/shareqq/index.html?url=%URL%&summary=%DESCRIPTION%&title=%TITLE%&pics=%IMAGE%',
                'label' => '分享到QQ',
            ],
            'reddit' => [
                'url' => 'https://old.reddit.com/submit?type=link&url=%URL%&title=%TITLE%&text=%DESCRIPTION%',
                'label' => 'reddit',
            ],
            'vk' => [
                'url' => 'https://vk.com/share.php?url=%URL%',
                'label' => 'VK',
            ],
            'blogger' => [
                'url' => 'https://www.blogger.com/blog-this.g?n=%TITLE%&source=&b=%HTML%',
                'label' => 'Blogger',
            ],
            'tumblr' => [
                'url' => 'https://www.tumblr.com/widgets/share/tool/?canonicalUrl=%URL%&posttype=photo&content=%IMAGE%&caption=%TITLE%',
                'label' => 'Tumblr.',
            ],
            'pinterest' => [
                'url' => 'https://www.pinterest.com/pin/create/bookmarklet/?media=%IMAGE%&url=%URL%&is_video=false&description=%DESCRIPTION%&title=%TITLE%',
                'label' => 'Pinterest',
            ],
        ];
    }
    $return = [];
    $search = ['%URL%', '%TITLE%', '%DESCRIPTION%', '%HTML%', '%IMAGE%', '%TWITTER%'];
    $replace = ['url', 'title', 'description', 'HTML', 'image', 'twitter'];
    foreach ($share_links_networks as $key => $value) {
        for ($i = 0; $i < count($replace); ++$i) {
            if (array_key_exists($replace[$i], $elements)) {
                $replace[$i] = $elements[$replace[$i]];
            }
        }

        $value['url'] = str_replace($search, $replace, $value['url']);
        $icon = 'fab';
        switch ($key) {
            case 'share':
                $icon = 'fas';
                $key = 'share';

                break;
            case 'mail':
                $icon = 'fas';
                $key = 'at';

                break;
            case 'qzone':
                $icon = 'fas';

                break;
        }
        $iconKey = $value['icon'] ?? $key;
        $return[] = '<li'
            . (isset($value['mobileonly']) ? ' class="hidden phone-display-inline-block"' : '')
            . '><a data-href="'
            . $value['url']
            . '" class="popup-link btn-32 btn-social btn-'
            . $key
            . '" rel="tooltip" data-tiptip="top" title="'
            . $value['label']
            . '"><span class="btn-icon '
            . $icon
            . ' fa-'
            . $iconKey
            . '"></span></a></li>';
    }

    return $return;
}

/**
 * Rich text editor (Quill) is used for descriptions/bio, which are only editable
 * by logged users or when uploading (guests included).
 */
function is_rich_text_editor_needed(): bool
{
    return Login::isLoggedUser()
        || (
            Handler::cond('upload_allowed')
            && (getSetting('upload_gui') == 'js' || is_route('upload'))
        );
}

function include_peafowl_head()
{
    echo '<meta name="generator" content="Chevereto ' . strstr(APP_VERSION, '.', true) . '">' . "\n" .
        '<link rel="stylesheet" href="' . get_static_url(PATH_PUBLIC_CONTENT_LEGACY_THEMES_PEAFOWL_LIB . 'peafowl.min.css') . '">' . "\n" .
        '<link rel="stylesheet" href="' . get_theme_file_url('style.min.css') . '">' . "\n\n" .
        '<link rel="stylesheet" href="' . get_static_url(PATH_PUBLIC_CONTENT_LEGACY_THEMES_PEAFOWL_LIB . 'font-awesome-7/css/all.min.css') . '">' . "\n" .
        (is_rich_text_editor_needed()
            ? '<link rel="stylesheet" href="' . get_static_url(PATH_PUBLIC_CONTENT_LEGACY_THEMES_PEAFOWL_LIB . 'js/quill.snow.css') . '">' . "\n"
            : '') .
        '<script data-cfasync="false">document.documentElement.className += " js"; var devices = ["phone", "phablet", "tablet", "laptop", "desktop", "largescreen"], window_to_device = function () { for (var e = [480, 768, 992, 1200, 1880, 2180], t = [], n = "", d = document.documentElement.clientWidth || document.getElementsByTagName("body")[0].clientWidth || window.innerWidth, c = 0; c < devices.length; ++c)d >= e[c] && t.push(devices[c]); for (0 == t.length && t.push(devices[0]), n = t[t.length - 1], c = 0; c < devices.length; ++c)document.documentElement.className = document.documentElement.className.replace(devices[c], ""), c == devices.length - 1 && (document.documentElement.className += " " + n), document.documentElement.className = document.documentElement.className.replace(/\s+/g, " "); if ("laptop" == n || "desktop" == n) { var o = document.getElementById("pop-box-mask"); null !== o && o.parentNode.removeChild(o) } }; window_to_device(), window.onresize = window_to_device;</script>' . "\n\n";
    if (Handler::cond('captcha_needed') && getSetting('captcha_api') == '3') {
        echo '<script src="https://www.recaptcha.net/recaptcha/api.js?render=' . getSetting('captcha_sitekey') . '"></script>';
    }
}
function get_cookie_law_banner()
{
    return '<div id="cookie-law-banner" data-cookie="CHV_COOKIE_LAW_DISPLAY"><div class="c24 center-box position-relative"><p class="">' . _s('We use our own and third party cookies to improve your browsing experience and our services. If you continue using our website is understood that you accept this %cookie_policy_link.', [
        '%cookie_policy_link' => '<a href="' . get_base_url('page/privacy') . '">' . _s('cookie policy') . '</a>',
    ]) . '</p><a data-action="cookie-law-close" title="' . _s('I understand') . '" class="cookie-law-close"><span class="icon fas fa-close"></span></a></div></div>' . "\n\n";
}
// Sensitive Cookie law display
function display_cookie_law_banner()
{
    if (! getSetting('enable_cookie_law') || Login::isLoggedUser()) {
        return;
    }
    // No user logged in and cookie law has not been accepted
    if (! isset(cookie()['CHV_COOKIE_LAW_DISPLAY']) || (bool) cookie()['CHV_COOKIE_LAW_DISPLAY'] !== false) {
        echo get_cookie_law_banner();
    }
}
function include_peafowl_foot()
{
    display_cookie_law_banner();
    $resources = [
        'chevereto' => PATH_PUBLIC_CONTENT_LEGACY_THEMES_PEAFOWL_LIB . 'chevereto-all.js',
        'chevereto' => PATH_PUBLIC_CONTENT_LEGACY_THEMES_PEAFOWL_LIB . 'chevereto-all.min.js',
    ];
    foreach ($resources as $k => &$v) {
        $v = get_static_url($v);
    }
    $echo = [];
    if (is_rich_text_editor_needed()) {
        $echo[] = '<script defer data-cfasync="false" src="' . get_static_url(PATH_PUBLIC_CONTENT_LEGACY_THEMES_PEAFOWL_LIB . 'js/quill.js') . '"></script>';
    }
    $echo[] = '<script defer data-cfasync="false" src="' . $resources['chevereto'] . '" id="chevereto-js"></script>';
    if (Handler::cond('captcha_needed')) {
        $script = match (getSetting('captcha_api')) {
            '2', 'hcaptcha' => <<<JS
                grecaptcha
                    .render(\$this.attr("id"), {
                        sitekey: CHV.obj.config.captcha.sitekey,
                        theme: "%t"
                    });
            JS,
            'turnstile' => <<<JS
                turnstile
                    .render("#" + \$this.attr("id"), {
                        sitekey: CHV.obj.config.captcha.sitekey,
                        theme: "%t",
                    });
            JS,
            '3' => <<<JS
                grecaptcha
                    .execute(CHV.obj.config.captcha.sitekey, {action:'recaptcha_action'})
                    .then(function(token) {
                        document
                            .getElementById('g-recaptcha-response')
                            .value = token;
                    });
            JS,
            default => throw new LogicException(message('Invalid captcha API')),
        };
        $echo[] = strtr('<script>
		captchaCallback = function() {
			$("[data-recaptcha-element]:empty:visible, #g-recaptcha").each(function() {
				var $this = $(this);
                ' . $script . '
			});
		};
		</script>', [
            '%k' => getSetting('captcha_sitekey'),
            '%t' => in_array(Handler::var('theme_palette_handle'), ['dark', 'imgur', 'deviantart'], true)
                ? 'dark'
                : 'light',
            '%script' => $script,
        ]);
        $echo[] = match (getSetting('captcha_api')) {
            '2' => '<script defer src="https://www.recaptcha.net/recaptcha/api.js?onload=captchaCallback&render=explicit"></script>',
            'hcaptcha' => '<script defer src="https://js.hcaptcha.com/1/api.js?onload=captchaCallback&render=explicit"></script>',
            '3' => '<script defer src="https://www.recaptcha.net/recaptcha/api.js?onload=captchaCallback&render=' . getSetting('captcha_sitekey') . '"></script>',
            'turnstile' => '<script src="https://challenges.cloudflare.com/turnstile/v0/api.js?onload=captchaCallback&render=explicit" async defer></script>',
            default => throw new LogicException(message('Invalid captcha API')),
        };
    }
    if (method_exists(Settings::class, 'getChevereto')) {
        $echo[] = '<script data-cfasync="false">var CHEVERETO = ' . json_encode(Settings::getChevereto()) . '</script>';
    }
    echo implode("\n", $echo);
}
function get_peafowl_item_list($item, $template, $tools, $tpl = 'image', array $requester = [], int $pos = 0)
{
    $isRequesterAdmin = (bool) ($requester['is_admin'] ?? false);
    $isRequesterManager = (bool) ($requester['is_manager'] ?? false);
    $conditional_replaces = [];
    $stock_tpl = match (true) {
        in_array($tpl, ['album', 'user/album', 'user/liked/album'], true) => 'ALBUM',
        in_array($tpl, ['user', 'user/user'], true) => 'USER',
        in_array($tpl, ['tag'], true) => 'TAG',
        default => 'IMAGE',
    };

    if ($stock_tpl === 'USER') {
        if ($item['is_private']) {
            if ($isRequesterAdmin || $isRequesterManager) {
                $item['name'] = '🔒 ' . $item['name'];
            } else {
                unset($item);
                $item = UserService::getPrivate();
            }
        }
    } else {
        if (array_key_exists('user', $item)
            && ($item['user']['url'] ?? null) === null
        ) {
            UserService::fill($item['user']);
        }
    }
    if (in_array($stock_tpl, ['IMAGE', 'ALBUM'], true)) {
        $item['liked'] = ! isset($item['like']['user_id'])
            ? 0
            : (
                (int) intval($requester['id'] ?? 0) == intval($item['like']['user_id'])
            );
    }
    $play_gif = false;
    if ($stock_tpl === 'IMAGE') {
        if ($item['is_animated']) {
            $play_gif = $item['display']['url'] !== $item['url'];
        }
    } else {
        $play_gif = (bool) ($item['images_slice'][0]['is_animated'] ?? false);
    }
    if (! $play_gif) {
        $conditional_replaces['tpl_list_item/item_image_play_gif'] = null;
    }
    $fill_tpl = $tpl;
    if ($stock_tpl === 'ALBUM' && $isRequesterAdmin === false && $item['privacy'] === 'password' && ! ($item['user']['id'] && $item['user']['id'] === ($requester['id'] ?? null)) && AlbumService::checkSessionPassword($item) === false) {
        $fill_tpl = 'album_password';
    }
    $filled_template = $template["tpl_list_item/{$fill_tpl}"];
    if (! getSetting('enable_likes') || (bool) ($requester['is_private'] ?? false)) {
        $conditional_replaces['tpl_list_item/item_like'] = null;
    }
    if (! getSetting('theme_show_social_share')) {
        $conditional_replaces['tpl_list_item/item_share'] = null;
        $conditional_replaces['tpl_list_item/item_album_guest_tools'] = null;
    }
    if (isset($item['user'])
        && ($item['user']['is_private'] ?? false)
        && ! $isRequesterAdmin
        && $item['user']['id'] != ($requester['id'] ?? null)
    ) {
        unset($item['user']);
        $item['user'] = UserService::getPrivate();
        $conditional_replaces['tpl_list_item/image_description_owner'] = null;
        $conditional_replaces['tpl_list_item/image_description_user'] = null;
        $conditional_replaces['tpl_list_item/image_description_guest'] = null;
    } else {
        $conditional_replaces['tpl_list_item/image_description_private'] = null;
    }
    if (isset($item['user'])
        && ($item['user']['is_private'] ?? false)
        && ($isRequesterAdmin || ($requester['is_manager'] ?? false))
    ) {
        $item['user']['name'] = '🔒 ' . $item['user']['name'];
    }
    $conditional_replaces[! isset($item['user'], $item['user']['id']) ? 'tpl_list_item/image_description_user' : 'tpl_list_item/image_description_guest'] = null;
    $conditional_replaces[! isset($item['user'], $item['user']['avatar']) ? 'tpl_list_item/image_description_user_avatar' : 'tpl_list_item/image_description_user_no_avatar'] = null;
    if ($stock_tpl === 'IMAGE') {
        $hasImageCover = isset($item['file_resource']['chain']['file']);
        $conditional_replaces['tpl_list_item/item_cover_type'] = $hasImageCover ? '--media' : '--bodyEmpty';
        $conditional_replaces['tpl_list_item/' . (! $hasImageCover ? 'image_cover_image' : 'image_cover_empty')] = null;
        if (! $hasImageCover || ! getSetting('theme_download_button')) {
            $conditional_replaces['tpl_list_item/item_image_download'] = null;
        }
    }
    if ($stock_tpl === 'ALBUM') {
        if ($item['privacy'] !== 'password'
            || (! $isRequesterAdmin || ($item['user']['id'] ?? null) !== ($requester['id'] ?? false))
        ) {
            $item['password'] = null;
        }
        if ($fill_tpl === 'album_password') {
            unset($item['images_slice']);
        }
        $hasImageCoverSlice = isset($item['images_slice'][0]['file_resource']);
        $conditional_replaces['tpl_list_item/item_cover_type'] = $hasImageCoverSlice
            ? '--media'
            : '--bodyEmpty';
        $conditional_replaces[
            'tpl_list_item/'
            . (
                (($item['image_count'] ?? 0) == 0 || ! $hasImageCoverSlice)
                    ? 'album_cover_image'
                    : 'album_cover_empty'
            )
        ] = null;
        if (isset($item['images_slice'])) {
            for ($i = 1; $i < count((array) $item['images_slice']); ++$i) {
                if (! $item['images_slice'][$i]['file_resource']['chain']['thumb']) {
                    continue;
                }
                $template['tpl_list_item/album_thumbs'] = str_replace("%{$i}", '', $template['tpl_list_item/album_thumbs']);
            }
        }
        $template['tpl_list_item/album_thumbs'] = preg_replace('/%[0-9]+(.*)%[0-9]+/', '', $template['tpl_list_item/album_thumbs']);
    }
    if ($stock_tpl === 'USER') {
        $conditional_replaces[($item['avatar'] ?? false) ? 'tpl_list_item/user_no_avatar' : 'tpl_list_item/user_avatar'] = null;
        foreach (['twitter', 'facebook', 'website'] as $social) {
            if (! isset($item[$social])) {
                $conditional_replaces['tpl_list_item/user_' . $social] = null;
            }
        }
        $conditional_replaces[empty($item['avatar']['url']) ? 'tpl_list_item/user_cover_image' : 'tpl_list_item/user_cover_empty'] = null;
        $conditional_replaces[empty($item['background']['url']) ? 'tpl_list_item/user_background_image' : 'tpl_list_item/user_background_empty'] = null;
    }
    $show_item_edit_tools = false;
    $show_item_public_tools = false;
    $show_admin_tools = false;
    if ($requester !== []) {
        if ($tools != null) {
            $show_item_edit_tools = ! is_array($tools);
            $show_item_public_tools = is_array($tools);
        }
        if ($isRequesterAdmin || ($requester['is_manager'] ?? false)) {
            $show_item_edit_tools = true;
            $show_item_public_tools = false;
            $show_admin_tools = true;
        }
    }
    if (($item['duration_time'] ?? '') == '') {
        $template['tpl_list_item/item_duration_time'] = null;
    }
    $stock_tpl_lower = strtolower($stock_tpl);
    // Guest tools only when the item template renders no other tools
    foreach ([
        'public' => $show_item_public_tools,
        'edit' => $show_item_edit_tools,
        'admin' => $show_admin_tools,
    ] as $tools_type => $show_tools) {
        if ($show_tools
            && str_contains($filled_template, "%tpl_list_item/item_{$stock_tpl_lower}_{$tools_type}_tools%")
        ) {
            $conditional_replaces["tpl_list_item/item_{$stock_tpl_lower}_guest_tools"] = null;
        }
    }
    if (! $show_item_public_tools) {
        $template['tpl_list_item/item_' . $stock_tpl_lower . '_public_tools'] = null;
    }
    if (! $show_item_edit_tools) {
        $template['tpl_list_item/item_' . $stock_tpl_lower . '_edit_tools'] = null;
    }
    if (! $show_admin_tools) {
        $template['tpl_list_item/item_' . $stock_tpl_lower . '_admin_tools'] = null;
    }
    foreach ($conditional_replaces as $k => $v) {
        $template[$k] = $v;
    }
    preg_match_all('#%(tpl_list_item/.*)%#', $filled_template, $matches);
    if (is_array($matches[1])) {
        foreach ($matches[1] as $k => $v) {
            $filled_template = replace_tpl_string($v, $template[$v], $filled_template);
        }
    }
    foreach ($template as $k => $v) {
        $filled_template = replace_tpl_string($k, $v, $filled_template);
    }
    // Get rid of the useless keys
    unset($item['original_exifdata']);
    // Now stock the item values
    $replacements = array_change_key_case(flatten_array($item, $stock_tpl . '_'), CASE_UPPER);
    unset($replacements['IMAGE_ORIGINAL_EXIFDATA']);
    if ($stock_tpl === 'IMAGE' or $stock_tpl === 'ALBUM') {
        $replacements['ITEM_URL_EDIT'] = url_to_relative($stock_tpl === 'IMAGE' ? $item['url_viewer'] : $item['url']) . '#edit';
    }
    // Public for the guest
    if (! array_key_exists('user', $item)) {
        $replacements['IMAGE_ALBUM_PRIVACY'] = 'public';
    }
    if (in_array($stock_tpl, ['IMAGE', 'ALBUM'], true)) {
        $nsfw = $stock_tpl === 'IMAGE'
            ? $item['nsfw']
            : ($item['images_slice'][0]['nsfw'] ?? '');
        $placeholder = $stock_tpl === 'IMAGE' ? 'IMAGE_FLAG' : 'ALBUM_COVER_FLAG';
        $replacements[$placeholder] = $nsfw ? 'unsafe' : 'safe';
    }
    $object = array_filter_array(
        $item,
        [
            'display',
            'extension',
            'filename',
            'height',
            'how_long_ago',
            'id_encoded',
            'file',
            'is_360',
            'medium',
            'frame',
            'name',
            'path_viewer',
            'size_formatted',
            'tags_string',
            'tags',
            'thumb',
            'title',
            'type',
            'url_frame',
            'url_short',
            'url_viewer',
            'url',
            'width',
        ]
    );
    if (isset($item['user'])) {
        $object['user'] = [];
        foreach (['avatar', 'url', 'username', 'name_short_html'] as $k) {
            $object['user'][$k] = $item['user'][$k] ?? '';
        }
    }
    $object['album'] = [
        'cta_html' => $item['album']['cta_html'] ?? '',
    ];
    $replacements['DATA_OBJECT'] = "data-object='"
        . rawurlencode(json_encode(G\array_utf8encode($object)))
        . "'";
    if ($stock_tpl === 'IMAGE') {
        $replacements['SIZE_TYPE'] = getSetting('theme_image_listing_sizing') . '-size';
        $hasAlbum = isset($item['album']['id_encoded']);
        if (! $hasAlbum) {
            $streamName = isset($item['user']['username'])
                ? UserService::getStreamName($item['user']['username'])
                : '';
            $replacements['IMAGE_ALBUM_ID_ENCODED'] = '';
            $replacements['IMAGE_ALBUM_PRIVACY'] = 'public';
            $replacements['IMAGE_ALBUM_URL'] = $item['user']['url'] ?? '';
            $replacements['IMAGE_ALBUM_NAME_TRUNCATED'] = truncate($streamName, 28);
        }
        $replacements['IMAGE_ALBUM_COVER_CLASS'] = $hasAlbum ? '' : 'hidden';
        $replacements['IMAGE_IS_ALBUM_COVER'] = (int) (
            $hasAlbum
            && ($item['album']['cover_id_encoded'] ?? null) === $item['id_encoded']
        );
    }
    $replacements['IMG_LOADING_ATTRIBUTE'] = $pos > 5
        ? 'lazy'
        : '';
    foreach ($replacements as $k => $v) {
        $filled_template = replace_tpl_string($k, $v, $filled_template);
    }
    $column_sizes = [
        'image' => 8,
        'album' => 8,
        'user' => 8,
    ];
    foreach ($column_sizes as $k => $v) {
        $filled_template = replace_tpl_string(
            'COLUMN_SIZE_' . strtoupper($k),
            (string) $v,
            $filled_template
        );
    }

    return $filled_template;
}
function replace_tpl_string(string $search, $replace, string $subject)
{
    return str_replace(
        '%' . $search . '%',
        (string) $replace,
        $subject
    );
}
// https://stackoverflow.com/a/9546215
function flatten_array($array, $prefix = '')
{
    $result = [];
    foreach ($array as $key => $value) {
        if (is_array($value)) {
            $result = $result + flatten_array($value, $prefix . $key . '_');
        } else {
            $result[$prefix . $key] = $value;
        }
    }

    return $result;
}
function chevereto_die(array|string $error_msg, $paragraph = null, $title = null)
{
    if (! is_array($error_msg) && check_value($error_msg)) {
        $error_msg = [$error_msg];
    }
    if ($paragraph == null) {
        $paragraph = 'The system has encountered errors <b>in your server setup</b> that must be fixed to use Chevereto:';
    }
    $solution = 'Need help? Check our <a href="https://chevereto.com" target="_blank">Support</a>.';
    $title = ($title != null) ? $title : 'System error';
    $handled_request = PATH_PUBLIC === '/' // @phpstan-ignore-line
        ? sanitize_path_slashes(server()['REQUEST_URI'] ?? '')
        : str_ireplace(
            Config::host()->hostnamePath(),
            '',
            add_trailing_slashes(server()['REQUEST_URI'] ?? '')
        );
    $base_request = explode('/', rtrim(str_replace('//', '/', str_replace('?', '/', $handled_request)), '/'))[0];
    if ($base_request === 'json' || $base_request === 'api') {
        $output = [
            'status_code' => 500,
            'status_txt' => get_set_status_header_desc(500),
            'error' => $title,
            'errors' => $error_msg,
        ];
        set_status_header(500);
        headersNoCache();
        json_prepare();
        json_document_output($output);
        exit(255);
    }
    $html = [
        '<h1>' . $title . '</h1>',
        '<p>' . $paragraph . '</p>',
    ];
    if (is_array($error_msg)) {
        $html[] = '<ul class="errors">';
        foreach ($error_msg as $error) {
            $html[] = '<li>' . $error . '</li>';
        }
        $html[] = '</ul>';
    }
    $html[] = '<p class="margin-bottom-0">' . $solution . '</p>';
    $html = implode('', $html);
    $template = PATH_PUBLIC_CONTENT_LEGACY_SYSTEM . 'template.php';
    require_once $template;
    exit(255);
}
// NCM: title, description, label, camera make, camera model, lens model, copyright, gps
/**
 * @return object|null JSON stdClass object
 */
function getFriendlyExif($Exif)
{
    if (gettype($Exif) === 'string') {
        $Exif = json_decode($Exif);
    }
    if ($Exif->Make ?? false) {
        $exif_one_line = [];
        if ($Exif->ExposureTime ?? false) {
            $Exposure = $Exif->ExposureTime . 's';
            $exif_one_line[] = $Exposure;
        }
        $fNumber = isset($Exif->FNumber)
            ? exifRationalToString($Exif->FNumber)
            : (
                isset($Exif->COMPUTED->ApertureFNumber)
                ? (explode('/', $Exif->COMPUTED->ApertureFNumber)[1] ?? null)
                : null
            );
        if ($fNumber !== null) {
            $Aperture = 'ƒ/' . $fNumber;
            $exif_one_line[] = $Aperture;
        }
        if ($Exif->ISOSpeedRatings ?? false) {
            $ISO = 'ISO' . (is_array($Exif->ISOSpeedRatings) ? $Exif->ISOSpeedRatings[0] : $Exif->ISOSpeedRatings);
            $exif_one_line[] = $ISO;
        }
        $focalLength = isset($Exif->FocalLength)
            ? exifRationalToString($Exif->FocalLength)
            : null;
        if ($focalLength !== null) {
            $FocalLength = $focalLength . ' mm';
            $exif_one_line[] = $FocalLength;
        }
        $exif_relevant = [
            'BrightnessValue',
            'ColorSpace',
            'Contrast',
            'DateTimeDigitized',
            'DateTimeModified',
            'DateTimeOriginal',
            'DigitalZoomRatio',
            'ExifVersion',
            'ExposureBiasValue',
            'ExposureCompensation',
            'ExposureMode',
            'ExposureProgram',
            'Flash',
            'GainControl',
            'LightSource',
            'MaxApertureValue',
            'MeteringMode',
            'Orientation',
            'ResolutionUnit',
            'Saturation',
            'SceneCaptureType',
            'SensingMethod',
            'Sharpness',
            'Software',
            'WhiteBalance',
            'XResolution',
            'YResolution',
        ];
        $ExifRelevant = [];
        foreach ($exif_relevant as $k) {
            if (property_exists($Exif, $k)) {
                $exifReadableValue = exifReadableValue($Exif, $k);
                if ($exifReadableValue !== null && ! is_array($exifReadableValue)) { // Just make sure to avoid this array
                    $ExifRelevant[$k] = $exifReadableValue;
                }
            }
        }
        $camera = $Exif->Make;
        if ($Exif->Model ?? false) {
            $camera .= ' ' . $Exif->Model;
        }
        $return = [
            'Simple' => [
                'Camera' => $camera,
                'Capture' => implode(' ', $exif_one_line),
            ],
            'Full' => array_merge([
                'CameraMake' => $Exif->Make,
                'CameraModel' => $Exif->Model ?? '',
                'ExposureTime' => $Exposure ?? '',
                'Aperture' => $Aperture ?? '',
                'ISO' => preg_replace('/iso/i', '', $ISO ?? ''),
                'FocalLength' => $FocalLength ?? '',
            ], $ExifRelevant),
        ];
        foreach ($return as $k => &$v) {
            if ($k === 'Full') {
                $v = array_filter((array) $v, 'strlen'); // @phpstan-ignore-line
            }
            foreach ($v as $kk => $vv) {
                $return[$k][$kk] = safe_html(strip_tags((string) $vv));
            }
        }

        return json_decode(json_encode($return), false);
    }

    return null;
}
function exifRationalToString(mixed $value): ?string
{
    if (is_array($value)) {
        $value = $value[0] ?? null;
    }
    if (is_string($value)
        && preg_match('#^\s*(-?\d+(?:\.\d+)?)\s*/\s*(\d+(?:\.\d+)?)\s*$#', $value, $m)
    ) {
        if ((float) $m[2] === 0.0) {
            return null;
        }
        $value = (float) $m[1] / (float) $m[2];
    }
    if (! is_numeric($value)) {
        return null;
    }

    return rtrim(rtrim(number_format((float) $value, 1, '.', ''), '0'), '.');
}
function exifLabel(string $key): string
{
    $labels = [
        'CameraMake' => _s('Camera make'),
        'CameraModel' => _s('Camera model'),
        'ExposureTime' => _s('Exposure time'),
        'Aperture' => _s('Aperture'),
        'ISO' => _s('ISO'),
        'FocalLength' => _s('Focal length'),
        'BrightnessValue' => _s('Brightness value'),
        'ColorSpace' => _s('Color space'),
        'Contrast' => _s('Contrast'),
        'DateTimeDigitized' => _s('Date time digitized'),
        'DateTimeModified' => _s('Date time modified'),
        'DateTimeOriginal' => _s('Date time original'),
        'DigitalZoomRatio' => _s('Digital zoom ratio'),
        'ExifVersion' => _s('Exif version'),
        'ExposureBiasValue' => _s('Exposure bias value'),
        'ExposureCompensation' => _s('Exposure compensation'),
        'ExposureMode' => _s('Exposure mode'),
        'ExposureProgram' => _s('Exposure program'),
        'Flash' => _s('Flash'),
        'GainControl' => _s('Gain control'),
        'LightSource' => _s('Light source'),
        'MaxApertureValue' => _s('Max aperture value'),
        'MeteringMode' => _s('Metering mode'),
        'Orientation' => _s('Orientation'),
        'ResolutionUnit' => _s('Resolution unit'),
        'Saturation' => _s('Saturation'),
        'SceneCaptureType' => _s('Scene capture type'),
        'SensingMethod' => _s('Sensing method'),
        'Sharpness' => _s('Sharpness'),
        'Software' => _s('Software'),
        'WhiteBalance' => _s('White balance'),
        'XResolution' => _s('X resolution'),
        'YResolution' => _s('Y resolution'),
    ];
    if (isset($labels[$key])) {
        return $labels[$key];
    }
    $label = preg_replace('/(?<=\w)(?=[A-Z])/', ' ', $key);

    return ctype_upper(preg_replace('/\s+/', '', $label)) ? $key : $label;
}
function exifReadableValue($Exif, $key)
{
    $table = [
        'PhotometricInterpretation' => [
            0 => 'WhiteIsZero',
            1 => 'BlackIsZero',
            2 => 'RGB',
            3 => 'RGB Palette',
            4 => 'Transparency Mask',
            5 => 'CMYK',
            6 => 'YCbCr',
            8 => 'CIELab',
            9 => 'ICCLab',
            10 => 'ITULab',
            32803 => 'Color Filter Array',
            32844 => 'Pixar LogL',
            32845 => 'Pixar LogLuv',
            34892 => 'Linear Raw',
        ],
        'ColorSpace' => [
            1 => 'sRGB',
            2 => 'Adobe RGB',
            65533 => 'Wide Gamut RGB',
            65534 => 'ICC Profile',
            65535 => 'Uncalibrated',
        ],
        'Orientation' => [
            1 => 'Horizontal (normal)',
            2 => 'Mirror horizontal',
            3 => 'Rotate 180',
            4 => 'Mirror vertical',
            5 => 'Mirror horizontal and rotate 270 CW',
            6 => 'Rotate 90 CW',
            7 => 'Mirror horizontal and rotate 90 CW',
            8 => 'Rotate 270 CW',
        ],
        'ResolutionUnit' => [
            1 => 'None',
            2 => 'inches',
            3 => 'cm',
        ],
        'ExposureProgram' => [
            0 => 'Not Defined',
            1 => 'Manual',
            2 => 'Program AE',
            3 => 'Aperture-priority AE',
            4 => 'Shutter speed priority AE',
            5 => 'Creative (Slow speed)',
            6 => 'Action (High speed)',
            7 => 'Portrait',
            8 => 'Landscape',
            9 => 'Bulb',
        ],
        'MeteringMode' => [
            0 => 'Unknown',
            1 => 'Average',
            2 => 'Center-weighted average',
            3 => 'Spot',
            4 => 'Multi-spot',
            5 => 'Multi-segment',
            6 => 'Partial',
            255 => 'Other',
        ],
        'ExposureMode' => [
            0 => 'Auto',
            1 => 'Manual',
            2 => 'Auto bracket',
        ],
        'SensingMethod' => [
            1 => 'Monochrome area',
            2 => 'One-chip color area',
            3 => 'Two-chip color area',
            4 => 'Three-chip color area',
            5 => 'Color sequential area',
            6 => 'Monochrome linear',
            7 => 'Trilinear',
            8 => 'Color sequential linear',
        ],
        'SceneCaptureType' => [
            0 => 'Standard',
            1 => 'Landscape',
            2 => 'Portrait',
            3 => 'Night',
        ],
        'GainControl' => [
            0 => 'None',
            1 => 'Low gain up',
            2 => 'High gain up',
            3 => 'Low gain down',
            4 => 'High gain down',
        ],
        'Saturation' => [
            0 => 'Normal',
            1 => 'Low',
            2 => 'High',
        ],
        'Sharpness' => [
            0 => 'Normal',
            1 => 'Soft',
            2 => 'Hard',
        ],
        'Flash' => [
            0 => 'No Flash',
            1 => 'Fired',
            5 => 'Fired, Return not detected',
            7 => 'Fired, Return detected',
            8 => 'On, Did not fire',
            9 => 'On, Fired',
            13 => 'On, Return not detected',
            15 => 'On, Return detected',
            16 => 'Off, Did not fire',
            20 => 'Off, Did not fire, Return not detected',
            24 => 'Auto, Did not fire',
            25 => 'Auto, Fired',
            29 => 'Auto, Fired, Return not detected',
            31 => 'Auto, Fired, Return detected',
            32 => 'No flash function',
            48 => 'Off, No flash function',
            65 => 'Fired, Red-eye reduction',
            69 => 'Fired, Red-eye reduction, Return not detected',
            71 => 'Fired, Red-eye reduction, Return detected',
            73 => 'On, Red-eye reduction',
            77 => 'On, Red-eye reduction, Return not detected',
            79 => 'On, Red-eye reduction, Return detected',
            80 => 'Off, Red-eye reduction',
            88 => 'Auto, Did not fire, Red-eye reduction',
            89 => 'Auto, Fired, Red-eye reduction',
            93 => 'Auto, Fired, Red-eye reduction, Return not detected',
            95 => 'Auto, Fired, Red-eye reduction, Return detected',
        ],
        'LightSource' => [
            0 => 'Unknown',
            1 => 'Daylight',
            2 => 'Fluorescent',
            3 => 'Tungsten (Incandescent)',
            4 => 'Flash',
            9 => 'Fine Weather',
            10 => 'Cloudy',
            11 => 'Shade',
            12 => 'Daylight Fluorescent',
            13 => 'Day White Fluorescent',
            14 => 'Cool White Fluorescent',
            15 => 'White Fluorescent',
            16 => 'Warm White Fluorescent',
            17 => 'Standard Light A',
            18 => 'Standard Light B',
            19 => 'Standard Light C',
            20 => 'D55',
            21 => 'D65',
            22 => 'D75',
            23 => 'D50',
            24 => 'ISO Studio Tungsten',
            255 => 'Other',
        ],
    ];
    $table['Contrast'] = $table['Saturation'];
    if (is_object($Exif) and is_array($Exif->{$key})) {
        $value_arr = [];
        foreach ($Exif->{$key} as $k) {
            $value_arr[] = $table[$key][$k];
        }
        $value = implode(', ', $value_arr);
    } else {
        $value = $table[$key][$Exif->{$key}] ?? $Exif->{$key};
    }
    switch ($key) {
        case 'DateTime':
        case 'DateTimeOriginal':
        case 'DateTimeDigitized':
        case 'DateTimeModified':
            $value = $value != null
                ? preg_replace('/(\d{4})(:)(\d{2})(:)(\d{2})/', '$1-$3-$5', $value)
                : null;

            break;
        case 'WhiteBalance':
            $value = $value == 0 ? 'Auto' : $value;

            break;
        case 'XResolution':
        case 'YResolution':
            $value = $value ? (strval($value) . ' dpi') : null;

            break;
    }

    return $value ?? null;
}
function arr_printer($arr, $tpl = '', $wrap = [])
{
    ksort($arr);
    $rtn = '';
    $rtn .= $wrap[0];
    foreach ($arr as $k => $v) {
        if (is_array($v)) {
            $rtn .= strtr($tpl, [
                '%K' => $k,
                '%V' => arr_printer($v, $tpl, $wrap),
            ]);
        } else {
            $rtn .= strtr($tpl, [
                '%K' => $k,
                '%V' => $v,
            ]);
        }
    }
    $rtn .= $wrap[1];

    return $rtn;
}
function versionize_src($src)
{
    return $src
        . '?'
        . hashString(get_chevereto_version());
}
function show_banner($banner, $sfw = true)
{
    if (! (bool) env()['CHEVERETO_ENABLE_BANNERS']) {
        return;
    }
    if (! $sfw) {
        $banner .= '_nsfw';
    }
    $banner_code = trim(get_banner_code($banner, false));
    if ($banner_code !== '') {
        echo '<div id="' . $banner . '" class="ad-banner">' . $banner_code . '</div>';
    }
}
function getComments(
    string $url,
    string $id,
    ?string $title = null
): string {
    $html = '';
    switch (getSetting('comments_api')) {
        case 'js':
            $html = strval(getSetting('comment_code'));

            break;
        case 'disqus':
            $disqus_secret = getSetting('disqus_secret_key');
            $disqus_public = getSetting('disqus_public_key');
            if (! empty($disqus_secret) && ! empty($disqus_public)) {
                $data = [];
                $logged_user = Login::getUser();
                if ($logged_user !== []) {
                    $data = [
                        'id' => $logged_user['id_encoded'],
                        'username' => $logged_user['name'],
                        'email' => $logged_user['email'],
                        'avatar' => $logged_user['avatar']['url'] ?? '',
                        'url' => $logged_user['url'],
                    ];
                }
                $message = base64_encode(json_encode($data));
                $timestamp = time();
                $hmac = dsq_hmacsha1($message . ' ' . $timestamp, $disqus_secret);
                $auth = $message . ' ' . $hmac . ' ' . $timestamp;
            }
            $template = '<div id="disqus_thread"></div>
<script>
var disqus_config = function() {
	this.page.url = "{{ PAGE_URL }}";
	this.page.identifier = "{{ PAGE_ID }}";
    this.language = "{{ LANGUAGE_CODE }}";
	this.page.remote_auth_s3 = "%auth%";
	this.page.api_key = "%api_key%";
};
(function() {
	var d = document, s = d.createElement("script");
	s.src = "//%shortname%.disqus.com/embed.js";
	s.setAttribute("data-timestamp", +new Date());
	(d.head || d.body).appendChild(s);
})();
document.addEventListener("paletteChanged", function (e) {
    if (document.readyState == "complete") {
        DISQUS.reset({ reload: true, config: disqus_config });
    }
});
</script>
<noscript>Please enable JavaScript to view the <a href="https://disqus.com/?ref_noscript">comments powered by Disqus.</a></noscript>';
            $html = strtr($template, [
                '%shortname%' => getSetting('disqus_shortname'),
                '%auth%' => $auth ?? null,
                '%api_key%' => $disqus_public,
            ]);

            break;
    }

    return strtr($html, [
        '{{ PAGE_URL }}' => $url,
        '{{ PAGE_ID }}' => $id,
        '{{ PAGE_TITLE }}' => $title ?? '',
        '{{ LANGUAGE_CODE }}' => get_language_used()['base'],
    ]);
}

function getThemeLogo(): string
{
    $logo = getSetting('logo_' . getSetting('logo_type'));
    if (getSetting('logo_type') !== 'text') {
        return '<img src="'
            . get_system_image_url($logo)
            . '" alt="'
            . getSetting('website_name', true)
            . '">';
    }

    return Handler::var('safe_html_website_name');
}

function badgePaid(string $edition): string
{
    if (! (bool) env()['CHEVERETO_ENABLE_EXPOSE_PAID_FEATURES']) {
        return '';
    }
    if (in_array($edition, editionCombo()[env()['CHEVERETO_EDITION']], true)) {
        return '';
    }

    return sprintf('<span class="badge badge--paid">%s</span>', $edition);
}

function linkPaid(string $edition): ?string
{
    if (! (bool) env()['CHEVERETO_ENABLE_EXPOSE_PAID_FEATURES']) {
        return null;
    }
    if (in_array($edition, editionCombo()[env()['CHEVERETO_EDITION']], true)) {
        return null;
    }

    return 'https://chevereto.com/pricing';
}

function tooltipPaid(string $edition): string
{
    if (in_array($edition, editionCombo()[env()['CHEVERETO_EDITION']], true)) {
        return '';
    }

    return ' title="'
        . _s('This is a paid feature (%s edition)', $edition)
        . '"'
        . ' rel="tooltip"'
        . ' data-tiptip="right"';
}

function inputDisabledPaid(string $edition): string
{
    $tooltip = tooltipPaid($edition);
    if ($tooltip === '') {
        return '';
    }

    return ' disabled="disabled"' . $tooltip;
}

function getIpButtonsArray(array $bannedIp, string $ip): array
{
    $hrefSearchButton = get_base_url('search/images/?q=ip:%1$s');
    $buttonLabel = _s('Search');
    $buttonSearchIp = '<a class="btn btn-small default" href="' . $hrefSearchButton . '"><i class="fas fa-search"></i> ' . $buttonLabel . '</a>';
    $buttonBanIp = '';
    if ((bool) env()['CHEVERETO_ENABLE_IP_BANS']) {
        $buttonLabelBan = _s('Ban');
        $buttonLabelBanned = _s('Banned');
        $ipBanAttribute = '';
        $ipBanNoticeClass = 'default--hover';
        $hrefNoticeButtonAttribute = '';
        $ipBanAttribute = ' data-modal="form" data-args="%IP" data-target="modal-add-ip_ban" data-options=\'{"forced": true}\' data-content="ban_ip"';
        $buttonBanIp = $bannedIp === []
            ? ('<a class="btn btn-small default"' . $ipBanAttribute . '><i class="fas fa-ban"></i> ' . $buttonLabelBan . '</a>')
            : '';
        $ipBanNotice = '<a class="btn btn-small '
            . $ipBanNoticeClass
            . ($bannedIp !== [] ? '' : ' hidden')
            . '" '
            . $hrefNoticeButtonAttribute
            . '  data-content="banned_ip"><i class="fas fa-ban"></i> '
            . $buttonLabelBanned
            . '</a>';
        $buttonBanIp = ' '
            . $buttonBanIp
            . $ipBanNotice;
    }

    return [
        'label' => _s('IP Address'),
        'content' => sprintf(str_replace(
            '%IP',
            '%1$s',
            '<a rel="external" href="'
            . Settings::IP_WHOIS_URL
            . '" target="_blank">%1$s</a>'
            . '<div>'
            . $buttonSearchIp
            . $buttonBanIp
            . '</div>'
        ), $ip),
    ];
}

function json_output(int $code, array $array = []): void
{
    set_status_header($code);
    $array = array_merge($array, [
        'status_code' => $code,
        'status_txt' => get_set_status_header_desc($code),
    ]);
    echo json_encode($array);
    exit(0);
}
