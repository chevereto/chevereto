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
use LogicException;
use Throwable;
use function Chevere\Message\message;
use function Chevereto\Encryption\decryptValues;
use function Chevereto\Encryption\encryptValues;
use function Chevereto\Encryption\hasEncryption;
use function Chevereto\Legacy\G\get_regex_match;
use function Chevereto\Legacy\G\is_integer;
use function Chevereto\Legacy\G\is_url;
use function Chevereto\Legacy\G\nullify_array;
use function Chevereto\Legacy\releaseChannel;
use function Chevereto\Legacy\strip_tags_content;
use function Chevereto\Vars\env;

class Settings
{
    public const ENCRYPTED_NAMES = [
        'api_v1_key',
        'email_smtp_server',
        'email_smtp_server_password',
        'email_smtp_server_port',
        'email_smtp_server_username',
        'email_ahasend_api_key',
        'email_ses_access_key',
        'email_ses_secret_key',
        'email_azure_resource_name',
        'email_azure_key',
        'email_brevo_api_key',
        'email_infobip_api_key',
        'email_infobip_base_url',
        'email_mailgun_api_key',
        'email_mailgun_domain',
        'email_mailjet_access_key',
        'email_mailjet_secret_key',
        'email_mailomat_api_key',
        'email_mailpace_api_token',
        'email_mailersend_api_key',
        'email_mailtrap_api_token',
        'email_mandrill_api_key',
        'email_microsoftgraph_client_id',
        'email_microsoftgraph_client_secret',
        'email_microsoftgraph_tenant_id',
        'email_postal_api_key',
        'email_postal_base_url',
        'email_postmark_api_token',
        'email_resend_api_key',
        'email_scaleway_project_id',
        'email_scaleway_api_key',
        'email_sendgrid_api_key',
        'email_sweego_api_key',
        'captcha_secret',
        'disqus_secret_key',
        'akismet_api_key',
        'asset_storage_server',
        'asset_storage_service',
        'asset_storage_account_id',
        'asset_storage_account_name',
        'asset_storage_key',
        'asset_storage_secret',
        'asset_storage_bucket',
        'arachnid_api_username',
        'arachnid_api_password',
    ];

    public const ALLOW_HTML = [
        'homepage_title_html',
        'homepage_paragraph_html',
        'homepage_cta_html',
        'comment_code',
        'analytics_code',
        'banner_home_after_cta',
        'banner_home_before_title',
        'banner_home_after_cover',
        'banner_home_after_listing',
        'banner_listing_before_pagination',
        'banner_listing_after_pagination',
        'banner_content_tab-about_column',
        'banner_content_before_comments',
        'banner_image_image-viewer_top',
        'banner_image_image-viewer_foot',
        'banner_image_after_image-viewer',
        'banner_image_before_header',
        'banner_image_after_header',
        'banner_image_footer',
        'banner_album_before_header',
        'banner_album_after_header',
        'banner_user_after_top',
        'banner_user_before_listing',
        'banner_explore_after_top',
        'banner_home_after_cta_nsfw',
        'banner_home_before_title_nsfw',
        'banner_home_after_cover_nsfw',
        'banner_home_after_listing_nsfw',
        'banner_listing_before_pagination_nsfw',
        'banner_listing_after_pagination_nsfw',
        'banner_content_tab-about_column_nsfw',
        'banner_content_before_comments_nsfw',
        'banner_image_image-viewer_top_nsfw',
        'banner_image_image-viewer_foot_nsfw',
        'banner_image_after_image-viewer_nsfw',
        'banner_image_before_header_nsfw',
        'banner_image_after_header_nsfw',
        'banner_image_footer_nsfw',
        'banner_album_before_header_nsfw',
        'banner_album_after_header_nsfw',
        'banner_user_after_top_nsfw',
        'banner_user_before_listing_nsfw',
        'banner_explore_after_top_nsfw',
    ];

