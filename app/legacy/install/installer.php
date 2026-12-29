<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Chevere\VarSupport\StorableVariable;
use Chevereto\Legacy\Classes\DB;
use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\Classes\UserService;
use Chevereto\Legacy\Classes\Variable;
use Chevereto\Legacy\G\Handler;
use function Chevere\Filesystem\filePhpReturnForPath;
use function Chevere\Message\message;
use function Chevere\Parameter\getType;
use function Chevere\Standard\randomString;
use function Chevereto\Encryption\encodeEncrypt;
use function Chevereto\Encryption\hasEncryption;
use function Chevereto\Encryption\randomKey;
use function Chevereto\Legacy\chevereto_die;
use function Chevereto\Legacy\cheveretoVersionInstalled;
use function Chevereto\Legacy\G\bytes_to_mb;
use function Chevereto\Legacy\G\debug;
use function Chevereto\Legacy\G\get_ini_bytes;
use function Chevereto\Legacy\G\hasEnvDbInfo;
use function Chevereto\Legacy\G\logger;
use function Chevereto\Legacy\G\redirect;
use function Chevereto\Legacy\G\set_status_header;
use function Chevereto\Legacy\G\starts_with;
use function Chevereto\Legacy\G\str_replace_first;
use function Chevereto\Legacy\G\str_replace_last;
use function Chevereto\Legacy\get_chevereto_version;
use function Chevereto\Legacy\getPreCodeHtml;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Vars\env;
use function Chevereto\Vars\post;

if (PHP_SAPI !== 'cli') {
    /** @var Handler $handler */
    $context = $handler->requestArray()[0] ?? false;
    if (! $context) {
        throw new LogicException(
            message('Missing context')
        );
    }
    if (! in_array($context, ['install', 'update'], true)) {
        throw new LogicException(message('Invalid context'));
    }
}
if (cheveretoVersionInstalled() !== ''
    && (PHP_SAPI !== 'cli' && ! Login::isAdmin())
) {
    set_status_header(403);

    throw new LogicException(message('Request denied. You must be an admin to be here.'), 403);
}
if ((env()['CHEVERETO_TENANT'] ?? '') !== '') {
    $isolationMode = env()['CHEVERETO_TENANTS_DB_ISOLATION_MODE'] ?? '';
    if (! in_array($isolationMode, ['table', 'database'], true)) {
        throw new RuntimeException('Missing or invalid CHEVERETO_TENANTS_DB_ISOLATION_MODE', 600);
    }
    if (
        (
            $isolationMode === 'table'
            && env()['CHEVERETO_DB_TABLE_PREFIX'] === env()['CHEVERETO_DB_TABLE_ROOT_PREFIX']
        )
        || env()['CHEVERETO_CACHE_KEY_PREFIX'] === env()['CHEVERETO_CACHE_KEY_ROOT_PREFIX']
    ) {
        throw new LogicException(
            'Tenant namespace collision detected. Refusing install/update with root prefixes.',
            600
        );
    }
}
if (function_exists('opcache_reset')) {
    try {
        opcache_reset();
        // @phpstan-ignore-next-line
    } catch (Throwable) {
        // Ignore, Zend OPcache API is restricted by "restrict_api" configuration directive
    }
}
$doctitles = [
    'connect' => 'Database connection',
    'ready' => 'Ready to install',
    'finished' => 'Installation complete',
    'env' => 'Update app/env.php',
    'already' => 'Already installed',
    'update' => 'Update needed',
    'updated' => 'Update complete',
    'update_failed' => 'Update failed',
];
$doing = 'connect';
$db_array = [
    'db_host' => true,
    'db_name' => true,
    'db_user' => true,
    'db_pass' => false,
    'db_tablePrefix' => false,
    'db_port' => false,
];
$error = false;
$db_conn_error = "Can't connect to the target database. The server replied with this:<br>%s<br><br>Please fix your MySQL info.";
$installed_version = cheveretoVersionInstalled();
/**
 * If value is scalar, it is either string or bool
 * If the value is array, it will use ['typeset', $value] where typeset is one of string|int|float|bool|array
 */