    public const SEMANTICS = [
        [
            'semantics_album' => 'Album',
            'semantics_albums' => 'Albums',
        ],
        [
            'semantics_image' => 'Image',
            'semantics_images' => 'Images',
        ],
        [
            'semantics_video' => 'Video',
            'semantics_videos' => 'Videos',
        ],
        [
            'semantics_file' => 'File',
            'semantics_files' => 'Files',
        ],
        [
            'semantics_tag' => 'Tag',
            'semantics_tags' => 'Tags',
        ],
        [
            'semantics_user' => 'User',
            'semantics_users' => 'Users',
        ],
        [
            'semantics_category' => 'Category',
            'semantics_categories' => 'Categories',
        ],
        [
            'semantics_explore' => 'Explore',
        ],
        [
            'semantics_discovery' => 'Discovery',
        ],
    ];

    public const SEMANTICS_REGEX = '^[A-Za-z0-9]+(?:-[A-Za-z0-9]+)*$';

    public const SETTINGS_TO_SETTINGS = [
        'email_mode' => ['',
            [
                'require_user_email_confirmation' => false,
                'require_user_email_social_signup' => false,
                'notify_user_signups' => false,
            ],
        ],
    ];

    public const ENV_TO_SETTINGS = [
        'CHEVERETO_ENABLE_CONSENT_SCREEN' => ['0',
            [
                'enable_consent_screen' => false,
            ],
        ],
        'CHEVERETO_ENABLE_COOKIE_COMPLIANCE' => ['0',
            [
                'enable_cookie_law' => false,
            ],
        ],
        'CHEVERETO_ENABLE_UPLOAD_PLUGIN' => ['0',
            [
                'enable_plugin_route' => false,
            ],
        ],
        'CHEVERETO_ENABLE_FOLLOWERS' => ['0',
            [
                'enable_followers' => false,
            ],
        ],
        'CHEVERETO_ENABLE_LIKES' => ['0',
            [
                'enable_likes' => false,
            ],
        ],
        'CHEVERETO_ENABLE_BANNERS' => ['0',
            [
                'show_banners_in_nsfw' => false,
            ],
        ],
        'CHEVERETO_ENABLE_STOPWORDS' => ['0',
            [
                'stop_words' => '',
            ],
        ],
        'CHEVERETO_ENABLE_NSFW_CONTROLS' => ['0',
            [
                'image_lock_nsfw_editing' => false,
            ],
        ],
        'CHEVERETO_ENABLE_MODERATION' => ['0',
            [
                'moderate_uploads' => '',
            ],
        ],
        'CHEVERETO_ENABLE_FORCE_POWERED_BY_FOOTER' => ['1',
            [
                'enable_powered_by' => true,
            ],
        ],
        'CHEVERETO_ENABLE_MANUALS_CUSTOM' => ['0',
            [
                'enable_manuals' => true,
                'manual_user_url' => '',
                'manual_admin_url' => '',
            ],
        ],
        'CHEVERETO_ENABLE_UPLOAD_FLOOD_PROTECTION' => ['0',
            [
                'flood_uploads_protection' => false,
            ],
        ],
        'CHEVERETO_ENABLE_FAVICON' => ['0',
            [
                'favicon_image' => 'default/favicon.png',
            ],
        ],
        'CHEVERETO_ENABLE_HOMEPAGE_CUSTOM' => ['0',
            [
                'homepage_cover_image' => 'default/home_cover.jpg',
                'homepage_title_html' => '',
                'homepage_paragraph_html' => '',
                'homepage_cta_color' => 'accent',
                'homepage_cta_outline' => false,
                'homepage_cta_fn' => 'cta-upload',
                'homepage_cta_fn_extra' => '',
                'homepage_cta_html' => '',
            ],
        ],
        'CHEVERETO_ENABLE_LOGO_CUSTOM' => ['0',
            [
                'logo_type' => 'vector',
                'logo_image' => 'default/logo.png',
                'logo_vector' => 'default/logo.svg',
                'theme_logo_height' => '',
            ],
        ],
        'CHEVERETO_ENABLE_USERS' => ['0',
            [
                'website_mode' => 'personal',
                'website_mode_personal_uid' => 1,
                'website_mode_personal_routing' => '/',
                'image_lock_nsfw_editing' => false,
                'stop_words' => '',
                'show_banners_in_nsfw' => false,
            ],
        ],
        'CHEVERETO_ENABLE_USERS_CUSTOM' => ['0',
            [
                'user_minimum_age' => 0,
                'user_image_avatar_max_filesize_mb' => 1.0,
                'user_image_background_max_filesize_mb' => 2.0,
                'notify_user_signups' => false,
                'require_user_email_confirmation' => true,
                'require_user_email_social_signup' => true,
            ],
        ],
        'CHEVERETO_ENABLE_ROUTING' => ['0',
            [
                'route_user' => 'user',
                'root_route' => 'user',
                'route_image' => 'image',
                'route_album' => 'album',
            ],
        ],
        'CHEVERETO_ENABLE_CDN' => ['0',
            [
                'cdn' => false,
                'cdn_url' => '',
            ],
        ],
        'CHEVERETO_ENABLE_SERVICE_AKISMET' => ['0',
            [
                'akismet' => false,
                'akismet_api_key' => '',
            ],
        ],
        'CHEVERETO_ENABLE_SERVICE_PROJECTARACHNID' => ['0',
            [
                'arachnid' => false,
                'arachnid_api_username' => '',
                'arachnid_api_password' => '',
            ],
        ],
        'CHEVERETO_ENABLE_SERVICE_STOPFORUMSPAM' => ['0',
            [
                'stopforumspam' => false,
            ],
        ],
        'CHEVERETO_ENABLE_EXTERNAL_SERVICES' => ['0',
            [
                'comments_api' => 'js',
                'comment_code' => '',
                'disqus_shortname' => '',
                'disqus_public_key' => '',
                'disqus_secret_key' => '',
                'analytics_code' => '',
            ],
        ],
        'CHEVERETO_ENABLE_CAPTCHA' => ['0',
            [
                'captcha' => false,
                'captcha_secret' => '',
                'captcha_sitekey' => '',
                'captcha_threshold' => '',
                'force_captcha_contact_page' => false,
            ],
        ],
        'CHEVERETO_ENABLE_LANGUAGE_CHOOSER' => ['0',
            [
                'auto_language' => false,
                'language_chooser_enable' => false,
                'languages_disable' => [],
            ],
        ],
        'CHEVERETO_ENABLE_UPLOAD_WATERMARK' => ['0',
            [
                'watermark_enable_admin' => false,
                'watermark_enable_file_gif' => false,
                'watermark_enable_guest' => false,
                'watermark_enable_user' => false,
                'watermark_enable' => false,
                'watermark_image' => 'default/watermark.png',
                'watermark_margin' => 10,
                'watermark_opacity' => 50,
                'watermark_percentage' => 4,
                'watermark_position' => 'center center',
                'watermark_target_min_height' => 100,
                'watermark_target_min_width' => 100,
            ],
        ],
        'CHEVERETO_ENABLE_SEO_IMAGE_URL' => ['0',
            [
                'seo_image_urls' => false,
            ],
        ],
        'CHEVERETO_ENABLE_SEO_ALBUM_URL' => ['0',
            [
                'seo_album_urls' => false,
            ],
        ],
        'CHEVERETO_ENABLE_UPLOAD_URL' => ['0',
            [
                'enable_uploads_url' => false,
            ],
        ],
        'CHEVERETO_ENABLE_DEBUG' => ['0',
            [
                'debug_errors' => false,
                'dump_update_query' => false,
            ],
        ],
        'CHEVERETO_ENABLE_UPDATE_CHECK' => ['0',
            [
                'enable_automatic_updates_check' => false,
                'update_check_display_notification' => false,
            ],
        ],
        'CHEVERETO_ENABLE_PUP_CUSTOM_URL' => ['0',
            [
                'sdk_pup_url' => '',
            ],
        ],
        'CHEVERETO_ENABLE_API_USER' => ['0',
            [
                'enable_api_user' => false,
            ],
        ],
        'CHEVERETO_ENABLE_API_GUEST' => ['0',
            [
                'enable_api_guest' => false,
            ],
        ],
        'CHEVERETO_ENABLE_LOCAL_STORAGE' => ['0',
            [
                'upload_image_path' => 'images',
            ],
        ],
        'CHEVERETO_ENABLE_GUESTS' => ['0',
            [
                'enable_api_guest' => false,
                'guest_uploads' => false,
                'guest_albums' => false,
            ],
        ],
    ];

    public const STOCK = [
        'akismet' => false,
        'arachnid' => false,
        'asset_storage_account_id' => '',
        'asset_storage_account_name' => '',
        'asset_storage_api_id' => 0,
        'asset_storage_bucket' => '',
        'asset_storage_key' => '',
        'asset_storage_region' => '',
        'asset_storage_secret' => '',
        'asset_storage_server' => '',
        'asset_storage_service' => '',
        'asset_storage_url' => '',
        'asset_storage_use_path_style_endpoint' => false,
        'auto_language' => true,
        'cache_ttl' => 0,
        'captcha_api' => 'hcaptcha',
        'comments_api' => 'js',
        'debug_errors' => false,
        'default_language' => 'en',
        'dump_update_query' => false,
        'enable_automatic_updates_check' => true,
        'enable_consent_screen' => false,
        'enable_duplicate_uploads' => false,
        'enable_expirable_uploads' => true,
        'enable_followers' => true,
        'enable_likes' => true,
        'enable_manuals' => true,
        'enable_plugin_route' => true,
        'enable_powered_by' => true,
        'enable_signups' => true,
        'enable_silent_notices' => false,
        'enable_uploads_url' => false,
        'enable_user_content_delete' => false,
        'explore_albums_min_image_count' => 1,
        'force_captcha_contact_page' => true,
        'guest_albums' => false,
        'homepage_cta_color' => 'accent',
        'homepage_cta_fn' => 'cta-upload',
        'homepage_cta_outline' => false,
        'homepage_style' => 'landing',
        'homepage_uids' => [],
        'image_first_tab' => 'about',
        'image_load_max_filesize_mb' => 5.0,
        'image_lock_nsfw_editing' => false,
        'language_chooser_enable' => true,
        'languages_disable' => [],
        'listing_pagination_mode' => 'classic',
        'listing_viewer' => true,
        'logo_type' => 'vector',
        'manual_admin_url' => '',
        'manual_user_url' => '',
        'moderate_uploads' => '',
        'notify_user_signups' => false,
        'require_user_email_confirmation' => true,
        'require_user_email_social_signup' => true,
        'root_route' => 'user',
        'route_album' => 'album',
        'route_audio' => 'audio',
        'route_image' => 'image',
        'route_user' => 'user',
        'route_video' => 'video',
        'sdk_pup_url' => '',
        'seo_album_urls' => true,
        'seo_image_urls' => true,
        'stopforumspam' => false,
        'theme_download_button' => true,
        'theme_image_right_click' => false,
        'theme_palette' => 10,
        'theme_show_embed_content_for' => 'all',
        'theme_show_embed_uploader' => true,
        'theme_show_exif_data' => true,
        'theme_show_social_share' => true,
        'upload_enabled_image_formats' => ['avif', 'jxl', 'jpg', 'png', 'bmp', 'gif', 'webp', 'mov', 'mp4', 'webm'],
        'upload_gui' => 'js',
        'upload_max_filesize_mb_guest' => 10.0,
        'upload_max_image_height' => 0,
        'upload_max_image_width' => 0,
        'upload_medium_fixed_dimension' => 'width',
        'upload_medium_size' => 500,
        'upload_threads' => 2,
        'user_image_avatar_max_filesize_mb' => 1.0,
        'user_image_background_max_filesize_mb' => 2.0,
        'user_minimum_age' => 0,
        'user_profile_view' => 'files',
        'user_routing' => true,
        'watermark_enable_admin' => true,
        'watermark_enable_file_gif' => false,
        'watermark_enable_guest' => true,
        'watermark_enable_user' => true,
        'watermark_percentage' => 4,
        'watermark_target_min_height' => 100,
        'watermark_target_min_width' => 100,
        'website_content_privacy_mode' => 'default',
        'website_explore_page_guest' => true,
        'website_explore_page' => true,
        'website_mode' => 'community',
        'website_privacy_mode' => 'public',
        'website_random_guest' => true,
        'website_random' => true,
        'website_search_guest' => true,
        'website_search' => true,
        'arachnid_api_username' => '',
        'arachnid_api_password' => '',
        'theme_palette_user_select' => true,
        'enable_api_user' => true,
        'enable_api_guest' => false,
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
    ];