$settings_updates = [
    '3.0.0' => [
        'analytics_code' => '',
        'auto_language' => true, // @5.0.0 Migrated to strict typeset
        'comment_code' => '',
        'default_language' => 'en',
        'default_timezone' => 'America/Santiago',
        'email_from_email' => 'from@chevereto.internal',
        'email_from_name' => 'Chevereto',
        'email_incoming_email' => 'incoming@chevereto.internal',
        'email_mode' => env()['CHEVERETO_SERVICING'] === 'server'
            ? 'mail'
            : '',
        'email_smtp_server' => '',
        'email_smtp_server_password' => '',
        'email_smtp_server_port' => 0, // @5.0.0 Migrated to strict typeset
        'email_smtp_server_security' => '',
        'email_smtp_server_username' => '',
        'enable_uploads' => true, // @5.0.0 Migrated to strict typeset
        'flood_uploads_day' => 1000, // @5.0.0 Migrated to strict typeset
        'flood_uploads_hour' => 500, // @5.0.0 Migrated to strict typeset
        'flood_uploads_minute' => 50, // @5.0.0 Migrated to strict typeset
        'flood_uploads_month' => 10000, // @5.0.0 Migrated to strict typeset
        'flood_uploads_notify' => false, // @5.0.0 Migrated to strict typeset
        'flood_uploads_protection' => true, // @5.0.0 Migrated to strict typeset
        'flood_uploads_week' => 5000, // @5.0.0 Migrated to strict typeset
        'guest_uploads' => false, // @5.0.0 Migrated to strict typeset
        'listing_items_per_page' => 24, // @5.0.0 Migrated to strict typeset
        'maintenance' => false, // @5.0.0 Migrated to strict typeset
        'captcha' => false, // @5.0.0 Migrated to strict typeset
        'captcha_secret' => '',
        'captcha_sitekey' => '',
        'captcha_threshold' => 5, // @5.0.0 Migrated to strict typeset
        'theme' => 'Peafowl',
        'upload_filenaming' => 'original',
        'upload_image_path' => 'images',
        'upload_medium_size' => 500, // @5.0.0 Migrated to strict typeset
        'upload_storage_mode' => 'datefolder',
        'upload_thumb_height' => 320, // @5.0.0 Migrated to strict typeset
        'upload_thumb_width' => 320, // @5.0.0 Migrated to strict typeset
        'website_description' => 'A free image hosting service powered by Chevereto',
        'website_doctitle' => 'Chevereto image hosting',
        'website_name' => 'Chevereto',
    ],
    '3.0.1' => null,
    '3.0.2' => null,
    '3.0.3' => null,
    '3.0.4' => null,
    '3.0.5' => null,
    '3.1.0' => [
        'website_explore_page' => true, // @5.0.0 Migrated to strict typeset
    ],
    '3.1.1' => null,
    '3.1.2' => null,
    '3.2.0' => [
        'enable_signups' => false, // @5.0.0 Migrated to strict typeset
    ],
    '3.2.1' => null,
    '3.2.2' => [
        'favicon_image' => 'default/favicon.png',
        'logo_image' => 'default/logo.png',
        'logo_vector' => 'default/logo.svg',
        'theme_custom_css_code' => '',
        'theme_custom_js_code' => '',
    ],
    '3.2.3' => [
        'website_keywords' => 'image sharing, image hosting, chevereto',
        'watermark_enable' => false, // @5.0.0 Migrated to strict typeset
        'watermark_image' => 'default/watermark.png',
        'watermark_position' => 'center center',
        'watermark_margin' => 10, // @5.0.0 Migrated to strict typeset
        'watermark_opacity' => 50, // @5.0.0 Migrated to strict typeset
        'banner_home_after_cover' => '',
        'banner_home_after_listing' => '',
        'banner_image_image-viewer_foot' => '',
        'banner_image_image-viewer_top' => '',
        'banner_image_after_image-viewer' => '',
        'banner_image_after_header' => '',
        'banner_image_before_header' => '',
        'banner_image_footer' => '',
        'banner_content_tab-about_column' => '',
        'banner_content_before_comments' => '',
        'banner_explore_after_top' => '',
        'banner_user_after_top' => '',
        'banner_user_before_listing' => '',
        'banner_album_before_header' => '',
        'banner_album_after_header' => '',
    ],
    '3.2.4' => null,
    '3.2.5' => [
        'api_v1_key' => randomString(64),
    ],
    '3.2.6' => null,
    '3.3.0' => [
        'listing_pagination_mode' => 'classic',
        'banner_listing_before_pagination' => '',
        'banner_listing_after_pagination' => '',
        'show_nsfw_in_listings' => false, // @5.0.0 Migrated to strict typeset
        'show_banners_in_nsfw' => false, // @5.0.0 Migrated to strict typeset
        'website_privacy_mode' => 'public',
        'website_content_privacy_mode' => 'default',
    ],
    '3.3.1' => null,
    '3.3.2' => [
        'show_nsfw_in_random_mode' => false, // @5.0.0 Migrated to strict typeset
    ],
    '3.4.0' => null,
    '3.4.1' => null,
    '3.4.2' => null,
    '3.4.3' => [
        'cdn' => false, // @5.0.0 Migrated to strict typeset
        'cdn_url' => '',
    ],
    '3.4.4' => [
        'website_search' => true, // @5.0.0 Migrated to strict typeset
        'website_random' => true, // @5.0.0 Migrated to strict typeset
        'theme_logo_height' => '', // @5.0.0 Migrated to strict typeset
        'theme_show_social_share' => true, // @5.0.0 Migrated to strict typeset
    ],
    '3.4.5' => [
        'require_user_email_confirmation' => true, // @5.0.0 Migrated to strict typeset
        'require_user_email_social_signup' => true, // @5.0.0 Migrated to strict typeset
    ],
    '3.4.6' => null,
    '3.5.0' => null,
    '3.5.1' => null,
    '3.5.2' => null,
    '3.5.3' => null,
    '3.5.4' => null,
    '3.5.5' => null,
    '3.5.6' => null,
    '3.5.7' => null,
    '3.5.8' => null,
    '3.5.9' => null,
    '3.5.10' => null,
    '3.5.11' => null,
    '3.5.12' => [
        'theme_download_button' => true, // @5.0.0 Migrated to strict typeset
        'theme_nsfw_upload_checkbox' => true, // @5.0.0 Migrated to strict typeset
        // 'theme_image_listing_sizing' => 'fixed', // @5.0.4 Fluid by default
    ],
    '3.5.13' => null,
    '3.5.14' => null,
    '3.5.15' => [
        'listing_columns_phone' => 2, // @5.0.0 Migrated to strict typeset
        'listing_columns_phablet' => 3, // @5.0.0 Migrated to strict typeset
        'listing_columns_tablet' => 4, // @5.0.0 Migrated to strict typeset
        'listing_columns_laptop' => 5, // @5.0.0 Migrated to strict typeset
        'listing_columns_desktop' => 6, // @5.0.0 Migrated to strict typeset
        'homepage_style' => 'landing',
        'homepage_cover_image' => 'default/home_cover.jpg',
        'homepage_uids' => [], // @5.0.0 Migrated to strict typeset
        'homepage_endless_mode' => false, // @5.0.0 Migrated to strict typeset
    ],
    '3.5.16' => null,
    '3.5.17' => null,
    '3.5.18' => null,
    '3.5.19' => [
        'user_image_avatar_max_filesize_mb' => 1.0, // @5.0.0 Migrated to strict typeset
        'user_image_background_max_filesize_mb' => 2.0, // @5.0.0 Migrated to strict typeset
    ],
    '3.5.20' => [
        'theme_image_right_click' => false, // @5.0.0 Migrated to strict typeset
    ],
    '3.5.21' => null,
    '3.6.0' => [
        'theme_show_exif_data' => true, // @5.0.0 Migrated to strict typeset
        'logo_image_homepage' => 'default/logo_homepage.png',
        'logo_vector_homepage' => 'default/logo_homepage.svg',
        'homepage_cta_color' => 'accent',
        'homepage_cta_outline' => false, // @5.0.0 Migrated to strict typeset
        'watermark_enable_guest' => true, // @5.0.0 Migrated to strict typeset
        'watermark_enable_user' => true, // @5.0.0 Migrated to strict typeset
        'watermark_enable_admin' => true, // @5.0.0 Migrated to strict typeset
    ],
    '3.6.1' => [
        'homepage_title_html' => '',
        'homepage_paragraph_html' => '',
        'homepage_cta_html' => '',
        'homepage_cta_fn' => '',
        'homepage_cta_fn_extra' => '',
        'language_chooser_enable' => true, // @5.0.0 Migrated to strict typeset
        'languages_disable' => [], // @5.0.0 Migrated to strict typeset
    ],
    '3.6.2' => [
        'website_mode' => 'community',
        'website_mode_personal_routing' => '',
        'website_mode_personal_uid' => 0, // @5.0.0 Migrated to strict typeset
    ],
    '3.6.3' => null,
    '3.6.4' => [
        'enable_cookie_law' => false, // @5.0.0 Migrated to strict typeset
        'theme_nsfw_blur' => false, // @5.0.0 Migrated to strict typeset
    ],
    '3.6.5' => [
        'watermark_target_min_height' => 100, // @5.0.0 Migrated to strict typeset
        'watermark_target_min_width' => 100, // @5.0.0 Migrated to strict typeset
        'watermark_percentage' => 4, // @5.0.0 Migrated to strict typeset
        'watermark_enable_file_gif' => false, // @5.0.0 Migrated to strict typeset
    ],
    '3.6.6' => null,
    '3.6.7' => null,
    '3.6.8' => [
        'upload_image_exif' => true, // @5.0.0 Migrated to strict typeset
        'upload_image_exif_user_setting' => true, // @5.0.0 Migrated to strict typeset
        'enable_expirable_uploads' => true, // @5.0.0 Migrated to strict typeset
        'banner_home_after_cover_nsfw' => '',
        'banner_home_after_listing_nsfw' => '',
        'banner_image_image-viewer_foot_nsfw' => '',
        'banner_image_image-viewer_top_nsfw' => '',
        'banner_image_after_image-viewer_nsfw' => '',
        'banner_image_after_header_nsfw' => '',
        'banner_image_before_header_nsfw' => '',
        'banner_image_footer_nsfw' => '',
        'banner_content_tab-about_column_nsfw' => '',
        'banner_content_before_comments_nsfw' => '',
        'banner_explore_after_top_nsfw' => '',
        'banner_user_after_top_nsfw' => '',
        'banner_user_before_listing_nsfw' => '',
        'banner_album_before_header_nsfw' => '',
        'banner_album_after_header_nsfw' => '',
        'banner_listing_before_pagination_nsfw' => '',
        'banner_listing_after_pagination_nsfw' => '',
    ],
    '3.6.9' => null,
    '3.7.0' => null,
    '3.7.1' => null,
    '3.7.2' => [
        'upload_medium_size' => 750, // @5.0.0 Migrated to strict typeset
        'upload_medium_fixed_dimension' => 'width',
    ],
    '3.7.3' => [
        'enable_followers' => 1, // @5.0.0 Migrated to strict typeset
        'enable_likes' => 1, // @5.0.0 Migrated to strict typeset
        'enable_consent_screen' => false, // @5.0.0 Migrated to strict typeset
        'user_minimum_age' => 0, // @5.0.0 Migrated to strict typeset
        'consent_screen_cover_image' => 'default/consent-screen_cover.jpg',
    ],
    '3.7.4' => null,
    '3.7.5' => [
        'enable_redirect_single_upload' => false, // @5.0.0 Migrated to strict typeset
        'route_image' => 'image',
        'route_album' => 'album',
    ],
    '3.8.0' => [
        'enable_duplicate_uploads' => false, // @5.0.0 Migrated to strict typeset
    ],
    '3.8.1' => null,
    '3.8.2' => null,
    '3.8.3' => null, // <-- Chevereto Free hook -->
    '3.8.4' => [
        'banner_home_before_title' => '',
        'banner_home_after_cta' => '',
        'banner_home_before_title_nsfw' => '',
        'banner_home_after_cta_nsfw' => '',
        'upload_threads' => 2, // @5.0.0 Migrated to strict typeset
        'enable_automatic_updates_check' => true, // @5.0.0 Migrated to strict typeset
        'comments_api' => 'js',
        'disqus_shortname' => '',
        'disqus_public_key' => '',
        'disqus_secret_key' => '',
    ],
    '3.8.5' => null,
    '3.8.6' => null,
    '3.8.7' => null,
    '3.8.8' => null,
    '3.8.9' => null,
    '3.8.10' => null,
    '3.8.11' => null,
    '3.8.12' => [
        'upload_max_image_height' => 0, // @5.0.0 Migrated to strict typeset
        'upload_max_image_width' => 0, // @5.0.0 Migrated to strict typeset
    ],
    '3.8.13' => null,
    '3.9.0' => [
        'auto_delete_guest_uploads' => '',
    ],
    '3.9.1' => null,
    '3.9.2' => null,
    '3.9.3' => null,
    '3.9.4' => null,
    '3.9.5' => null,
    '3.10.0' => null,
    '3.10.1' => null,
    '3.10.2' => [
        'enable_user_content_delete' => true, // @5.0.0 Migrated to strict typeset
    ],
    '3.10.3' => [
        'enable_plugin_route' => true, // @5.0.0 Migrated to strict typeset
        'sdk_pup_url' => '',
    ],
    '3.10.4' => null,
    '3.10.5' => null,
    '3.10.6' => [
        'website_explore_page_guest' => true, // @5.0.0 Migrated to strict typeset
        'explore_albums_min_image_count' => 1, // @5.0.0 Migrated to strict typeset
        'notify_user_signups' => false, // @5.0.0 Migrated to strict typeset
    ],
    '3.10.7' => null,
    '3.10.8' => null,
    '3.10.9' => null,
    '3.10.10' => null,
    '3.10.11' => null,
    '3.10.12' => null,
    '3.10.13' => null,
    '3.10.14' => null,
    '3.10.15' => null,
    '3.10.16' => null,
    '3.10.17' => null,
    '3.10.18' => null,
    '3.11.0' => null,
    '3.11.1' => [
        'seo_album_urls' => true, // @5.0.0 Migrated to strict typeset
        'seo_image_urls' => true, // @5.0.0 Migrated to strict typeset
    ],
    '3.12.0' => null,
    '3.12.1' => null,
    '3.12.2' => null,
    '3.12.3' => null,
    '3.12.4' => [
        'upload_gui' => 'page',
        'captcha_api' => 'hcaptcha',
    ],
    '3.12.5' => null,
    '3.12.6' => null,
    '3.12.7' => null,
    '3.12.8' => [
        'force_captcha_contact_page' => true, // @5.0.0 Migrated to strict typeset
    ],
    '3.12.9' => null,
    '3.12.10' => null,
    '3.13.0' => [
        'dump_update_query' => false, // @5.0.0 Migrated to strict typeset
    ],
    '3.13.1' => null,
    '3.13.2' => null,
    '3.13.3' => null,
    '3.13.4' => [
        'enable_powered_by' => true, // @5.0.0 Migrated to strict typeset
        'akismet' => false, // @5.0.0 Migrated to strict typeset
        'akismet_api_key' => '',
        'stopforumspam' => false, // @5.0.0 Migrated to strict typeset
    ],
    '3.13.5' => null,
    '3.14.0' => null,
    '3.14.1' => null,
    '3.15.0' => [
        'theme_show_embed_content_for' => 'all',
    ],
    '3.15.1' => null,
    '3.15.2' => null,
    '3.16.0' => [
        'moderate_uploads' => '', // ,all,guest,
        'image_lock_nsfw_editing' => false, // @5.0.0 Migrated to strict typeset
    ],
    '3.16.1' => null,
    '3.16.2' => null,
    '3.17.0' => null,
    '3.17.1' => null,
    '3.17.2' => null,
    '3.18.0' => null,
    '3.18.1' => null,
    '3.18.2' => null,
    '3.18.3' => null,
    '3.20.0' => null,
    '3.20.1' => null,
    '3.20.2' => null,
    '3.20.3' => null,
    '3.20.4' => null,
    '3.20.5' => null,
    '3.20.6' => null,
    '3.20.7' => null,
    '3.20.8' => [
        'enable_uploads_url' => false, // @5.0.0 Migrated to strict typeset
    ],
    '3.20.9' => null,
    '3.20.10' => null,
    '3.20.11' => null,
    '3.20.12' => null,
    '3.20.13' => null,
    '3.20.14' => null,
    '3.20.15' => null,
    '3.20.16' => null,
    '3.20.17' => null,
    '3.20.18' => null,
    '3.20.19' => null,
    '3.20.20' => null, // EOL
    '4.0.0.beta.1' => null,
    '4.0.0.beta.2' => null,
    '4.0.0.beta.3' => null,
    '4.0.0.beta.4' => null,
    '4.0.0.beta.5' => [
        'logo_type' => 'vector',
    ],
    '4.0.0.beta.7' => [
        'route_user' => 'user',
        'root_route' => 'user',
    ],
    '4.0.0.beta.8' => null,
    '4.0.0.beta.9' => [
        'arachnid' => false, // @5.0.0 Migrated to strict typeset
    ],
    '4.0.0-beta.10' => null,
    '4.0.0-beta.11' => [
        'website_random_guest' => true, // @5.0.0 Migrated to strict typeset
        'website_search_guest' => true, // @5.0.0 Migrated to strict typeset
        'debug_errors' => false, // @5.0.0 Migrated to strict typeset
    ],
    '4.0.0' => null,
    '4.0.1' => null,
    '4.0.2' => null,
    '4.0.3' => null,
    '4.0.4' => [
        'stop_words' =>
            // https://dev.mysql.com/doc/refman/8.0/en/string-literals.html#character-escape-sequences
            <<<'SPAM'
            richard blank
            costa rica[\\\'s]*? call center
            call center sales
            SPAM,
    ],
    '4.0.5' => null,
    '4.0.6' => [
        'semantics_album' => '',
        'semantics_albums' => '',
        'semantics_image' => '',
        'semantics_images' => '',
        'semantics_user' => '',
        'semantics_users' => '',
        'semantics_explore' => '',
        'semantics_discovery' => '',
        'semantics_category' => '',
        'semantics_categories' => '',
    ],
    '4.0.7' => null,
    '4.0.8' => null,
    '4.0.9' => null,
    '4.0.10' => [
        // 'listing_viewer' => false, // @5.0.4 Enabled by default
    ],
    '4.0.11' => null,
    '4.0.12' => null,
    '4.1.0' => [
        'twitter_account' => '',
        'theme_font' => 0, // @5.0.0 Migrated to strict typeset
    ],
    '4.1.1' => null,
    '4.1.2' => null,
    '4.1.3' => [
        'user_profile_view' => 'files',
    ],
    '4.1.4' => null,
    '4.2.0' => [
        // 'upload_enabled_image_formats' => ['avif', 'jpg', 'png', 'bmp', 'gif', 'webp', 'mov', 'mp4', 'webm'], // @5.0.0 Migrated to strict typeset
        'theme_palette' => 10, // @5.0.0 Migrated to strict typeset
        'asset_storage_api_id' => 0, // @5.0.0 Migrated to strict typeset
        'asset_storage_url' => '',
        'asset_storage_account_id' => '',
        'asset_storage_account_name' => '',
        'asset_storage_bucket' => '',
        'asset_storage_key' => '',
        'asset_storage_region' => '',
        'asset_storage_secret' => '',
        'asset_storage_server' => '',
        'asset_storage_service' => '',
        'asset_storage_use_path_style_endpoint' => false, // @5.0.0 Migrated to strict typeset
        'guest_albums' => false, // @5.0.0 Migrated to strict typeset
        'route_video' => 'video',
        'route_audio' => 'audio',
        'cache_ttl' => 0, // @5.0.0 Migrated to strict typeset
        'image_load_max_filesize_mb' => 5.0, // @5.0.0 Migrated to float typeset
        'upload_max_filesize_mb_guest' => 10.0, // @5.0.0 Migrated to float typeset
        'arachnid_api_username' => '',
        'arachnid_api_password' => '',
    ],
    '4.2.1' => null,
    '4.2.2' => null,
    '4.2.3' => null,
    '4.2.4' => null,
    '4.2.5' => null,
    '4.3.0' => [
        'semantics_video' => '',
        'semantics_videos' => '',
        'semantics_tag' => '',
        'semantics_tags' => '',
        'semantics_file' => '',
        'semantics_files' => '',
        'theme_palette_user_select' => true, // @5.0.0 Migrated to strict typeset
        'upload_max_filesize_mb' => bytes_to_mb(get_ini_bytes(env()['CHEVERETO_MAX_UPLOAD_SIZE'])), // @5.0.0 Migrated to float typeset
        'enable_api_user' => true, // @5.0.0 Migrated to strict typeset
        'enable_api_guest' => false, // @5.0.0 Migrated to strict typeset
    ],
    '4.3.1' => null,
    '4.3.2' => null,
    '4.3.3' => null,
    '4.3.4' => null,
    '4.3.5' => null,
    '4.3.6' => null,
    '4.3.7' => null,
    '4.4.0' => null,
    '4.4.1' => null,
    '4.4.2' => null,
    '4.5.0' => [
        'email_ahasend_api_key' => '',
        'email_ses_access_key' => '',
        'email_ses_secret_key' => '',
        'email_azure_resource_name' => '',
        'email_azure_key' => '',
        'email_brevo_api_key' => '',
        'email_infobip_api_key' => '',
        'email_infobip_base_url' => '',
        'email_mailgun_api_key' => '',
        'email_mailgun_domain' => '',
        'email_mailjet_access_key' => '',
        'email_mailjet_secret_key' => '',
        'email_mailomat_api_key' => '',
        'email_mailpace_api_token' => '',
        'email_mailersend_api_key' => '',
        'email_mailtrap_api_token' => '',
        'email_mandrill_api_key' => '',
        'email_microsoftgraph_client_id' => '',
        'email_microsoftgraph_client_secret' => '',
        'email_microsoftgraph_tenant_id' => '',
        'email_postal_api_key' => '',
        'email_postal_base_url' => '',
        'email_postmark_api_token' => '',
        'email_resend_api_key' => '',
        'email_scaleway_project_id' => '',
        'email_scaleway_api_key' => '',
        'email_sendgrid_api_key' => '',
        'email_sweego_api_key' => '',
    ],
    '4.5.1' => null,
    '4.5.2' => null,
    '4.5.3' => null,
    '4.5.4' => null,
    '4.5.5' => [
        'enable_silent_notices' => false, // @5.0.0 Migrated to strict typeset
    ],
    '4.5.6' => null,
    '4.5.7' => null,
    '4.5.8' => null,
    '4.5.9' => null,
    '5.0.0' => [
        'upload_enabled_image_formats' => ['avif', 'jxl', 'jpg', 'png', 'bmp', 'gif', 'webp', 'mov', 'mp4', 'webm'], // @5.0.0 Migrated to strict typeset
        'enable_manuals' => true,
        'manual_user_url' => '',
        'manual_admin_url' => '',
    ],
    '5.0.1' => null,
    '5.0.2' => null,
    '5.0.3' => null,
    '5.0.4' => [
        'listing_viewer' => true,
        'theme_image_listing_sizing' => 'fluid',
    ],
];
/**
 * The following settings are for enabling backwards compatibility
 * It is recommended to use a proper storage device when possible!
 *
 * You can configure both asset/external storage from the admin dashboard.
 */
if ((bool) env()['CHEVERETO_ENABLE_LOCAL_STORAGE']) {
    // Reflect a path under /images/ which is the default persistent storage mounted path for zero config
    // target -> /images/_assets/content/images...
    $asset_storage_default = [
        'asset_storage_api_id' => 8,
        'asset_storage_bucket' => PATH_PUBLIC . 'images/_assets/',
        'asset_storage_url' => env()['CHEVERETO_HOSTNAME_PATH'] . 'images/_assets/',
    ];
    if ($installed_version !== '') {
        // Legacy application stores assets relative to root
        // target -> /content/images/...
        if (env()['CHEVERETO_SERVICING'] === 'server') {
            $asset_storage_default = [
                'asset_storage_api_id' => 8,
                'asset_storage_bucket' => PATH_PUBLIC,
                'asset_storage_url' => env()['CHEVERETO_HOSTNAME_PATH'],
            ];
        }
    }
    $settings_updates['4.2.0'] = array_merge($settings_updates['4.2.0'], $asset_storage_default);
}
$variables_updates = [
    '4.2.0' => [
        'id_padding' => 0,
        'crypt_salt' => '',
        'chevereto_version_installed' => APP_VERSION,
        'last_used_storage' => 0,
        'update_check_datetimegmt' => '0000-00-00 00:00:00',
        'update_check_notified_release' => APP_VERSION,
        'chevereto_news' => [],
        'cron_last_ran' => '0000-00-00 00:00:00',
        'news_check_datetimegmt' => '0000-00-00 00:00:00',
        'storages_all' => 0,
        'storages_active' => 0,
        'login_providers_active' => 0,
    ],
    '4.4.0' => [
        'hmac_secret_token' => randomKey()->base64(),
        'hmac_secret_upload' => randomKey()->base64(),
        'hmac_secret_api_key' => randomKey()->base64(),
    ],
];
$cheveretoFreeMap = [
    '1.0.0' => '3.8.3',
    '1.0.1' => '3.8.3',
    '1.0.2' => '3.8.3',
    '1.0.3' => '3.8.4',
    '1.0.4' => '3.8.4',
    '1.0.5' => '3.8.8',
    '1.0.6' => '3.8.10',
    '1.0.7' => '3.8.11',
    '1.0.8' => '3.8.13',
    '1.0.9' => '3.9.5',
    '1.0.10' => '3.10.5',
    '1.0.11' => '3.10.5',
    '1.0.12' => '3.10.5',
    '1.0.13' => '3.10.5',
    '1.1.0' => '3.10.18',
    '1.1.1' => '3.10.18',
    '1.1.2' => '3.10.18',
    '1.1.3' => '3.10.18',
    '1.1.4' => '3.10.18',
    '1.2.0' => '3.15.2',
    '1.2.1' => '3.15.2',
    '1.2.2' => '3.15.2',
    '1.2.3' => '3.15.2',
    '1.3.0' => '3.16.2',
    '1.4.0' => '3.16.2',
    '1.5.0' => '3.16.2',
    '1.6.0' => '3.16.2',
    '1.6.1' => '3.16.2',
    '1.6.2' => '3.16.2',
];
$settings_delete = [
    'banner_home_before_cover',
    'banner_home_before_cover_nsfw',
    'cloudflare', // 3.15.0
    'theme_show_embed_content', // 3.15.0
    'theme_top_bar_color', // 3.15.0
    'minify_enable', // 3.19.0,
    'theme_main_color',
    'theme_top_bar_button_color',
    'website_https', // 4.0.5
    'moderatecontent', // 5.0.0
    'moderatecontent_key', // 5.0.0
    'moderatecontent_block_rating', // 5.0.0
    'moderatecontent_flag_nsfw', // 5.0.0
    'moderatecontent_auto_approve', // 5.0.0
];
$settings_rename = [
    // 3.5.12
    'theme_peafowl_home_uid' => 'homepage_uids',
    'theme_peafowl_download_button' => 'theme_download_button',
    'theme_peafowl_nsfw_upload_checkbox' => 'theme_nsfw_upload_checkbox',
    'theme_peafowl_image_listing_size' => 'theme_image_listing_sizing',
    // 3.5.15
    'theme_home_uids' => 'homepage_uids',
    'theme_home_endless_mode' => 'homepage_endless_mode',
    // 3.6.2
    'single_user_mode_routing' => 'website_mode_personal_routing',
    'single_user_mode_id' => 'website_mode_personal_uid',
    // 3.7.2
    'upload_medium_width' => 'upload_medium_size',
    // 4.0.3
    'recaptcha_version' => 'captcha_api',
    'recaptcha' => 'captcha',
    'recaptcha_private_key' => 'captcha_secret',
    'recaptcha_public_key' => 'captcha_sitekey',
    'recaptcha_threshold' => 'captcha_threshold',
    'force_recaptcha_contact_page' => 'force_captcha_contact_page',
];
$settings_typeset = [
    // 5.0.0
    'akismet' => 'bool',
    'arachnid' => 'bool',
    'asset_storage_api_id' => 'int',
    'asset_storage_use_path_style_endpoint' => 'bool',
    'auto_language' => 'bool',
    'cache_ttl' => 'int',
    'captcha_threshold' => 'int',
    'captcha' => 'bool',
    'cdn' => 'bool',
    'debug_errors' => 'bool',
    'dump_update_query' => 'bool',
    'email_smtp_server_port' => 'int',
    'enable_api_guest' => 'bool',
    'enable_api_user' => 'bool',
    'enable_automatic_updates_check' => 'bool',
    'enable_consent_screen' => 'bool',
    'enable_cookie_law' => 'bool',
    'enable_duplicate_uploads' => 'bool',
    'enable_expirable_uploads' => 'bool',
    'enable_followers' => 'bool',
    'enable_likes' => 'bool',
    'enable_manuals' => 'bool',
    'enable_plugin_route' => 'bool',
    'enable_powered_by' => 'bool',
    'enable_redirect_single_upload' => 'bool',
    'enable_signups' => 'bool',
    'enable_silent_notices' => 'bool',
    'enable_uploads_url' => 'bool',
    'enable_uploads' => 'bool',
    'enable_user_content_delete' => 'bool',
    'explore_albums_min_image_count' => 'int',
    'flood_uploads_day' => 'int',
    'flood_uploads_hour' => 'int',
    'flood_uploads_minute' => 'int',
    'flood_uploads_month' => 'int',
    'flood_uploads_notify' => 'bool',
    'flood_uploads_protection' => 'bool',
    'flood_uploads_week' => 'int',
    'force_captcha_contact_page' => 'bool',
    'guest_albums' => 'bool',
    'guest_uploads' => 'bool',
    'homepage_cta_outline' => 'bool',
    'homepage_endless_mode' => 'bool',
    'image_load_max_filesize_mb' => 'float',
    'image_lock_nsfw_editing' => 'bool',
    'language_chooser_enable' => 'bool',
    'listing_columns_desktop' => 'int',
    'listing_columns_laptop' => 'int',
    'listing_columns_phablet' => 'int',
    'listing_columns_phone' => 'int',
    'listing_columns_tablet' => 'int',
    'listing_items_per_page' => 'int',
    'listing_viewer' => 'bool',
    'maintenance' => 'bool',
    'notify_user_signups' => 'bool',
    'require_user_email_confirmation' => 'bool',
    'require_user_email_social_signup' => 'bool',
    'seo_album_urls' => 'bool',
    'seo_image_urls' => 'bool',
    'show_banners_in_nsfw' => 'bool',
    'show_nsfw_in_listings' => 'bool',
    'show_nsfw_in_random_mode' => 'bool',
    'stopforumspam' => 'bool',
    'theme_download_button' => 'bool',
    'theme_font' => 'int',
    'theme_image_right_click' => 'bool',
    'theme_logo_height' => 'string',
    'theme_nsfw_blur' => 'bool',
    'theme_nsfw_upload_checkbox' => 'bool',
    'theme_palette_user_select' => 'bool',
    'theme_palette' => 'int',
    'theme_show_exif_data' => 'bool',
    'theme_show_social_share' => 'bool',
    'upload_image_exif_user_setting' => 'bool',
    'upload_image_exif' => 'bool',
    'upload_max_filesize_mb_guest' => 'float',
    'upload_max_filesize_mb' => 'float',
    'upload_max_image_height' => 'int',
    'upload_max_image_width' => 'int',
    'upload_medium_size' => 'int',
    'upload_threads' => 'int',
    'upload_thumb_height' => 'int',
    'upload_thumb_width' => 'int',
    'user_image_avatar_max_filesize_mb' => 'float',
    'user_image_background_max_filesize_mb' => 'float',
    'user_minimum_age' => 'int',
    'watermark_enable_admin' => 'bool',
    'watermark_enable_file_gif' => 'bool',
    'watermark_enable_guest' => 'bool',
    'watermark_enable_user' => 'bool',
    'watermark_enable' => 'bool',
    'watermark_margin' => 'int',
    'watermark_opacity' => 'int',
    'watermark_percentage' => 'int',
    'watermark_target_min_height' => 'int',
    'watermark_target_min_width' => 'int',
    'website_explore_page_guest' => 'bool',
    'website_explore_page' => 'bool',
    'website_random_guest' => 'bool',
    'website_random' => 'bool',
    'website_search_guest' => 'bool',
    'website_search' => 'bool',
    'languages_disable' => 'array',
    'homepage_uids' => 'array',
    'upload_enabled_image_formats' => 'array',
    'website_mode_personal_uid' => 'int',
];
$initial_settings = [];
$initial_variables = [];
foreach ($settings_updates as $k => $v) {
    if (array_key_exists($k, $variables_updates)) {
        $initial_variables += $variables_updates[$k];
    }
    if ($v === null) {
        continue;
    }
    $initial_settings += $v;
}

try {
    $is_2X = ((int) DB::get('info', [
        'key' => 'version',
    ])) > 0;
} catch (Exception $e) {
    $is_2X = false;
}
$isMariaDB = false;
if (hasEnvDbInfo()) {
    if (! DB::hasInstance()) {
        DB::fromEnv();
    }
    $db = DB::getInstance();
    $sqlServerVersion = $db->getAttr(PDO::ATTR_SERVER_VERSION);
    $db->closeCursor();
    $innoDBrequiresVersion = '5.6'; // default:mysql
    if (stripos($sqlServerVersion, 'MariaDB') !== false) {
        $isMariaDB = true;
        $innoDBrequiresVersion = '10.0.5';
        $explodeSqlVersion = explode('-', $sqlServerVersion, 2);
        foreach ($explodeSqlVersion as $pos => $ver) {
            if (str_starts_with($ver, 'MariaDB')) {
                continue;
            }
            $sqlServerVersion = $ver;
        }
    }
    $doing = 'ready';
}
$fulltext_engine = 'InnoDB';
$maintenance = getSetting('maintenance');
if (isset($cheveretoFreeMap[$installed_version])) {
    $installed_version = $cheveretoFreeMap[$installed_version];
}
if ($installed_version !== '') {
    $doing = 'already';
}
$opts = getopt('C:') ?: [];
$safe_post = Handler::var('safe_post');
if (! empty(post())) {
    $params = post();
    if (isset(post()['debug'])) {
        $params['debug'] = true;
    }
} elseif ($opts !== []) {
    if ($doing === 'already') {
        $opts = getopt('C:d::');
    } else {
        $opts = getopt('C:u:e:x:d::');
        $params = [];
        $missing = [];
        foreach ([
            'username' => 'u',
            'email' => 'e',
            'password' => 'x',
        ] as $k => $o) {
            $params[$k] = $opts[$o] ?? null;
            if (! isset($params[$k])) {
                $missing[] = $k . " -{$o}";
            }
        }
        if ($missing !== []) {
            logger('Missing ' . implode(', ', $missing) . "\n");
            exit(255);
        }
    }
    $params['dump'] = isset($opts['d']);
}
if ($isMariaDB && isset($sqlServerVersion)) {
    $explodeMariaVersion = explode('.', $sqlServerVersion);
    $mariaVersion = ($explodeMariaVersion[0] ?? '10')
        . '.'
        . ($explodeMariaVersion[1] ?? '');
    switch ($mariaVersion) {
        case '10.0':
        case '10.1':
        case '10.2':
        case '10.3':
            $mysql_version = '5'; // 5.7

            break;
        case '10.4':
        case '10.5':
        case '10.6':
        default:
            $mysql_version = '8'; // 8.0

            break;
    }
} else {
    $mysql_version = version_compare($sqlServerVersion ?? '8', '8', '>=')
    ? '8'
    : '5';
}
$dbSchemaVer = sprintf('mysql-%s', $mysql_version);
$paramsCheck = $params ?? [];
unset($paramsCheck['dump']);

$query_populate_stats =
    <<<SQL
    TRUNCATE TABLE `%table_prefix%stats`;
    INSERT INTO `%table_prefix%stats` (stat_id, stat_date_gmt, stat_type)
    VALUES ("1", NULL, "total")
    ON DUPLICATE KEY UPDATE stat_type=stat_type;

    UPDATE `%table_prefix%stats`
    SET stat_images      = (SELECT IFNULL(COUNT(*), 0) FROM `%table_prefix%images`),
        stat_albums      = (SELECT IFNULL(COUNT(*), 0) FROM `%table_prefix%albums`),
        stat_users       = (SELECT IFNULL(COUNT(*), 0) FROM `%table_prefix%users`),
        stat_image_views = (SELECT IFNULL(SUM(image_views), 0) FROM `%table_prefix%images`),
        stat_disk_used   = (SELECT IFNULL(SUM(image_size) + SUM(image_thumb_size) + SUM(image_medium_size), 0)
                            FROM `%table_prefix%images`)
    WHERE stat_type = "total";

    INSERT INTO `%table_prefix%stats` (stat_type, stat_date_gmt, stat_images, stat_image_views, stat_disk_used)
    SELECT sb.stat_type, sb.stat_date_gmt, sb.stat_images, sb.stat_image_views, sb.stat_disk_used
    FROM (SELECT "date"                                                AS stat_type,
                DATE(image_date_gmt)                                   AS stat_date_gmt,
                COUNT(*)                                               AS stat_images,
                SUM(image_views)                                       AS stat_image_views,
                SUM(image_size + image_thumb_size + image_medium_size) AS stat_disk_used
        FROM `%table_prefix%images`
        GROUP BY DATE(image_date_gmt)) AS sb
    ON DUPLICATE KEY UPDATE stat_images = sb.stat_images;

    INSERT INTO `%table_prefix%stats` (stat_type, stat_date_gmt, stat_users)
    SELECT sb.stat_type, sb.stat_date_gmt, sb.stat_users
    FROM (SELECT "date" AS stat_type, DATE(user_date_gmt) AS stat_date_gmt, COUNT(*) AS stat_users
        FROM `%table_prefix%users`
        GROUP BY DATE(user_date_gmt)) AS sb
    ON DUPLICATE KEY UPDATE stat_users = sb.stat_users;

    INSERT INTO `%table_prefix%stats` (stat_type, stat_date_gmt, stat_albums)
    SELECT sb.stat_type, sb.stat_date_gmt, sb.stat_albums
    FROM (SELECT "date" AS stat_type, DATE(album_date_gmt) AS stat_date_gmt, COUNT(*) AS stat_albums
        FROM `%table_prefix%albums`
        GROUP BY DATE(album_date_gmt)) AS sb
    ON DUPLICATE KEY UPDATE stat_albums = sb.stat_albums;

    UPDATE `%table_prefix%users`
    SET user_content_views = COALESCE(
            (SELECT SUM(image_views) FROM `%table_prefix%images` WHERE image_user_id = user_id GROUP BY user_id), "0");
    SQL;

if ($installed_version !== '' && empty($paramsCheck)) {
    $db_settings_keys = [];
    $db_variables_keys = [];

    try {
        $db_settings = DB::get('settings', 'all');
        foreach ($db_settings as $k => $v) {
            $db_settings_keys[] = $v['setting_name'];
        }
    } catch (Exception $e) {
    }

    try {
        $db_variables = DB::get('variables', 'all');
        foreach ($db_variables as $k => $v) {
            $db_variables_keys[] = $v['variable_name'];
        }
    } catch (Exception $e) {
    }
    if ((
        ! empty($db_settings_keys)
            && count($initial_settings) !== count($db_settings_keys)
    ) || (version_compare(APP_VERSION, $installed_version, '>'))
    ) {
        if (! array_key_exists(APP_VERSION, $settings_updates)) {
            throw new LogicException(
                (string) message(
                    'Outdated installation files. Re-upload %folder% folder with the one from %version%',
                    folder: 'app/legacy/install',
                    version: APP_VERSION
                )
            );
        }
        $schema = [];
        $raw_schema = DB::queryFetchAll(
            'SELECT * FROM information_schema.COLUMNS WHERE TABLE_SCHEMA="'
            . env()['CHEVERETO_DB_NAME']
            . '" AND TABLE_NAME LIKE "'
            . env()['CHEVERETO_DB_TABLE_PREFIX']
            . '%";'
        );
        foreach ($raw_schema as $k => $v) {
            $TABLE = preg_replace('#' . env()['CHEVERETO_DB_TABLE_PREFIX'] . '#i', '', strtolower($v['TABLE_NAME']), 1);
            $COLUMN = $v['COLUMN_NAME'];
            if (! array_key_exists($TABLE, $schema)) {
                $schema[$TABLE] = [];
            }
            $schema[$TABLE][$COLUMN] = $v;
        }
        $triggers_to_remove = [
            'album_insert',
            'album_delete',
            'follow_insert',
            'follow_delete',
            'image_insert',
            'image_update',
            'image_delete',
            'like_insert',
            'like_delete',
            'notification_insert',
            'notification_update',
            'notification_delete',
            'user_insert',
            'user_delete',
        ];
        $db_triggers = DB::queryFetchAll('SELECT TRIGGER_NAME FROM INFORMATION_SCHEMA.TRIGGERS');
        if ($db_triggers) {
            $drop_trigger_sql = null;
            foreach ($db_triggers as $k => $v) {
                $trigger = $v['TRIGGER_NAME'];
                if (in_array($v['TRIGGER_NAME'], $triggers_to_remove, true)) {
                    $drop_trigger = 'DROP TRIGGER IF EXISTS `' . $v['TRIGGER_NAME'] . '`;' . "\n";
                    $drop_trigger_sql .= $drop_trigger;
                }
            }
            if ($drop_trigger_sql !== null) {
                $drop_trigger_sql = rtrim($drop_trigger_sql, "\n");
                $remove_triggers = false;
                $remove_triggers = DB::queryExecute($drop_trigger_sql);
                if ($remove_triggers === 0) {
                    chevereto_die('', 'To proceed you will need to run these queries in your database server: <br><br> <textarea class="resize-vertical highlight r5">' . $drop_trigger_sql . '</textarea>', "Can't remove table triggers");
                }
            }
        }
        $DB_indexes = [];
        $raw_indexes = DB::queryFetchAll(
            'SELECT DISTINCT TABLE_NAME, INDEX_NAME, INDEX_TYPE FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = "'
            . env()['CHEVERETO_DB_NAME']
            . '"'
        );
        foreach ($raw_indexes as $k => $v) {
            $TABLE = preg_replace('#' . env()['CHEVERETO_DB_TABLE_PREFIX'] . '#i', '', strtolower($v['TABLE_NAME']), 1);
            $INDEX_NAME = $v['INDEX_NAME'];
            if (! array_key_exists($TABLE, $DB_indexes)) {
                $DB_indexes[$TABLE] = [];
            }
            $DB_indexes[$TABLE][$INDEX_NAME] = $v;
        }
        $CHV_keys = [];
        foreach (new DirectoryIterator(PATH_APP . 'schemas/' . $dbSchemaVer) as $fileInfo) {
            if ($fileInfo->isDot() || $fileInfo->isDir() || ! array_key_exists($fileInfo->getBasename('.sql'), $schema)) {
                continue;
            }
            $crate_table = file_get_contents(realpath($fileInfo->getPathname()));
            if (preg_match_all('/(?:(?:FULLTEXT|UNIQUE)\s*)?KEY `(\w+)` \(.*\)/', $crate_table, $matches)) {
                $CHV_keys[$fileInfo->getBasename('.sql')] = array_combine($matches[1], $matches[0]);
            }
        }
        $engines = [];
        $raw_engines = DB::queryFetchAll(
            'SELECT TABLE_NAME, ENGINE FROM information_schema.TABLES WHERE TABLE_SCHEMA = "'
            . env()['CHEVERETO_DB_NAME']
            . '" AND TABLE_NAME LIKE "'
            . env()['CHEVERETO_DB_TABLE_PREFIX']
            . '%";'
        );
        $update_table_storage = [];
        foreach ($raw_engines as $k => $v) {
            $TABLE = preg_replace('#' . env()['CHEVERETO_DB_TABLE_PREFIX'] . '#i', '', strtolower($v['TABLE_NAME']), 1);
            $engines[$TABLE] = $v['ENGINE'];
            if ($v['ENGINE'] !== 'InnoDB') {
                $update_table_storage[] = 'ALTER TABLE ' . $v['TABLE_NAME'] . ' ENGINE = InnoDB;';
            }
        }
        if ($update_table_storage !== []) {
            chevereto_die('', '<p>Database table storage engine needs to be updated to InnoDB. Run the following command(s) in your MySQL console:</p><textarea class="resize-vertical highlight r5">' . implode("\n", $update_table_storage) . '</textarea><p>Review <a href="https://dev.mysql.com/doc/refman/8.0/en/converting-tables-to-innodb.html" target="_blank">Converting Tables from MyISAM to InnoDB</a>.</p>', 'Convert MyISAM tables to InnoDB');
        }
        $isUtf8mb4 = $installed_version === ''
            || version_compare($installed_version, '3.12.10', '>');
        $modifyIntUnsignedNotNullAutoIncrement = [
            'op' => 'MODIFY',
            'type' => 'INT UNSIGNED',
            'prop' => 'NOT NULL AUTO_INCREMENT',
        ];
        $modifyIntUnsignedNotNull = [
            'op' => 'MODIFY',
            'type' => 'INT UNSIGNED',
            'prop' => 'NOT NULL',
        ];
        $modifyBigIntUnsignedNotNull = array_merge(
            $modifyIntUnsignedNotNull,
            [
                'type' => 'BIGINT UNSIGNED',
            ]
        );
        $modifyIntUnsignedDefaultNull = [
            'op' => 'MODIFY',
            'type' => 'INT UNSIGNED',
            'prop' => 'DEFAULT NULL',
        ];
        $hasTagTables = array_key_exists('tags_albums', $schema)
            && array_key_exists('tags_files', $schema)
            && array_key_exists('tags_users', $schema);
        $update_table = [
            '3.1.0' => [
                'logins' => [
                    'login_resource_id' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                    'login_secret' => [
                        'op' => 'MODIFY',
                        'type' => 'text',
                        'prop' => "DEFAULT NULL COMMENT 'The secret part'",
                    ],
                ],
                'users' => [
                    'user_name' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                'settings' => [
                    'setting_value' => [
                        'op' => 'MODIFY',
                        'type' => 'text', //3.13.0
                        'prop' => null,
                    ],
                    'setting_default' => [
                        'op' => 'MODIFY',
                        'type' => 'text', //3.13.0
                        'prop' => null,
                    ],
                ],
            ],
            '3.3.0' => [
                'albums' => [
                    'album_privacy' => [
                        'op' => 'MODIFY',
                        'type' => "ENUM('public','password','private','private_but_link','custom')",
                        'prop' => "DEFAULT 'public'",
                    ],
                ],
            ],
            '3.4.0' => [
                'images' => [
                    'image_category_id' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                'albums' => [
                    'album_description' => [
                        'op' => 'ADD',
                        'type' => 'text',
                        'prop' => null,
                    ],
                ],
                'categories' => [],
            ],
            '3.5.0' => [
                'images' => [
                    // 'image_original_exifdata' => [
                    //     'op' => 'MODIFY',
                    //     'type' => 'text',
                    //     'prop' => null,
                    // ],
                    'image_storage' => [
                        'op' => 'CHANGE',
                        'to' => 'image_storage_mode',
                        'type' => "ENUM('datefolder','direct','old')",
                        'prop' => "NOT NULL DEFAULT 'datefolder'",
                    ],
                    'image_chain' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT',
                        'prop' => 'NOT NULL',
                        'tail' => <<<SQL
                        UPDATE `%table_prefix%images` set `image_chain` = 7;
                        SQL,
                    ],
                ],
                'storages' => [],
                'storage_apis' => [],
            ],
            '3.5.3' => [
                'storages' => [
                    'storage_region' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
            ],
            '3.5.5' => [
                'queues' => [],
                'storages' => [
                    'storage_server' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                    'storage_capacity' => [
                        'op' => 'ADD',
                        'type' => 'BIGINT UNSIGNED',
                        'prop' => 'DEFAULT NULL',
                    ],
                    'storage_space_used' => [
                        'op' => 'ADD',
                        'type' => 'BIGINT UNSIGNED',
                        'prop' => "DEFAULT '0'",
                        'tail' => <<<SQL
                        UPDATE `%table_prefix%storages` SET storage_space_used = (SELECT SUM(image_size) AS count
                        FROM `%table_prefix%images`
                        WHERE image_storage_id = `%table_prefix%storages`.storage_id);
                        SQL,
                    ],
                ],
                'images' => [
                    'image_thumb_size' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => 'NOT NULL',
                    ],
                    'image_medium_size' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
            ],
            '3.5.7' => [
                'queues' => [
                    'queue_type' => [
                        'op' => 'MODIFY',
                        'type' => "ENUM('storage-delete')",
                        'prop' => 'NOT NULL',
                        'tail' => <<<SQL
                        UPDATE `%table_prefix%queues` SET queue_type='storage-delete';
                        SQL,
                    ],
                ],
                'storages' => [
                    'storage_server' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
            ],
            '3.5.8' => [
                'images' => [
                    'op' => 'ALTER',
                    'prop' => 'ENGINE=%table_engine%; CREATE FULLTEXT INDEX `searchindex` ON `%table_prefix%images`(image_name, image_description, image_original_filename)',
                ],
                'albums' => [
                    'op' => 'ALTER',
                    'prop' => 'ENGINE=%table_engine%; CREATE FULLTEXT INDEX `searchindex` ON `%table_prefix%albums`(album_name, album_description)',
                ],
                'users' => [
                    'op' => 'ALTER',
                    'prop' => 'ENGINE=%table_engine%; CREATE FULLTEXT INDEX `searchindex` ON `%table_prefix%users`(user_name, user_username)',
                ],
            ],
            '3.5.9' => [
                'images' => [
                    'image_title' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(100)', // 3.6.5
                        'prop' => 'DEFAULT NULL',
                        'tail' => <<<SQL
                        DROP INDEX searchindex ON `%table_prefix%images`;
                        UPDATE `%table_prefix%images` SET `image_title` = SUBSTRING(`image_description`, 1, 100);
                        UPDATE `%table_prefix%images` SET image_description = NULL WHERE image_title = image_description;
                        CREATE FULLTEXT INDEX searchindex ON `%table_prefix%images`(image_name, image_title, image_description, image_original_filename);
                        SQL,
                    ],
                ],
                'albums' => [
                    'album_name' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(100)', // 3.6.5
                        'prop' => 'NOT NULL',
                    ],
                ],
            ],
            '3.5.11' => [
                'queues' => [
                    'queue_attempts' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT 0',
                    ],
                    'queue_status' => [
                        'op' => 'ADD',
                        'type' => "ENUM('pending','failed')",
                        'prop' => "NOT NULL DEFAULT 'pending'",
                    ],
                ],
            ],
            '3.5.12' => [
                'query' => <<<SQL
                UPDATE `%table_prefix%settings` SET `setting_value` = 0, `setting_default` = 0, `setting_typeset` = "bool"
                WHERE `setting_name` = "maintenance";
                SQL,
            ],
            '3.5.14' => [
                'ip_bans' => [],
            ],
            '3.6.0' => [
                'users' => [
                    'user_newsletter_subscribe' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT',
                        'prop' => "NOT NULL DEFAULT '1'",
                    ],
                    'user_show_nsfw_listings' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                    'user_bio' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
            ],
            '3.6.2' => [
                'storages' => [
                    'storage_key' => [
                        'op' => 'MODIFY',
                        'type' => 'text', //3.13.0
                        'prop' => null,
                    ],
                    'storage_secret' => [
                        'op' => 'MODIFY',
                        'type' => 'text', //3.13.0
                        'prop' => null,
                    ],
                ],
            ],
            '3.6.3' => [
                'storages' => [
                    'storage_account_id' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                    'storage_account_name' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                'query' => <<<SQL
                INSERT IGNORE INTO `%table_prefix%storage_apis` VALUES ('7', 'OpenStack', 'openstack');
                SQL,
            ],
            '3.6.4' => [
                'query' => <<<SQL
                UPDATE `%table_prefix%settings` SET `setting_value`="mail"
                WHERE setting_name = "email_mode"
                AND `setting_value`="phpmail";
                UPDATE `%table_prefix%settings` SET `setting_default`="mail"
                WHERE setting_name = "email_mode";
                SQL,
            ],
            '3.6.5' => [
                'images' => [
                    'image_title' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(100)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                'albums' => [
                    'album_name' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(100)',
                        'prop' => 'NOT NULL',
                    ],
                ],
            ],
            '3.6.7' => [
                'pages' => [],
            ],
            '3.6.8' => [
                'users' => [
                    'user_image_keep_exif' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT',
                        'prop' => "NOT NULL DEFAULT '1'",
                    ],
                    'user_image_expiration' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                'images' => [
                    'image_expiration_date_gmt' => [
                        'op' => 'ADD',
                        'type' => 'datetime',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
            ],
            '3.7.0' => [
                'deletions' => [],
                'follows' => [],
                'likes' => [],
                'notifications' => [],
                'stats' => [],
                'albums' => [
                    'album_creation_ip' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'NOT NULL',
                    ],
                    'album_likes' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
                'images' => [
                    'image_likes' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
                'users' => [
                    'user_registration_ip' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'NOT NULL',
                    ],
                    'user_likes' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0' COMMENT 'Likes made to content owned by this user'",
                    ],
                    'user_liked' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0' COMMENT 'Likes made by this user'",
                    ],
                    'user_following' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                    'user_followers' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                    'user_content_views' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                    'user_notifications_unread' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
                'query' => $query_populate_stats,
            ],
            '3.7.5' => [
                'users' => [
                    'user_is_private' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
                'storages' => [
                    'storage_service' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
            ],
            '3.8.0' => [
                'images' => [
                    'image_is_animated' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
                'albums' => [
                    'album_password' => [
                        'op' => 'ADD',
                        'type' => 'text',
                        'prop' => null,
                    ],
                ],
                'requests' => [
                    //'request_type' => [], void in 4.0.0-beta.10
                    'request_content_id' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
            ],
            '3.9.0' => [
                'albums' => [
                    'album_views' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
                'likes' => [
                    'like_content_type' => [
                        'op' => 'MODIFY',
                        'type' => "ENUM('image','album')",
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                'notifications' => [
                    'notification_content_type' => [
                        'op' => 'MODIFY',
                        'type' => "ENUM('user','image','album')",
                        'prop' => 'NOT NULL',
                    ],
                ],
                'stats' => [
                    'stat_album_views' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                    'stat_album_likes' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                    'stat_likes' => [
                        'op' => 'CHANGE',
                        'to' => 'stat_image_likes',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
            ],
            '3.10.13' => [
                'images' => [
                    'image_source_md5' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(32)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
            ],
            '3.11.0' => [
                'query' => <<<SQL
                INSERT INTO `%table_prefix%storage_apis` VALUES ('8', 'Local', 'local') ON DUPLICATE KEY UPDATE storage_api_type = 'local';
                SQL,
            ],
            '3.12.0' => [
                'imports' => [],
                'importing' => [],
                'images' => [
                    'image_storage_mode' => [
                        'op' => 'MODIFY',
                        'type' => "ENUM('datefolder','direct','old','path')",
                        'prop' => "NOT NULL DEFAULT 'datefolder'",
                    ],
                    'image_path' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(4096)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                // 4.3.0
                // 'albums' => [
                //     'album_user_id' => [
                //         'op' => 'MODIFY',
                //         'type' => 'INT UNSIGNED',
                //         'prop' => 'DEFAULT NULL',
                //     ],
                // ],
                'users' => [
                    'user_is_manager' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
                'query' => <<<SQL
                UPDATE `%table_prefix%pages` SET page_icon = "fas fa-landmark" WHERE page_url_key = "tos" AND page_icon IS NULL OR page_icon = "";
                UPDATE `%table_prefix%pages` SET page_icon = "fas fa-lock" WHERE page_url_key = "privacy" AND page_icon IS NULL OR page_icon = "";
                UPDATE `%table_prefix%pages` SET page_icon = "fas fa-at" WHERE page_url_key = "contact" AND page_icon IS NULL OR page_icon = "";
                INSERT INTO `%table_prefix%storage_apis` VALUES ("3", "Microsoft Azure", "azure") ON DUPLICATE KEY UPDATE storage_api_name = "Microsoft Azure";
                INSERT INTO `%table_prefix%storage_apis` VALUES ("9", "S3 compatible", "s3compatible") ON DUPLICATE KEY UPDATE storage_api_type = "s3compatible";
                INSERT INTO `%table_prefix%storage_apis` VALUES ("10", "Alibaba Cloud OSS", "oss") ON DUPLICATE KEY UPDATE storage_api_type = "oss";
                INSERT INTO `%table_prefix%storage_apis` VALUES ("11", "Backblaze B2 (legacy API)", "b2") ON DUPLICATE KEY UPDATE storage_api_type = "b2";
                SQL,
            ],
            '3.12.4' => [
                'pages' => [
                    'page_internal' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                'query' => <<<SQL
                UPDATE `%table_prefix%pages` SET page_internal = "tos" WHERE page_url_key = "tos";
                UPDATE `%table_prefix%pages` SET page_internal = "privacy" WHERE page_url_key = "privacy";
                UPDATE `%table_prefix%pages` SET page_internal = "contact" WHERE page_url_key = "contact";
                SQL
            ],
            '3.13.0' => [
                'settings' => [
                    'setting_name' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'CHARACTER SET utf8 COLLATE utf8_bin NOT NULL',
                    ],
                ],
                'deletions' => [
                    'deleted_content_ip' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'NOT NULL',
                    ],
                ],
                'ip_bans' => [
                    'ip_ban_ip' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'NOT NULL',
                    ],
                    'ip_ban_message' => [
                        'op' => 'MODIFY',
                        'type' => 'text',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                'pages' => [
                    'page_internal' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                'users' => [
                    'user_username' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'NOT NULL',
                    ],
                    'user_email' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                    'user_image_expiration' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                    'user_registration_ip' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'NOT NULL',
                    ],
                ],
                /*
                    * Note: The change from utf8 to utf8mb4 causes that TEXT changes to MEDIUMTEXT to ensure that the
                    * converted data will fit in the resulting column. Same goes for MEDIUMTEXT -> LONGTEXT
                    *
                    * https://dev.mysql.com/doc/refman/5.7/en/alter-table.html
                    * Look for "For a column that has a data type of VARCHAR or one"
                    */
                'query' => (
                    isset($DB_indexes['albums']['album_creation_ip'])
                    ? <<<SQL
                    DROP INDEX `album_creation_ip` ON `%table_prefix%albums`;
                    ALTER TABLE `%table_prefix%albums` ADD INDEX `album_creation_ip` (`album_creation_ip`(255));

                    SQL
                    : ''
                )
                .
                (
                    isset($DB_indexes['images']['image_name'])
                    ? <<<SQL
                    DROP INDEX `image_name` ON `%table_prefix%images`;
                    ALTER TABLE `%table_prefix%images` ADD INDEX `image_name` (`image_name`(255));

                    SQL
                    : ''
                )
                .
                (
                    isset($DB_indexes['images']['image_extension'])
                    ? <<<SQL
                    DROP INDEX `image_extension` ON `%table_prefix%images`;
                    ALTER TABLE `%table_prefix%images` ADD INDEX `image_extension` (`image_extension`(255));

                    SQL
                    : ''
                )
                .
                (
                    isset($DB_indexes['images']['image_uploader_ip'])
                    ? <<<SQL
                    DROP INDEX `image_uploader_ip` ON `%table_prefix%images`;
                    ALTER TABLE `%table_prefix%images` ADD INDEX `image_uploader_ip` (`image_uploader_ip`(255));

                    SQL
                    : ''
                )
                .
                (
                    isset($DB_indexes['images']['image_uploader_ip'])
                    ? <<<SQL
                    DROP INDEX `image_path` ON `%table_prefix%images`;
                    ALTER TABLE `%table_prefix%images` ADD INDEX `image_path` (`image_path`(255));

                    SQL
                    : ''
                )
                .
                (
                    ! $isUtf8mb4
                    ? <<<SQL
                    ALTER TABLE `%table_prefix%images` ENGINE=%table_engine%;
                    ALTER TABLE `%table_prefix%albums` ENGINE=%table_engine%;
                    ALTER TABLE `%table_prefix%users` ENGINE=%table_engine%;
                    ALTER TABLE `%table_prefix%albums` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                    ALTER TABLE `%table_prefix%categories` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                    ALTER TABLE `%table_prefix%deletions` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                    ALTER TABLE `%table_prefix%images` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                    ALTER TABLE `%table_prefix%ip_bans` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                    ALTER TABLE `%table_prefix%pages` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                    ALTER TABLE `%table_prefix%settings` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                    ALTER TABLE `%table_prefix%storages` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                    ALTER TABLE `%table_prefix%users` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;');

                    SQL
                    : ''
                ),
            ],
            '3.13.4' => [
                'query' => <<<SQL
                ALTER TABLE `%table_prefix%logins` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                SQL,
            ],
            '3.14.0' => [
                'deletions' => [
                    'deleted_content_original_filename' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                'logins' => [
                    'login_type' => [
                        'op' => 'MODIFY',
                        'type' => "ENUM('password','session','cookie','facebook','twitter','google','vk','cookie_facebook','cookie_twitter','cookie_google','cookie_vk')",
                        'prop' => 'NOT NULL',
                    ],
                ],
            ],
            '3.15.0' => [
                'imports' => [
                    'import_continuous' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
                'query' => <<<SQL
                INSERT INTO `%table_prefix%imports` (`import_path`, `import_options`, `import_status`, `import_users`, `import_images`, `import_albums`, `import_time_created`, `import_time_updated`, `import_errors`, `import_started`, `import_continuous`)
                SELECT '%rootPath%importing/no-parse', 'a:1:{s:4:\"root\";s:5:\"plain\";}', 'working', '0', '0', '0', NOW(), NOW(), '0', '0', '1' FROM DUAL
                WHERE NOT EXISTS (SELECT * FROM `%table_prefix%imports` WHERE `import_path`='%rootPath%importing/no-parse' AND `import_continuous`=1 LIMIT 1);
                INSERT INTO `%table_prefix%imports` (`import_path`, `import_options`, `import_status`, `import_users`, `import_images`, `import_albums`, `import_time_created`, `import_time_updated`, `import_errors`, `import_started`, `import_continuous`)
                SELECT '%rootPath%importing/parse-users', 'a:1:{s:4:\"root\";s:5:\"users\";}', 'working', '0', '0', '0', NOW(), NOW(), '0', '0', '1' FROM DUAL
                WHERE NOT EXISTS (SELECT * FROM `%table_prefix%imports` WHERE `import_path`='%rootPath%importing/parse-users' AND `import_continuous`=1 LIMIT 1);
                INSERT INTO `%table_prefix%imports` (`import_path`, `import_options`, `import_status`, `import_users`, `import_images`, `import_albums`, `import_time_created`, `import_time_updated`, `import_errors`, `import_started`, `import_continuous`)
                SELECT '%rootPath%importing/parse-albums', 'a:1:{s:4:\"root\";s:6:\"albums\";}', 'working', '0', '0', '0', NOW(), NOW(), '0', '0', '1' FROM DUAL
                WHERE NOT EXISTS (SELECT * FROM `%table_prefix%imports` WHERE `import_path`='%rootPath%importing/parse-albums' AND `import_continuous`=1 LIMIT 1);
                SQL
            ],
            '3.16.0' => [
                'locks' => [],
                'images' => [
                    'image_is_approved' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT',
                        'prop' => "NOT NULL DEFAULT '1'",
                    ],
                ],
            ],
            '3.17.0' => [
                'albums' => [
                    'album_cover_id' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => 'DEFAULT NULL',
                    ],
                    'album_parent_id' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                'images' => [
                    'image_is_360' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
                'query' => <<<SQL
                UPDATE %table_prefix%albums
                SET album_cover_id = (SELECT image_id FROM %table_prefix%images WHERE image_album_id = album_id AND image_is_approved = 1 LIMIT 1)
                WHERE album_cover_id IS NULL;
                SQL
            ],
            '3.20.0' => [
                'assets' => [],
                'pages' => [
                    'page_code' => [
                        'op' => 'ADD',
                        'type' => 'text',
                        'prop' => null,
                    ],
                ],
                'query' => <<<SQL
                UPDATE `%table_prefix%settings` SET `setting_value`="default/favicon.png" WHERE `setting_name`="favicon_image" AND `setting_value`="favicon.png";
                UPDATE `%table_prefix%settings` SET `setting_value`="default/logo.png" WHERE `setting_name`="logo_image" AND `setting_value`="logo.png";
                UPDATE `%table_prefix%settings` SET `setting_value`="default/logo.svg" WHERE `setting_name`="logo_vector" AND `setting_value`="logo.svg";
                UPDATE `%table_prefix%settings` SET `setting_value`="default/home_cover.jpg" WHERE `setting_name`="homepage_cover_image" AND `setting_value`="home_cover.jpg";
                UPDATE `%table_prefix%settings` SET `setting_value`="default/home_cover.jpg" WHERE `setting_name`="homepage_cover_image" AND `setting_value` IS NULL;
                UPDATE `%table_prefix%settings` SET `setting_value`="default/logo_homepage.png" WHERE `setting_name`="logo_image_homepage" AND `setting_value`="logo_homepage.png";
                UPDATE `%table_prefix%settings` SET `setting_value`="default/logo_homepage.svg" WHERE `setting_name`="logo_vector_homepage" AND `setting_value`="logo_homepage.svg";
                SQL
            ],
            '3.20.1' => [
                'query' => <<<SQL
                UPDATE `%table_prefix%settings` SET `setting_value`="default/consent-screen_cover.jpg"
                WHERE `setting_name`="consent_screen_cover_image"
                AND `setting_value` IS NULL;
                SQL
            ],
            '3.20.2' => [
                'query' => <<<SQL
                ALTER TABLE `%table_prefix%importing` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                ALTER TABLE `%table_prefix%imports` CONVERT TO CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
                SQL
            ],
            '3.20.4' => [
                'query' => 'UPDATE `%table_prefix%settings` SET `setting_value`="default/watermark.png" WHERE `setting_name`="watermark_image" AND `setting_value`="watermark.png";',
            ],
            // @5.0.0 Migrated to strict typeset
            // '3.20.5' => [
            //     'query' => 'UPDATE `%table_prefix%settings` SET `setting_typeset`="string" WHERE `setting_name`="explore_albums_min_image_count";',
            // ],
            '3.20.6' => [
                'query' => <<<SQL
                UPDATE `%table_prefix%pages` SET `page_icon`="fas fa-landmark" WHERE `page_icon`="icon-text";
                UPDATE `%table_prefix%pages` SET `page_icon`="fas fa-lock" WHERE `page_icon`="icon-lock";
                UPDATE `%table_prefix%pages` SET `page_icon`="fas fa-at" WHERE `page_icon`="icon-mail";
                SQL,
            ],
            '4.0.0.beta.5' => [
                'users' => [
                    'user_palette_id' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
                'query' => array_key_exists('user_is_dark_mode', $schema['users'] ?? [])
                    ? 'ALTER TABLE `%table_prefix%users` DROP COLUMN `user_is_dark_mode`;'
                    : '',
            ],
            '4.0.0.beta.7' => [
                'api_keys' => [],
                // 4.4.0
                // 'images_hash' => []
            ],
            '4.0.0-beta.10' => [
                'two_factors' => [],
                'requests' => [
                    'request_type' => [
                        'op' => 'MODIFY',
                        'type' => "ENUM('upload','signup','account-edit','account-password-forgot','account-password-reset','account-resend-activation','account-email-needed','account-change-email','account-activate','login','content-password','account-two-factor')",
                        'prop' => 'NOT NULL',
                    ],
                ],
            ],
            '4.0.0-beta.11' => [
                'pages' => [
                    'page_code' => [
                        'op' => 'MODIFY',
                        'type' => 'text',
                        'prop' => null,
                    ],
                ],
                'login_connections' => [],
                'login_cookies' => [],
                'login_passwords' => [],
                'login_providers' => [],
                'query' => <<<SQL
                INSERT IGNORE INTO `%table_prefix%login_passwords` (login_password_user_id, login_password_date_gmt, login_password_hash)
                SELECT login_user_id, max(login_date_gmt), login_secret
                FROM `%table_prefix%logins`
                WHERE login_type = "password"
                GROUP BY login_user_id, login_secret;
                INSERT IGNORE INTO `%table_prefix%login_cookies` (login_cookie_user_id, login_cookie_connection_id, login_cookie_date_gmt,
                                                            login_cookie_ip, login_cookie_user_agent, login_cookie_hash)
                SELECT login_user_id, 0, login_date_gmt, login_ip, login_hostname, login_secret
                FROM `%table_prefix%logins`
                WHERE login_type = "cookie"
                GROUP BY login_date_gmt, login_user_id, login_ip, login_hostname, login_secret
                ORDER BY login_date_gmt DESC;
                INSERT IGNORE INTO `%table_prefix%login_connections` (login_connection_user_id, login_connection_provider_id, login_connection_date_gmt,
                                                                login_connection_resource_id, login_connection_resource_name,
                                                                login_connection_token)
                SELECT login_user_id, login_provider_id, max(login_date_gmt), login_resource_id, login_resource_name, '' token
                FROM `%table_prefix%logins`
                        JOIN `%table_prefix%login_providers` ON login_provider_name = login_type COLLATE utf8mb4_unicode_ci
                WHERE login_type IN ('facebook', 'twitter', 'google', 'vk')
                GROUP BY login_user_id, login_provider_id, login_resource_id, login_resource_name;
                SQL
                .
                "\n"
                . ($loginUpdateQueries ?? ''),
            ],
            '4.0.0' => [
                'query' => $albumUpdateQueries ?? '',
            ],
            '4.0.1' => [
                'query' => <<<SQL
                    UPDATE `%table_prefix%settings`
                    SET setting_typeset = 'string',
                        setting_default = ''
                    WHERE setting_name = 'auto_delete_guest_uploads';
                    SQL,
            ],
            '4.0.6' => [
                'albums' => [
                    'album_cta_enable' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                    'album_cta' => [
                        'op' => 'ADD',
                        'type' => 'longtext',
                        'prop' => null,
                    ],
                ],
            ],
            '4.1.0' => [
                'storages' => [
                    'storage_type_chain' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT UNSIGNED',
                        'prop' => 'NOT NULL DEFAULT "1"',
                    ],
                ],
                'images' => [
                    'image_size' => $modifyBigIntUnsignedNotNull,
                    'image_frame_size' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                    'image_duration' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                    'image_type' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT UNSIGNED',
                        'prop' => "as (case
                        when `image_extension` in ('pdf','doc','md') then 4
                        when `image_extension` in ('mp3','m4a','wav') then 3
                        when `image_extension` in ('mp4','webm') then 2
                        when `image_extension` in ('jpg','jpeg','gif','png','webp') then 1
                        else 0 end) stored",
                    ],
                ],
            ],
            '4.2.0' => [
                'users' => [
                    'user_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'user_file_meta_tag_camera_model' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
                'categories' => [
                    'category_url_key' => [
                        'op' => 'MODIFY',
                        'type' => 'VARCHAR(32)',
                        'collation' => 'utf8mb4_bin',
                        'prop' => 'NOT NULL',
                    ],
                ],
                'storages' => [
                    'storage_use_path_style_endpoint' => [
                        'op' => 'ADD',
                        'type' => 'TINYINT UNSIGNED',
                        'prop' => 'NOT NULL DEFAULT "0"',
                    ],
                    'storage_deleted_at' => [
                        'op' => 'ADD',
                        'type' => 'DATETIME',
                        'prop' => 'NULL DEFAULT NULL',
                    ],
                ],
                'images' => [
                    'image_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'image_type' => [
                        'op' => 'MODIFY',
                        'type' => 'TINYINT UNSIGNED',
                        'prop' => "as (case
                        when `image_extension` in ('pdf','doc','md') then 4
                        when `image_extension` in ('mp3','m4a','wav') then 3
                        when `image_extension` in ('mp4','webm','mov') then 2
                        when `image_extension` in ('avif','jpg','jpeg','gif','png','webp') then 1
                        else 0 end) stored",
                    ],
                ],
                'stats' => [
                    'stat_tags' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                    'stat_cron_runs' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                    'stat_cron_time' => [
                        'op' => 'ADD',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
                'albums' => [
                    'album_id' => $modifyIntUnsignedNotNullAutoIncrement,
                ],
                'tags' => [],
                'tags_files' => [],
                'tags_users' => [],
                'tags_albums' => [],
                'variables' => [],
                'query' => <<<SQL
                INSERT IGNORE INTO `%table_prefix%variables` (variable_name, variable_value, variable_type)
                VALUES('crypt_salt', (SELECT `setting_value` FROM `%table_prefix%settings` WHERE `setting_name` = 'crypt_salt'), 'string');
                INSERT IGNORE INTO `%table_prefix%variables` (variable_name, variable_value, variable_type)
                VALUES('chevereto_version_installed', (SELECT `setting_value` FROM `%table_prefix%settings` WHERE `setting_name` = 'chevereto_version_installed'), 'string');
                INSERT IGNORE INTO `%table_prefix%variables` (variable_name, variable_value, variable_type)
                VALUES('last_used_storage', (SELECT `setting_value` FROM `%table_prefix%settings` WHERE `setting_name` = 'last_used_storage'), 'int');
                INSERT IGNORE INTO `%table_prefix%variables` (variable_name, variable_value, variable_type)
                VALUES('id_padding', (SELECT `setting_value` FROM `%table_prefix%settings` WHERE `setting_name` = 'id_padding'), 'int');
                INSERT IGNORE INTO `%table_prefix%variables` (variable_name, variable_value, variable_type)
                VALUES('update_check_datetimegmt', (SELECT `setting_value` FROM `%table_prefix%settings` WHERE `setting_name` = 'update_check_datetimegmt'), 'string');
                INSERT IGNORE INTO `%table_prefix%variables` (variable_name, variable_value, variable_type)
                VALUES('update_check_notified_release', (SELECT `setting_value` FROM `%table_prefix%settings` WHERE `setting_name` = 'update_check_notified_release'), 'string');
                INSERT IGNORE INTO `%table_prefix%variables` (variable_name, variable_value, variable_type)
                VALUES('chevereto_news', (SELECT `setting_value` FROM `%table_prefix%settings` WHERE `setting_name` = 'chevereto_news'), 'array');
                INSERT IGNORE INTO `%table_prefix%variables` (variable_name, variable_value, variable_type)
                VALUES('cron_last_ran', (SELECT `setting_value` FROM `%table_prefix%settings` WHERE `setting_name` = 'cron_last_ran'), 'string');
                INSERT IGNORE INTO `%table_prefix%variables` (variable_name, variable_value, variable_type)
                VALUES('news_check_datetimegmt', (SELECT `setting_value` FROM `%table_prefix%settings` WHERE `setting_name` = 'news_check_datetimegmt'), 'string');
                SQL,
            ],
            '4.2.3' => [
                'images' => [
                    'image_original_exifdata' => [
                        'op' => 'MODIFY',
                        'type' => 'mediumtext',
                        'prop' => null,
                    ],
                ],
                'importing' => [
                    'importing_content_id' => [
                        'op' => 'MODIFY',
                        'type' => 'INT UNSIGNED',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
            ],
            '4.3.0' => [
                'query.1' => $db->getSqlDropForeignKey('tags_albums', 'tags_albums_ibfk_1')
                    . $db->getSqlDropForeignKey('tags_albums', 'tags_albums_ibfk_2')
                    . $db->getSqlDropForeignKey('tags_albums', 'tags_albums_ibfk_3')
                    . $db->getSqlDropForeignKey('tags_users', 'tags_users_ibfk_1')
                    . $db->getSqlDropForeignKey('tags_users', 'tags_users_ibfk_2')
                    . $db->getSqlDropForeignKey('tags_files', 'tags_files_ibfk_1')
                    . $db->getSqlDropForeignKey('tags_files', 'tags_files_ibfk_2')
                    . $db->getSqlDropIndex('images', 'image_md5')
                    . $db->getSqlDropIndex('images', 'image_source_md5')
                    . $db->getSqlDropIndex('deletions', 'deleted_content_md5'),
                'assets' => [
                    'asset_md5' => [
                        'op' => 'CHANGE',
                        'to' => 'asset_checksum',
                        'type' => 'VARCHAR(32)',
                        'prop' => 'NOT NULL',
                    ],
                ],
                'albums' => [
                    'album_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'album_user_id' => $modifyIntUnsignedDefaultNull,
                    'album_cover_id' => $modifyIntUnsignedDefaultNull,
                    'album_parent_id' => $modifyIntUnsignedDefaultNull,
                ],
                'api_keys' => [
                    'api_key_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'api_key_user_id' => $modifyIntUnsignedDefaultNull,
                ],
                'confirmations' => [
                    'confirmation_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'confirmation_user_id' => $modifyIntUnsignedNotNull,
                ],
                'deletions' => [
                    'deleted_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'deleted_content_id' => $modifyIntUnsignedNotNull,
                    'deleted_content_user_id' => $modifyIntUnsignedDefaultNull,
                    'deleted_content_md5' => [
                        'op' => 'CHANGE',
                        'to' => 'deleted_content_checksum',
                        'type' => 'VARCHAR(32)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                'follows' => [
                    'follow_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'follow_user_id' => $modifyIntUnsignedNotNull,
                    'follow_followed_user_id' => $modifyIntUnsignedNotNull,
                ],
                'images' => [
                    'image_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'image_user_id' => $modifyIntUnsignedDefaultNull,
                    'image_album_id' => $modifyIntUnsignedDefaultNull,
                    'image_storage_id' => $modifyIntUnsignedDefaultNull,
                    'image_category_id' => $modifyIntUnsignedDefaultNull,
                    'image_md5' => [
                        'op' => 'CHANGE',
                        'to' => 'image_checksum',
                        'type' => 'VARCHAR(32)',
                        'prop' => 'NOT NULL',
                    ],
                    'image_source_md5' => [
                        'op' => 'CHANGE',
                        'to' => 'image_source_checksum',
                        'type' => 'VARCHAR(32)',
                        'prop' => 'DEFAULT NULL',
                    ],
                ],
                'logins' => [
                    'login_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'login_user_id' => $modifyIntUnsignedNotNull,
                ],
                'login_passwords' => [
                    'login_password_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'login_password_user_id' => $modifyIntUnsignedNotNull,
                ],
                'login_cookies' => [
                    'login_cookie_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'login_cookie_user_id' => $modifyIntUnsignedNotNull,
                    'login_cookie_connection_id' => [
                        'op' => 'MODIFY',
                        'type' => 'INT UNSIGNED',
                        'prop' => 'DEFAULT 0',
                    ],
                ],
                'login_connections' => [
                    'login_connection_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'login_connection_user_id' => $modifyIntUnsignedNotNull,
                    'login_connection_provider_id' => $modifyIntUnsignedNotNull,
                ],
                'likes' => [
                    'like_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'like_user_id' => $modifyIntUnsignedDefaultNull,
                    'like_content_id' => $modifyIntUnsignedNotNull,
                    'like_content_user_id' => $modifyIntUnsignedDefaultNull,
                ],
                'notifications' => [
                    'notification_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'notification_user_id' => $modifyIntUnsignedNotNull,
                    'notification_trigger_user_id' => $modifyIntUnsignedDefaultNull,
                    'notification_type_id' => $modifyIntUnsignedNotNull,
                ],
                'tags_albums' => [
                    'tag_album_tag_id' => $modifyIntUnsignedNotNull,
                    'tag_album_user_id' => $modifyIntUnsignedNotNull,
                    'tag_album_album_id' => $modifyIntUnsignedNotNull,
                ],
                'tags_files' => [
                    'tag_file_tag_id' => $modifyIntUnsignedNotNull,
                    'tag_file_file_id' => $modifyIntUnsignedNotNull,
                ],
                'tags_users' => [
                    'tag_user_tag_id' => $modifyIntUnsignedNotNull,
                    'tag_user_user_id' => $modifyIntUnsignedNotNull,
                ],
                'tags' => [
                    'tag_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'tag_user_id' => $modifyIntUnsignedNotNull,
                ],
                'two_factors' => [
                    'two_factor_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'two_factor_user_id' => $modifyIntUnsignedDefaultNull,
                ],
                'requests' => [
                    'request_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'request_user_id' => $modifyIntUnsignedDefaultNull,
                    'request_content_id' => $modifyIntUnsignedDefaultNull,
                ],
                'users' => [
                    'user_id' => $modifyIntUnsignedNotNullAutoIncrement,
                    'user_palette_id' => [
                        'op' => 'MODIFY',
                        'type' => 'INT UNSIGNED',
                        'prop' => "NOT NULL DEFAULT '0'",
                    ],
                ],
                'uploads' => [],
                'uploads_chunks' => [],
                'query.2' => $hasTagTables
                    ?
                    <<<SQL
                    ALTER TABLE `%table_prefix%tags_albums` ADD CONSTRAINT `%table_prefix%tags_albums_ibfk_1` FOREIGN KEY (tag_album_tag_id) REFERENCES `%table_prefix%tags` (tag_id) ON DELETE CASCADE;
                    ALTER TABLE `%table_prefix%tags_albums` ADD CONSTRAINT `%table_prefix%tags_albums_ibfk_2` FOREIGN KEY (tag_album_album_id) REFERENCES `%table_prefix%albums` (album_id) ON DELETE CASCADE;
                    ALTER TABLE `%table_prefix%tags_albums` ADD CONSTRAINT `%table_prefix%tags_albums_ibfk_3` FOREIGN KEY (tag_album_user_id) REFERENCES `%table_prefix%users` (user_id) ON DELETE CASCADE;
                    ALTER TABLE `%table_prefix%tags_users` ADD CONSTRAINT `%table_prefix%tags_users_ibfk_1` FOREIGN KEY (tag_user_tag_id) REFERENCES `%table_prefix%tags` (tag_id) ON DELETE CASCADE;
                    ALTER TABLE `%table_prefix%tags_users` ADD CONSTRAINT `%table_prefix%tags_users_ibfk_2` FOREIGN KEY (tag_user_user_id) REFERENCES `%table_prefix%users` (user_id) ON DELETE CASCADE;
                    ALTER TABLE `%table_prefix%tags_files` ADD CONSTRAINT `%table_prefix%tags_files_ibfk_1` FOREIGN KEY (tag_file_tag_id) REFERENCES `%table_prefix%tags` (tag_id) ON DELETE CASCADE;
                    ALTER TABLE `%table_prefix%tags_files` ADD CONSTRAINT `%table_prefix%tags_files_ibfk_2` FOREIGN KEY (tag_file_file_id) REFERENCES `%table_prefix%images` (image_id) ON DELETE CASCADE;
                    SQL
                    : '',
            ],
            '4.4.0' => [
                'login_cookies' => [
                    'login_cookie_last_seen_gmt' => [
                        'op' => 'ADD',
                        'type' => 'DATETIME',
                        'prop' => 'NULL',
                    ],
                ],
                'images' => [
                    'image_delete_hash' => [
                        'op' => 'ADD',
                        'type' => 'VARCHAR(255)',
                        'prop' => 'NULL',
                    ],
                ],
                'query' => version_compare($installed_version, '4.0.0.beta.7', '>=')
                    ?
                    <<<SQL
                    UPDATE `%table_prefix%images` i
                    JOIN `%table_prefix%images_hash` h ON h.image_hash_image_id = i.image_id
                    SET i.image_delete_hash = h.image_hash_hash;
                    SQL
                    : '',
            ],
            '4.5.6' => [
                'query.1' => isset($DB_indexes['tags_albums']['tag_album_UNIQUE'])
                    ?
                    <<<SQL
                    ALTER TABLE `%table_prefix%tags_albums`
                    DROP INDEX tag_album_UNIQUE,
                    ADD PRIMARY KEY (tag_album_tag_id, tag_album_album_id, tag_album_user_id);
                    SQL
                    : '',
                'query.2' => isset($DB_indexes['tags_files']['tag_file_UNIQUE'])
                    ?
                    <<<SQL
                    ALTER TABLE `%table_prefix%tags_files`
                    DROP INDEX tag_file_UNIQUE,
                    ADD PRIMARY KEY (tag_file_tag_id, tag_file_file_id);
                    SQL
                    : '',
                'query.3' => isset($DB_indexes['tags_users']['tag_user_UNIQUE'])
                    ?
                    <<<SQL
                    ALTER TABLE `%table_prefix%tags_users`
                    DROP INDEX tag_user_UNIQUE,
                    ADD PRIMARY KEY (tag_user_tag_id, tag_user_user_id);
                    SQL
                    : '',
            ],
            '5.0.0' => [
                'settings' => [
                    'setting_typeset' => [
                        'op' => 'MODIFY',
                        'type' => "ENUM('string','int','float','bool','array')",
                        'prop' => "DEFAULT 'string'",
                    ],
                ],
                'images' => [
                    'image_type' => [
                        'op' => 'MODIFY',
                        'type' => 'TINYINT UNSIGNED',
                        'prop' => "as (case
                        when `image_extension` in ('pdf','doc','md') then 4
                        when `image_extension` in ('mp3','m4a','wav') then 3
                        when `image_extension` in ('mp4','webm','mov') then 2
                        when `image_extension` in ('avif','jpg','jpeg','gif','png','webp','jxl') then 1
                        else 0 end) stored",
                    ],
                ],
            ],
        ];
        $sql_update = [];
        if (! $maintenance) {
            $sql_update[] = "UPDATE `%table_prefix%settings` SET `setting_value` = 1 WHERE `setting_name` = 'maintenance';";
        }
        $required_sql_files = [];
        foreach ($update_table as $version => $changes) {
            if (version_compare($version, $installed_version, '<=')) {
                continue;
            }
            foreach ($changes as $table => $columns) {
                if ($table === 'query' || str_starts_with($table, 'query.')) {
                    if (version_compare($version, $installed_version, '>')) {
                        $sql_update[] = (string) $columns;
                    }

                    continue;
                }
                $schema_table = $schema[$table] ?? [];
                $create_table = false;
                if (! array_key_exists($table, $schema)
                    && ! in_array($table, $required_sql_files, true)
                ) {
                    $create_table = true;
                } elseif ($table === 'storages' && ! array_key_exists('storage_bucket', $schema_table)) {
                    $create_table = true;
                }
                if (! in_array($table, $required_sql_files, true) && $create_table) {
                    /** @var string $schemaTableSql */
                    $schemaTableSql = file_get_contents(PATH_APP . 'schemas/' . $dbSchemaVer . '/' . $table . '.sql')
                        ?: throw new LogicException('Missing schema file for table ' . $table);
                    $sql_update[] = $schemaTableSql;
                    $required_sql_files[] = $table;
                }
                if (in_array($table, $required_sql_files, true)) {
                    continue;
                }
                if (isset($columns['op'])) {
                    if ($columns['op'] === 'ALTER') { // @phpstan-ignore-line
                        if ($DB_indexes[$table]['searchindex']
                            && strpos($columns['prop'] ?? '', 'CREATE FULLTEXT INDEX `searchindex`') !== false
                        ) {
                            continue 2;
                        }
                        $collate = '';
                        if (isset($columns['collation'])) {
                            $collate = sprintf('COLLATE %s', $columns['collation']);
                        }
                        $sql_update[] = strtr(
                            'ALTER TABLE `%table_prefix%' . $table . '` %collate %prop; %tail',
                            [
                                '%collate' => $collate,
                                '%prop' => $columns['prop'],
                                '%tail' => $columns['tail'] ?? '',
                            ]
                        );
                    }

                    continue;
                }
                foreach ($columns as $column => $column_meta) {
                    $query = null;
                    $schema_column = $schema_table[$column] ?? null;
                    switch ($column_meta['op']) {
                        case 'MODIFY':
                            // schema expression always comes with lowercase keywords
                            $schemaExpression = $schema_column['GENERATION_EXPRESSION'] ?? '';
                            $columnExpression = preg_replace('/\s+/', ' ', $column_meta['prop'] ?? '');
                            $isGenerated = str_contains(mb_strtolower($schema_column['EXTRA'] ?? ''), 'generated');
                            $isStored = str_contains(mb_strtolower($schema_column['EXTRA'] ?? ''), 'stored');
                            if ($isGenerated && $isStored) {
                                $columnExpression = str_replace_first('as (', '', $columnExpression);
                                $columnExpression = str_replace_last(') stored', '', $columnExpression);
                            }
                            $schemaCollation = mb_strtolower($schema_column['COLLATION_NAME'] ?? '');
                            $columnCollation = mb_strtolower($column_meta['collation'] ?? '');
                            $collationUpdated = $columnCollation !== ''
                                && $schemaCollation !== $columnCollation;
                            $dataType = mb_strtoupper($schema_column['DATA_TYPE'] ?? '');
                            $columnMetaType = mb_strtoupper($column_meta['type']);
                            $schemaColumn = mb_strtoupper($schema_column['COLUMN_TYPE'] ?? '');
                            if (in_array($dataType, ['INT', 'TINYINT', 'BIGINT'])) {
                                $schemaColumn = preg_replace('/\(\d+\)/', '', $schemaColumn);
                            }
                            if (
                                array_key_exists($column, $schema[$table])
                                && (
                                    $schemaColumn !== $columnMetaType
                                    || $collationUpdated
                                    || preg_match('/DEFAULT NULL/i', $column_meta['prop'] ?? '')
                                    && ($schema_column['IS_NULLABLE'] ?? '') === 'NO'
                                )
                            ) {
                                $query = '`%column` %type';
                                if ($collationUpdated) {
                                    $query .= ' COLLATE %collation';
                                }
                            }

                            break;
                        case 'CHANGE':
                            if (array_key_exists($column, $schema[$table])
                                && ! array_key_exists($column_meta['to'], $schema[$table])
                            ) {
                                $query = '`%column` `%to` %type';
                            }

                            break;
                        case 'ADD':
                            if (! array_key_exists($column, $schema[$table])) {
                                $query = '`%column` %type';
                            }

                            break;
                    }
                    if ($query !== null) {
                        $stock_tr = ['op', 'type', 'to', 'prop', 'tail', 'collation'];
                        $meta_tr = [];
                        foreach ($stock_tr as $v) {
                            $meta_tr['%' . $v] = $column_meta[$v] ?? '';
                        }
                        $sql_update[] = strtr(
                            'ALTER TABLE `%table_prefix%' . $table . '` %op ' . $query . ' %prop; %tail',
                            array_merge([
                                '%column' => $column,
                            ], $meta_tr)
                        );
                    }
                }
            }
        }
        foreach ($CHV_keys as $table => $indexes) {
            $field_prefix = DB::getFieldPrefix($table);
            foreach ($indexes as $index => $indexProp) {
                if ($index === 'searchindex' || $index === $field_prefix . '_id' || ! starts_with($field_prefix . '_', $index)) {
                    continue;
                }
                if (! array_key_exists($index, $DB_indexes[$table])) {
                    $sql_update[] = 'ALTER TABLE `%table_prefix%' . $table . '` ADD ' . $indexProp . ';';
                }
            }
        }
        $versions = array_keys(array_merge($settings_updates, $update_table));
        foreach ($versions as $k) {
            $sql = '';
            foreach ($settings_updates[$k] ?? [] as $settingKey => $settingValue) {
                if (in_array($settingKey, $db_settings_keys, true)) {
                    continue;
                }
                $settingType = Settings::getType($settingValue);
                $settingValue = Settings::getValueAsString($settingValue);
                $sql .= <<<SQL
                INSERT IGNORE INTO `%table_prefix%settings` (setting_name, setting_value, setting_default, setting_typeset)
                VALUES ('{$settingKey}', '{$settingValue}', '{$settingValue}', '{$settingType}');

                SQL;
            }
            foreach ($variables_updates[$k] ?? [] as $variableKey => $variableValue) {
                if (in_array($variableKey, $db_variables_keys, true)) {
                    continue;
                }
                $variableType = getType($variableValue);
                $variableValue = Variable::getValueAsString($variableType, $variableValue);
                if (hasEncryption() && in_array($variableKey, Variable::ENCRYPTED_NAMES, true)) {
                    $variableValue = encodeEncrypt($variableValue);
                }
                $sql .= <<<SQL
                INSERT IGNORE INTO `%table_prefix%variables` (variable_name, variable_value, variable_type)
                VALUES ('{$variableKey}', '{$variableValue}', '{$variableType}');

                SQL;
            }
            if ($sql !== '') {
                $sql_update[] = $sql;
            }
        }
        foreach ($settings_delete as $k) {
            if (array_key_exists($k, Settings::get())) {
                $sql_update[] = "DELETE FROM `%table_prefix%settings` WHERE `setting_name` = '{$k}';";
            }
        }
        foreach ($settings_rename as $k => $v) {
            if (array_key_exists($k, Settings::get())) {
                $settingValue = Settings::get()[$k];
                $value = $settingValue === null
                    ? 'NULL'
                    : "'" . Settings::getValueAsString($settingValue) . "'";
                $sql_update[] = <<<SQL
                UPDATE `%table_prefix%settings` SET `setting_value` = {$value} WHERE `setting_name` = '{$v}';
                DELETE FROM `%table_prefix%settings` WHERE `setting_name` = '{$k}';

                SQL;
            }
        }
        // This recache is needed to invalidate cached typeset converted values
        new Settings(reCache: true);
        foreach ($settings_typeset as $k => $v) {
            $settingType = Settings::getTypeset($k);
            if ($settingType !== $v) {
                $settingDefault = Settings::getValueAsString(
                    $initial_settings[$k] ?? ($v === 'array' ? [] : null)
                );
                $sql_update[] = <<<SQL
                UPDATE `%table_prefix%settings` SET `setting_typeset` = '{$v}', `setting_default` = '{$settingDefault}' WHERE `setting_name` = '{$k}';
                SQL;
                if ($settingType === 'string' && $v === 'array') {
                    $settingValue = Settings::get($k) ?? '';
                    if (is_string($settingValue)) {
                        $settingValue = explode(',', $settingValue);
                    }
                    $settingValue = array_values(array_filter(array_unique($settingValue)));
                    $settingValueSerialized = serialize($settingValue);
                    $sql_update[] = <<<SQL
                    UPDATE `%table_prefix%settings` SET `setting_value` = '{$settingValueSerialized}' WHERE `setting_name` = '{$k}';
                    SQL;
                }
            }
        }
        $APP_VERSION = APP_VERSION;
        $sql_update[] = <<<SQL
        INSERT INTO `%table_prefix%variables` (variable_name, variable_value, variable_type)
        VALUES ("chevereto_version_installed", "{$APP_VERSION}", "string")
        ON DUPLICATE KEY UPDATE variable_value = "{$APP_VERSION}", variable_type = "string";
        SQL;
        if (! $maintenance) {
            $sql_update[] = 'UPDATE `%table_prefix%settings` SET `setting_value` = 0 WHERE `setting_name` = "maintenance";';
        }
        $sql_update = implode("\r\n", $sql_update);
        $sql_update = strtr($sql_update, [
            '%rootPath%' => PATH_PUBLIC,
            '%table_prefix%' => env()['CHEVERETO_DB_TABLE_PREFIX'],
            '%table_root_prefix%' => env()['CHEVERETO_DB_TABLE_ROOT_PREFIX'],
            '%table_engine%' => $fulltext_engine,
        ]);
        $sql_update = preg_replace('/[ \t]+/', ' ', preg_replace('/\s*$^\s*/m', "\n", $sql_update));
        $isDumpUpdate = Settings::get('dump_update_query');
        if (($params['dump'] ?? null) === true) {
            $isDumpUpdate = true;
        }
        if (! $isDumpUpdate && PHP_SAPI !== 'cli') {
            $totalDb = DB::get('stats', [
                'type' => 'total',
            ])[0] ?? null;
            $totalImages = (int) ($totalDb['stat_images'] ?? 0);
            $stopWordsRegex = '/add|alter|modify|change/i';
            $slowUpdate = preg_match_all($stopWordsRegex, $sql_update);
            if ($slowUpdate && $totalImages >= 1000000) {
                $sql_update = '# To protect your DB is mandatory to run this MySQL script directly in your database console.'
                    . "\n" . '# Database:' . env()['CHEVERETO_DB_NAME'] . "\n" . $sql_update;
                $isDumpUpdate = true;
            }
        }
        if ($isDumpUpdate) {
            $dumpMessage = '# Dumped update query (to manually run in the database console)'
                . "\n\n"
                . $sql_update;
            debug($dumpMessage . "\n");
            xr($dumpMessage);
            exit();
        }
        $updateMessageWrap = PHP_SAPI === 'cli'
            ? <<<CLI
              ---
              %query%
              ---
              CLI
            : getPreCodeHtml('%query%');
        $errorMessageWrap = PHP_SAPI === 'cli'
            ? '>>> %error%'
            : getPreCodeHtml('>>> %error%');
        $db = DB::getInstance();
        $db->query($sql_update);
        $updated = false;

        try {
            logger("[STATUS] Updating Chevereto database (this may take a while)...\n");
            logger("[SQL]\n{$sql_update}\n");
            $updated = $db->exec();
            $versionDatabase = $db::get(
                table: 'variables',
                where: [
                    'name' => 'chevereto_version_installed',
                ],
                limit: 1,
            )['variable_value'] ?? '';
            if ($versionDatabase !== APP_VERSION) {
                throw new LogicException();
            }
        } catch (Throwable $e) {
            throw new LogicException(
                (string) message(
                    <<<MESSAGE
                    Error executing the Chevereto update query.
                    {$errorMessageWrap}
                    Try running each of the following statements in the database console to find the conflict.
                    {$updateMessageWrap}
                    MESSAGE,
                    query: $sql_update,
                    error: $e->getMessage()
                )
            );
        }
        if ($updated) {
            new Settings(reCache: true);
            new Variable(reCache: true);
            $itWasUpdated = true;
        }
        $doing = 'updated';
    } else {
        try {
            $db = DB::getInstance();
        } catch (Exception $e) {
            $error = true;
            $error_message = sprintf($db_conn_error, $e->getMessage());
        }
        $doing = $error ? 'connect' : 'ready';

        if ($installed_version !== null) {
            $itWasUpdated = false;
            $doing = 'already';
        }
    }
}
$input_errors = [];
if ($installed_version === '' && ! empty($params)) {
    if (isset($params['username'])
        && ! in_array($doing, ['already', 'update'], true)
    ) {
        $doing = 'ready';
    }
    switch ($doing) {
        case 'connect':
            $db_details = [];
            foreach ($db_array as $k => $v) {
                if ($v && $params[$k] === '') {
                    $error = true;

                    break;
                }
                $db_details[ltrim($k, 'db_')] = $params[$k] ?? null;
            }
            if ($error) {
                $error_message = 'Please fill the database details.';
            } else {
                $db_details['driver'] = 'mysql';

                try {
                    $db_details['port'] = (int) ($db_details['port'] ?? 3306);
                    $db_details['pdoAttrs'] = [];
                    $db = new DB(...$db_details);
                } catch (Exception $e) {
                    $error = true;
                    $error_message = sprintf($db_conn_error, $e->getMessage());
                }
                if (! $error) {
                    $env = [
                        'CHEVERETO_DB_HOST' => (string) ($db_details['host'] ?? ''),
                        'CHEVERETO_DB_NAME' => (string) ($db_details['name'] ?? ''),
                        'CHEVERETO_DB_PASS' => (string) ($db_details['pass'] ?? ''),
                        'CHEVERETO_DB_PORT' => (int) ($db_details['port'] ?? 3306),
                        'CHEVERETO_DB_USER' => (string) ($db_details['user'] ?? ''),
                        'CHEVERETO_DB_TABLE_PREFIX' => (string) ($db_details['tablePrefix'] ?? ''),
                        'CHEVERETO_ENCRYPTION_KEY' => randomKey()->base64(),
                    ];

                    try {
                        $envDotPhpReturn = filePhpReturnForPath(PATH_APP . 'env.php');
                        $envDotPhpReturn->filePhp()->file()->removeIfExists();
                        $envDotPhpReturn
                            ->put(new StorableVariable($env));
                        $doing = 'ready';
                    } catch (Throwable) {
                        $doing = 'env';
                    }
                }
                if ($doing === 'ready') {
                    redirect('install', 302);
                }
            }

            break;
        case 'ready':
            if (! filter_var($params['email'], FILTER_VALIDATE_EMAIL)) {
                $input_errors['email'] = _s('Invalid email');
            }
            if (! UserService::isValidUsername($params['username'])) {
                $input_errors['username'] = _s('Invalid username');
            }
            if (! preg_match('/' . Settings::USER_PASSWORD_PATTERN . '/', $params['password'] ?? '')) {
                $input_errors['password'] = _s('Invalid password');
            }
            if (count($input_errors) > 0) {
                $error = true;
                $error_message = 'Please correct your data to continue.';
            } else {
                $create_table = [];
                foreach (new DirectoryIterator(PATH_APP . 'schemas/' . $dbSchemaVer) as $fileInfo) {
                    if ($fileInfo->isDot()
                        || $fileInfo->isDir()
                    ) {
                        continue;
                    }
                    $create_table[$fileInfo->getBasename('.sql')] = realpath($fileInfo->getPathname());
                }
                $install_sql =
                    <<<SQL
                    SET FOREIGN_KEY_CHECKS=0;
                    SQL;
                if ($is_2X) {
                    // Need to sync this to avoid bad datefolder mapping due to MySQL time != PHP time
                    // In Chevereto v2.X date was TIMESTAMP and in v3.X is DATETIME
                    $DateTime = new DateTime();
                    $offset = $DateTime->getOffset();
                    $offsetHours = round(abs($offset) / 3600);
                    $offsetMinutes = round((abs($offset) - $offsetHours * 3600) / 60);
                    $offset = ($offset < 0 ? '-' : '+')
                        . (strlen((string) $offsetHours) < 2 ? '0' : '')
                        . $offsetHours
                        . ':'
                        . (strlen((string) $offsetMinutes) < 2 ? '0' : '')
                        . $offsetMinutes;
                    $install_sql .=
                        <<<SQL
                        SET time_zone = '" . {$offset} . "';
                        ALTER TABLE `chv_images`
                        MODIFY `image_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                        MODIFY `image_name` VARCHAR(255),
                        MODIFY `image_date` DATETIME,
                        CHANGE `image_type` `image_extension` VARCHAR(255),
                        CHANGE `uploader_ip` `image_uploader_ip` VARCHAR(255),
                        CHANGE `storage_id` `image_storage_id` INT UNSIGNED,
                        DROP `image_delete_hash`,
                        ADD `image_date_gmt` DATETIME NOT NULL AFTER `image_date`,
                        ADD `image_title` VARCHAR(100) NOT NULL,
                        ADD `image_description` TEXT,
                        ADD `image_nsfw` TINYINT UNSIGNED NOT NULL DEFAULT '0',
                        ADD `image_user_id` INT UNSIGNED DEFAULT NULL,
                        ADD `image_album_id` INT UNSIGNED DEFAULT NULL,
                        ADD `image_checksum` VARCHAR(32) NOT NULL,
                        ADD `image_source_checksum` VARCHAR(32) DEFAULT NULL,
                        ADD `image_storage_mode` ENUM('datefolder','direct','old') NOT NULL DEFAULT 'datefolder',
                        ADD `image_original_filename` TEXT NOT NULL,
                        ADD `image_original_exifdata` MEDIUMTEXT,
                        ADD `image_views` INT UNSIGNED NOT NULL DEFAULT '0',
                        ADD `image_category_id` INT UNSIGNED DEFAULT NULL,
                        ADD `image_chain` TINYINT UNSIGNED NOT NULL,
                        ADD `image_thumb_size` INT UNSIGNED NOT NULL,
                        ADD `image_medium_size` INT UNSIGNED NOT NULL DEFAULT '0',
                        ADD `image_expiration_date_gmt` DATETIME DEFAULT NULL,
                        ADD `image_likes` INT UNSIGNED NOT NULL DEFAULT '0',
                        ADD `image_is_animated` TINYINT UNSIGNED NOT NULL DEFAULT '0',
                        ADD INDEX `image_name` (`image_name`),
                        ADD INDEX `image_size` (`image_size`),
                        ADD INDEX `image_width` (`image_width`),
                        ADD INDEX `image_height` (`image_height`),
                        ADD INDEX `image_date_gmt` (`image_date_gmt`),
                        ADD INDEX `image_nsfw` (`image_nsfw`),
                        ADD INDEX `image_user_id` (`image_user_id`),
                        ADD INDEX `image_album_id` (`image_album_id`),
                        ADD INDEX `image_storage_id` (`image_storage_id`),
                        ADD INDEX `image_checksum` (`image_checksum`),
                        ADD INDEX `image_source_checksum` (`image_source_checksum`),
                        ADD INDEX `image_likes` (`image_views`),
                        ADD INDEX `image_views` (`image_views`),
                        ADD INDEX `image_category_id` (`image_category_id`),
                        ADD INDEX `image_expiration_date_gmt` (`image_expiration_date_gmt`),
                        ADD INDEX `image_is_animated` (`image_is_animated`),
                        ENGINE={$fulltext_engine};

                        UPDATE `chv_images`
                            SET `image_date_gmt` = `image_date`,
                            `image_storage_mode` = CASE
                            WHEN `image_storage_id` IS NULL THEN 'datefolder'
                            WHEN `image_storage_id` = 0 THEN 'datefolder'
                            WHEN `image_storage_id` = 1 THEN 'old'
                            WHEN `image_storage_id` = 2 THEN 'direct'
                            END,
                            `image_storage_id` = NULL;

                        CREATE FULLTEXT INDEX searchindex ON `chv_images`(image_name, image_title, image_description, image_original_filename);

                        RENAME TABLE `chv_info` to `_chv_info`;
                        RENAME TABLE `chv_options` to `_chv_options`;
                        RENAME TABLE `chv_storages` to `_chv_storages`;
                        SQL;
                    unset($create_table['images']);
                    $table_prefix = 'chv_';
                } else {
                    $table_prefix = env()['CHEVERETO_DB_TABLE_PREFIX'];
                }
                $table_tags = $create_table['tags'];
                $table_tags_files = $create_table['tags_files'];
                unset($create_table['tags'], $create_table['tags_files']);
                $create_table = array_merge($create_table, [
                    'tags' => $table_tags,
                    'tags_files' => $table_tags_files,
                ]);
                foreach ($create_table as $k => $v) {
                    $install_sql .= strtr(file_get_contents($v), [
                        '%rootPath%' => PATH_PUBLIC,
                        '%table_prefix%' => $table_prefix,
                        '%table_root_prefix%' => env()['CHEVERETO_DB_TABLE_ROOT_PREFIX'],
                        '%table_engine%' => $fulltext_engine,
                    ]) . "\n\n";
                }
                $id_padding = $is_2X ? 0 : 999;
                $install_sql .= strtr($query_populate_stats, [
                    '%rootPath%' => PATH_PUBLIC,
                    '%table_prefix%' => $table_prefix,
                    '%table_root_prefix%' => env()['CHEVERETO_DB_TABLE_ROOT_PREFIX'],
                    '%table_engine%' => $fulltext_engine,
                ]);
                //$params['dump'] = true;
                if (($params['dump'] ?? false) === true) {
                    debug($install_sql);
                    logger("\n");
                    exit(0);
                }
                $crypt_salt = $params['crypt_salt'] ?? randomString(8);
                $db = DB::getInstance();
                $db->query($install_sql);
                $db->exec();
                $db->closeCursor();
                $initial_variables['id_padding'] = $id_padding;
                $initial_variables['crypt_salt'] = $crypt_salt;
                foreach ($initial_variables as $k => $v) {
                    Variable::set($k, $v);
                }
                Settings::insert($initial_settings);
                $insert_admin = UserService::insert([
                    'username' => $params['username'],
                    'email' => $params['email'],
                    'is_admin' => 1,
                    'language' => $initial_settings['default_language'],
                    'timezone' => $initial_settings['default_timezone'],
                ]);
                Login::addPassword($insert_admin, $params['password']);
                $doing = 'finished';
            }

            break;
    }
}
if (PHP_SAPI === 'cli') {
    if ($error === true) {
        $error_message ??= 'An error occurred.';

        throw new LogicException(
            (string) message(
                "{$error_message}: %errors%",
                errors: implode("\n", $input_errors)
            )
        );
    }
    switch ($doing) {
        case 'already':
            logger(
                ($itWasUpdated ?? false)
                    ? "[NOTICE] Chevereto is already installed\n"
                    : "[NOTICE] Chevereto is already updated\n"
            );

            break;
        case 'finished':
            logger("[OK] Chevereto has been installed\n");

            break;
        case 'updated':
            logger(
                ($itWasUpdated ?? false)
                    ? "[OK] Chevereto database has been updated\n"
                    : "[NOTICE] Chevereto is already updated\n"
            );

            break;
        case 'update_failed':
            logger("[ERROR] Chevereto database update failure\n");
            exit(255);
    }
} else {
    $doctitle = $doctitles[$doing] . ' - Chevereto ' . get_chevereto_version(true);
    $system_template = PATH_PUBLIC_CONTENT_LEGACY_SYSTEM . 'template.php';
    $install_template = PATH_APP_LEGACY_INSTALL . 'template/' . $doing . '.php';
    ob_start();
    require_once $install_template;
    $html = ob_get_contents();
    ob_end_clean();
    require_once $system_template;
}
exit(0);