    public const USERNAME_MIN_LENGTH = 3;

    public const USERNAME_MAX_LENGTH = 16;

    public const USERNAME_PATTERN = '^[\w]{3,16}$';

    public const USER_PASSWORD_MIN_LENGTH = 6;

    public const USER_PASSWORD_MAX_LENGTH = 128;

    public const USER_PASSWORD_PATTERN = '^.{6,128}$';

    public const MAINTENANCE_IMAGE = 'default/maintenance_cover.jpg';

    public const IP_WHOIS_URL = 'https://ipinfo.io/%IP';

    public const MANUAL_USER_URL = 'https://v5-user.chevereto.com/';

    public const MANUAL_ADMIN_URL = 'https://v5-admin.chevereto.com/';

    public const AVAILABLE_BUTTON_COLORS = ['blue', 'green', 'orange', 'red', 'grey', 'black', 'white', 'default', 'accent'];

    public const ROUTING_REGEX = '([\w_-]+)';

    public const ROUTING_REGEX_PATH = '([\w\/_-]+)';

    public const SINGLE_USER_MODE_ON_DISABLES = ['enable_signups', 'guest_uploads', 'user_routing'];

    public const LISTING_SAFE_COUNT = 100;

    public const IMAGE_TITLE_MAX_LENGTH = 100;

    public const ALBUM_NAME_MAX_LENGTH = 100;

    public const UPLOAD_AVAILABLE_IMAGE_FORMATS = 'avif,jxl,jpg,jpeg,png,bmp,gif,webp,mov,mp4,webm';

    private const DEVICE_TO_COLUMNS = [
        'phone' => 1,
        'phablet' => 3,
        'tablet' => 4,
        'laptop' => 5,
        'desktop' => 6,
    ];

    /**
     * @var array<string>
     */
    protected static array $settingRestricted = [];

    /**
     * @var array<string>
     */
    protected static array $envRestricted = [];

    protected static ?self $instance;

    protected static array $settings = [];

    /**
     * Settings as stored (typecast, stock-filled, decrypted) before any
     * derivation or restriction. This is what gets cached.
     */
    protected static array $raw = [];

    protected static array $defaults = [];

    protected static array $typeset = [];

    protected static bool $isLoaded = false;

    public function __construct(bool $reCache = false)
    {
        if ($reCache === true) {
            $cached = false;
        } else {
            $cached = Cache::instance()->get('settings');
        }
        if (is_array($cached) && isset($cached['raw'])) {
            self::$raw = $cached['raw'];
            self::$settings = self::derive(self::$raw);
            self::$defaults = $cached['defaults'];
            self::$typeset = $cached['typeset'];
            self::$isLoaded = true;
            self::$instance = $this;

            return;
        }
        $settings = [];
        $defaults = [];
        $typeset = [];
        $db_settings_fix = [];
        $isDbLoaded = false;

        try {
            $db_settings = DB::get(
                table: 'settings',
                where: 'all',
                sort: [
                    'field' => 'name',
                    'order' => 'asc',
                ]
            );
            foreach ($db_settings as $k => $v) {
                $v = DB::formatRow($v);
                $value = $v['value'];
                $default = $v['default'];
                if ($v['typeset'] === 'bool') {
                    $value = $value === '1';
                    $default = $default === '1';
                }
                if ($v['typeset'] === 'string') {
                    $value = (string) $value;
                    $default = (string) $default;
                    if (! in_array($v['name'], self::ALLOW_HTML, true)) {
                        $valueStrip = strip_tags_content($value);
                        if ($value !== $valueStrip) {
                            $db_settings_fix[$v['name']] = $valueStrip;
                            $value = $valueStrip;
                        }
                    }
                }
                if ($v['typeset'] === 'int') {
                    $value = (int) $value;
                    $default = (int) $default;
                }
                if ($v['typeset'] === 'float') {
                    $value = (float) $value;
                    $default = (float) $default;
                }
                if ($v['typeset'] === 'array') {
                    $isSerialized = self::isSerializedArray($value);
                    $value = self::decodeArray($value);
                    $default = self::decodeArray($default);
                    if (! $isSerialized) {
                        // Legacy CSV storage: persist it back serialized
                        $db_settings_fix[$v['name']] = $value;
                    }
                }
                $typeset[$v['name']] = $v['typeset'];
                $settings[$v['name']] = $value;
                $defaults[$v['name']] = $default;
            }
            $isDbLoaded = true;
        } catch (Exception) {
            $settings = [];
            $defaults = [];
        }
        $stock = self::STOCK;
        foreach (self::DEVICE_TO_COLUMNS as $k => $v) {
            $stock['listing_columns_' . $k] = $v;
        }
        foreach ($stock as $k => $v) {
            if (! array_key_exists($k, $settings)) {
                $settings[$k] = $v;
                $defaults[$k] = $v;
            }
        }
        nullify_array($defaults);
        if (hasEncryption()) {
            $settings = decryptValues(self::ENCRYPTED_NAMES, $settings);
        }
        self::$raw = $settings;
        self::$settings = self::derive($settings);
        self::$defaults = $defaults;
        self::$typeset = $typeset;
        self::$isLoaded = $isDbLoaded;
        self::$instance = $this;
        if (! $isDbLoaded) {
            return;
        }
        self::update($db_settings_fix);
        self::cache();
    }

    public static function getInstance(): self
    {
        if (! isset(self::$instance)) {
            throw new LogicException(
                message('No `%type%` initialized', type: static::class),
                600
            );
        }

        return self::$instance;
    }

    public static function getStatic(string $var): mixed
    {
        $instance = self::getInstance();

        return $instance::${$var};
    }

    public static function get(?string $key = null): mixed
    {
        $settings = self::getStatic('settings');
        if ($key === null) {
            return $settings;
        }
        $value = $settings[$key] ?? null;
        $typeset = self::getStatic('typeset');

        return match ($typeset[$key] ?? null) {
            default => $value,
        };
    }

    public static function getTypeset(string $key): string
    {
        $typeset = self::getStatic('typeset');

        return $typeset[$key] ?? '!';
    }

    public static function hasKey(string $key): bool
    {
        $settings = self::getStatic('settings');

        return array_key_exists($key, $settings);
    }

    public static function getType(mixed $val): string
    {
        return match (true) {
            is_bool($val) => 'bool',
            is_int($val) => 'int',
            is_float($val) => 'float',
            is_array($val) => 'array',
            default => 'string',
        };
    }

    /**
     * Encodes a setting value for its storage column: arrays serialized,
     * bools as '1'/'0' (Settings reads bool typeset as `=== '1'`), null as ''.
     * It does not escape, callers interpolating SQL must handle quoting.
     */
    public static function getValueAsString(mixed $value): string
    {
        return match (true) {
            is_array($value) => serialize($value),
            is_bool($value) => (string) (int) $value,
            default => (string) $value,
        };
    }

    public static function getDefaults(?string $key = null): mixed
    {
        $defaults = self::getStatic('defaults');
        if ($key !== null) {
            return $defaults[$key];
        }

        return $defaults;
    }

    public static function getDefault(string $key): mixed
    {
        return self::getDefaults($key);
    }

    public static function setValue(string $key, mixed $value): void
    {
        self::$settings[$key] = $value ?? null;
    }

    public static function insert(array $keyValues): bool
    {
        $query = '';
        $binds = [];
        $table = DB::getTable('settings');
        $query_tpl =
            <<<SQL
            INSERT INTO `{$table}` (setting_name, setting_value, setting_default, setting_typeset)
            VALUES (%name, %value, %value, %typeset);

            SQL;
        $plainText = $keyValues;
        if (hasEncryption()) {
            $keyValues = encryptValues(self::ENCRYPTED_NAMES, $keyValues);
        }
        $i = 0;
        foreach ($keyValues as $k => $v) {
            $value = $plainText[$k];
            if ($v !== null) {
                $v = self::getValueAsString($v);
            }
            $query .= strtr(
                $query_tpl,
                [
                    '%name' => ':n_' . $i,
                    '%value' => ':v_' . $i,
                    '%typeset' => ':t_' . $i,
                ]
            );
            $binds[':n_' . $i] = $k;
            $binds[':v_' . $i] = $v;
            $binds[':t_' . $i] = self::getType($value);
            ++$i;
        }
        unset($i);
        $db = DB::getInstance();
        $db->query($query);
        foreach ($binds as $bindK => $bindV) {
            $db->bind($bindK, $bindV);
        }
        $db->exec();
        new self(reCache: true);

        return true;
    }

    public static function update(array $keyValues): bool
    {
        if ($keyValues === []) {
            return false;
        }
        $query = '';
        $binds = [];
        $query_tpl = 'UPDATE `'
            . DB::getTable('settings')
            . '` SET `setting_value` = %v WHERE `setting_name` = %k;'
            . "\n";
        $plainText = $keyValues;
        if (hasEncryption()) {
            $keyValues = encryptValues(self::ENCRYPTED_NAMES, $keyValues);
        }
        $i = 0;
        $restricted = [];
        foreach ($keyValues as $k => $v) {
            if (static::isEnvRestricted($k) || static::isSettingRestricted($k)) {
                $restricted[] = $k;

                continue;
            }
            $typeset = self::getTypeset($k);
            if ($typeset === 'bool') {
                $v = (int) (intval($v) === 1 || strtolower($v) === 'true');
                $plainText[$k] = $v;
            }
            if (is_string($v)
                && ! in_array($k, self::ALLOW_HTML, true)
            ) {
                $v = strip_tags_content($v);
            }
            if (is_array($v)) {
                $v = serialize($v);
            }
            self::setValue($k, $plainText[$k]);
            self::$raw[$k] = $plainText[$k];
            $query .= strtr(
                $query_tpl,
                [
                    '%v' => ':v_' . $i,
                    '%k' => ':n_' . $i,
                ]
            );
            $binds[':v_' . $i] = $v;
            $binds[':n_' . $i] = $k;
            ++$i;
        }
        unset($i);
        if ($query === '') {
            return $restricted === []
                ? false
                : throw new LogicException(
                    message('Trying to modify restricted setting(s): %restricted%', restricted: implode(', ', $restricted)),
                    600
                );
        }
        $db = DB::getInstance();
        $db->query($query);
        foreach ($binds as $bindK => $bindV) {
            $db->bind($bindK, $bindV);
        }
        $return = $db->exec();
        if ($return) {
            self::cache();
        }

        return $return;
    }

    /**
     * @deprecate
     */
    public static function getChevereto(): array
    {
        $api = 'https://chevereto.com/api/';
        $channel = releaseChannel(env()['CHEVERETO_RELEASE_CHANNEL'] ?? '');
        $channelPath = $channel ?? 'latest';

        return [
            'id' => '',
            'edition' => env()['CHEVERETO_EDITION'],
            'version' => APP_VERSION,
            'channel' => $channel,
            'source' => [
                'label' => 'chevereto.com',
                'url' => 'https://chevereto.com/panel/downloads',
            ],
            'api' => [
                'download' => $api . 'download/' . $channelPath,
                'get' => [
                    'info' => $api . 'get/info/' . $channelPath,
                ],
            ],
        ];
    }

    public static function isSettingRestricted(string $key): bool
    {
        return in_array($key, self::$settingRestricted, true);
    }

    public static function isEnvRestricted(string $key): bool
    {
        return in_array($key, self::$envRestricted, true);
    }

    private static function derive(array $settings): array
    {
        // Settings stored as CSV strings (typeset `string`) until the upgrade migrates them to `array`
        foreach (self::STOCK as $k => $v) {
            if (is_array($v) && is_string($settings[$k] ?? null)) {
                $settings[$k] = self::decodeArray($settings[$k]);
            }
        }
        if (isset($settings['email_mode']) && $settings['email_mode'] === 'phpmail') {
            $settings['email_mode'] = 'mail';
        }
        if (! in_array($settings['upload_medium_fixed_dimension'], ['width', 'height'], true)) {
            $settings['upload_medium_fixed_dimension'] = 'width';
        }
        $settings['listing_device_to_columns'] = [];
        foreach (array_keys(self::DEVICE_TO_COLUMNS) as $k) {
            $settings['listing_device_to_columns'][$k] = $settings['listing_columns_' . $k];
        }
        $settings['listing_device_to_columns']['largescreen'] = $settings['listing_columns_desktop'];
        if (! array_key_exists('active_storage', $settings)) {
            $settings['active_storage'] = null;
        }
        $settings = self::applyRestrictions($settings);
        nullify_array($settings);
        if (isset($settings['theme_logo_height'])) {
            $settings['theme_logo_height'] = (int) $settings['theme_logo_height'];
        }
        if ($settings['website_mode'] === 'personal') {
            if (array_key_exists('website_mode_personal_routing', $settings)) {
                if ($settings['website_mode_personal_routing'] == null || $settings['website_mode_personal_routing'] === '/') {
                    $settings['website_mode_personal_routing'] = '/';
                } else {
                    $settings['website_mode_personal_routing'] = get_regex_match(
                        self::ROUTING_REGEX,
                        $settings['website_mode_personal_routing'],
                        '#',
                        1
                    );
                }
            }
            if (! is_integer($settings['website_mode_personal_uid'])) {
                $settings['website_mode_personal_uid'] = 1;
            }
            foreach (self::SINGLE_USER_MODE_ON_DISABLES as $k) {
                $settings[$k] = false;
            }
            $settings['enable_likes'] = false;
            $settings['enable_followers'] = false;
        }
        if ($settings['homepage_cta_fn'] == null) {
            $settings['homepage_cta_fn'] = 'cta-upload';
        }
        if ($settings['homepage_cta_fn'] === 'cta-link' && ! is_url($settings['homepage_cta_fn_extra'])) {
            $settings['homepage_cta_fn_extra'] = get_regex_match(
                self::ROUTING_REGEX_PATH,
                $settings['homepage_cta_fn_extra'],
                '#',
                1
            );
        }

        return $settings;
    }

    private static function applyRestrictions(array $settings): array
    {
        static::$settingRestricted = [];
        static::$envRestricted = [];
        foreach (static::ENV_TO_SETTINGS as $envKey => $settingValues) {
            if (! array_key_exists($envKey, env())) {
                continue;
            }
            if (env()[$envKey] === $settingValues[0]) {
                foreach ($settingValues[1] as $k => $v) {
                    $settings[$k] = $v;
                    if (! in_array($k, static::$envRestricted, true)) {
                        static::$envRestricted[] = $k;
                    }
                }
            }
        }
        // Runs last: email-dependent settings can't be forced on without email
        foreach (static::SETTINGS_TO_SETTINGS as $settingKey => $settingValues) {
            if (! array_key_exists($settingKey, $settings)) {
                continue;
            }
            if ($settings[$settingKey] === $settingValues[0]) {
                foreach ($settingValues[1] as $k => $v) {
                    $settings[$k] = $v;
                    if (! in_array($k, static::$settingRestricted, true)) {
                        static::$settingRestricted[] = $k;
                    }
                }
            }
        }

        return $settings;
    }

    private static function isSerializedArray(mixed $value): bool
    {
        return is_string($value) && str_starts_with($value, 'a:');
    }

    private static function decodeArray(mixed $value): array
    {
        if (! is_string($value) || $value === '') {
            return [];
        }
        if (self::isSerializedArray($value)) {
            try {
                $array = unserialize($value, [
                    'allowed_classes' => false,
                ]);
            } catch (Throwable) {
                $array = false;
            }

            return is_array($array) ? $array : [];
        }

        return array_values(
            array_filter(
                array_map('trim', explode(',', $value)),
                static fn (string $item): bool => $item !== ''
            )
        );
    }

    private static function cache(): void
    {
        if (! self::$isLoaded) {
            return;
        }
        Cache::instance()->set(
            'settings',
            [
                'raw' => self::$raw,
                'defaults' => self::$defaults,
                'typeset' => self::$typeset,
            ]
        );
    }
}
