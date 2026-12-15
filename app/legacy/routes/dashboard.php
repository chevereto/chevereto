<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Chevereto\Config\Config;
use Chevereto\Legacy\Classes\Akismet;
use Chevereto\Legacy\Classes\AssetStorage;
use Chevereto\Legacy\Classes\Cache;
use Chevereto\Legacy\Classes\DB;
use Chevereto\Legacy\Classes\EmailApis;
use Chevereto\Legacy\Classes\ExecutableBinary;
use Chevereto\Legacy\Classes\ExifTool;
use Chevereto\Legacy\Classes\ExifTran;
use Chevereto\Legacy\Classes\ImageService;
use Chevereto\Legacy\Classes\L10n;
use Chevereto\Legacy\Classes\Listing;
use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\Classes\Page;
use Chevereto\Legacy\Classes\ProjectArachnid;
use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\Classes\SettingsSearch;
use Chevereto\Legacy\Classes\Stat;
use Chevereto\Legacy\Classes\StorageApis;
use Chevereto\Legacy\Classes\StorageService;
use Chevereto\Legacy\Classes\Upload;
use Chevereto\Legacy\Classes\UserService;
use Chevereto\Legacy\Classes\Variable;
use Chevereto\Legacy\G\Handler;
use Chevereto\PCRE;
use FFMpeg\FFMpeg;
use FFMpeg\FFProbe;
use Intervention\Image\Drivers\Imagick\Driver as ImagickDriver;
use Intervention\Image\Drivers\Vips\Driver as VipsDriver;
use Symfony\Component\Mailer\Transport;
use Symfony\Component\Mailer\Transport\Smtp\SmtpTransport;
use function Chevere\Standard\randomString;
use function Chevereto\Encryption\hasEncryption;
use function Chevereto\Legacy\checkUpdates;
use function Chevereto\Legacy\cheveretoVersionInstalled;
use function Chevereto\Legacy\editionCombo;
use function Chevereto\Legacy\G\abbreviate_number;
use function Chevereto\Legacy\G\absolute_to_relative;
use function Chevereto\Legacy\G\absolute_to_url;
use function Chevereto\Legacy\G\check_value;
use function Chevereto\Legacy\G\datetime_diff;
use function Chevereto\Legacy\G\format_bytes;
use function Chevereto\Legacy\G\get_app_version;
use function Chevereto\Legacy\G\get_base_url;
use function Chevereto\Legacy\G\get_client_ip;
use function Chevereto\Legacy\G\get_ffmpeg_error;
use function Chevereto\Legacy\G\get_ini_bytes;
use function Chevereto\Legacy\G\get_regex_match;
use function Chevereto\Legacy\G\is_integer;
use function Chevereto\Legacy\G\is_route_available;
use function Chevereto\Legacy\G\is_url;
use function Chevereto\Legacy\G\is_url_web;
use function Chevereto\Legacy\G\is_valid_timezone;
use function Chevereto\Legacy\G\is_valid_url;
use function Chevereto\Legacy\G\redirect;
use function Chevereto\Legacy\G\sanitize_relative_path;
use function Chevereto\Legacy\G\starts_with;
use function Chevereto\Legacy\G\unlinkIfExists;
use function Chevereto\Legacy\get_available_languages;
use function Chevereto\Legacy\get_chv_default_setting;
use function Chevereto\Legacy\get_share_links;
use function Chevereto\Legacy\get_static_url;
use function Chevereto\Legacy\getLicenseKey;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\getSettings;
use function Chevereto\Legacy\getSystemNotices;
use function Chevereto\Legacy\getVariable;
use function Chevereto\Legacy\headersNoCache;
use function Chevereto\Legacy\imageManager;
use function Chevereto\Legacy\is_available_language;
use function Chevereto\Legacy\strip_tags_content;
use function Chevereto\Legacy\trialAwareLabel;
use function Chevereto\Legacy\updateCheveretoNews;
use function Chevereto\Legacy\upload_to_content_images;
use function Chevereto\Vars\env;
use function Chevereto\Vars\envTrialAware;
use function Chevereto\Vars\files;
use function Chevereto\Vars\get;
use function Chevereto\Vars\post;
use function Chevereto\Vars\request;
use function Chevereto\Vars\server;
use function Chevereto\Vars\session;
use function Chevereto\Vars\sessionVar;

return function (Handler $handler) {
    $doing = $handler->request()[0] ?? 'stats';
    $POST = post();
    if ($POST !== [] && ! $handler::checkCSRFToken()) {
        $handler->issueError(403);

        return;
    }
    $logged_user = Login::getUser();
    if ($logged_user === []) {
        redirect('login', 302);
    }
    if ($doing === 'user' && $handler::cond('content_manager')) {
        $route = $handler->getRouteFn('settings');
        $handler::setCond('dashboard_user', true);

        return $route($handler);
    }
    if (! $logged_user['is_admin']) {
        $handler->issueError(404);

        return;
    }
    if (env()['CHEVERETO_CONTEXT'] !== 'saas'
        && env()['CHEVERETO_SERVICING'] === 'server'
        && $doing === 'upgrade'
        && $logged_user['is_admin']
    ) {
        if (! $handler::checkCSRFToken()) {
            $handler->issueError(404); // Don't disclose CHEVERETO_SERVICING

            return;
        }

        try {
            checkUpdates();
        } catch (Throwable) {
        }
        $upgradingDir = PATH_APP . '.upgrading/';
        if (! is_dir($upgradingDir)) {
            mkdir($upgradingDir);
        }
        $lockUpgrading = $upgradingDir . 'upgrading.lock';
        $lockDownloading = $upgradingDir . 'downloading.lock';
        $lockExtracting = $upgradingDir . 'extracting.lock';
        unlinkIfExists($lockUpgrading);
        unlinkIfExists($lockDownloading);
        unlinkIfExists($lockExtracting);
        $token = randomString(128);
        touch($lockUpgrading);
        file_put_contents($lockUpgrading, $token);
        $params = [
            'action' => 'download',
            'token' => $token,
            'return' => 'dashboard/?installed',
        ];
        $query = http_build_query($params);
        redirect(get_base_url('upgrading/?' . $query), 302);

        return;
    }
    $request = implode('/', $handler->request());
    $redirects = [
        'settings/external-storage' => 'dashboard/settings/upload-storage',
        'settings/asset-storage' => 'dashboard/settings/site-storage',
        'settings/guest-api' => 'dashboard/settings/api',
    ];
    $redirectTo = $redirects[$request] ?? null;
    if ($redirectTo) {
        redirect($redirectTo);

        return;
    }
    if (env()['CHEVERETO_CONTEXT'] !== 'saas'
        && in_array(
            Variable::get('update_check_datetimegmt'),
            [null, '', '0000-00-00 00:00:00'],
            true
        )
    ) {
        register_shutdown_function(function () {
            if (function_exists('fastcgi_finish_request')) {
                fastcgi_finish_request();
            }

            try {
                checkUpdates();
            } catch (Throwable) {
            }
        });
    }
    $route_prefix = 'dashboard';
    $routes = [
        'stats' => _s('Home'),
        'files' => _s('Files'),
        'tags' => _s('Tags'),
        'albums' => _s('Albums'),
        'users' => _s('Users'),
        'bulk-importer' => _s('Bulk importer'),
        'settings' => _s('Settings'),
        'palette-preview' => _s('Palette preview'),
    ];
    if (env()['CHEVERETO_CONTEXT'] !== 'saas') {
        $routes['run-cron'] = _s('Run %s', 'CRON');
    }
    $routesLinkLabels = $routes;
    $paidRoutes = [];
    $paidRoutesEnv = [];
    $removeDisabledRoutes = [
        'bulk-importer' => ! ((bool) env()['CHEVERETO_ENABLE_BULK_IMPORTER']),
    ];
    $removeDisabledRoutes = array_filter($removeDisabledRoutes);
    foreach ($paidRoutesEnv as $k => $v) {
        $isEnabled = in_array($v[0], editionCombo()[env()['CHEVERETO_EDITION']], true);
        if ($isEnabled) {
            continue;
        }
        unset($routes[$k]);
    }
    foreach ($removeDisabledRoutes as $k => $v) {
        unset($routes[$k]);
    }
    $icons = [
        'albums' => 'fas fa-images',
        'bulk-importer' => 'fas fa-layer-group',
        'files' => 'fas fa-photo-film',
        'run-cron' => 'fas fa-bolt',
        'settings' => 'fas fa-cog',
        'stats' => 'fas fa-home',
        'users' => 'fas fa-users',
        'tags' => 'fas fa-tags',
        'palette-preview' => 'fas fa-palette',
    ];
    $settings_sections = [
        'api' => 'API',
        'website' => _s('Website'),
        'content' => _s('Content'),
        'listings' => _s('Listings'),
        'file-uploads' => _s('File uploads'),
        'semantics' => _s('Semantics'),
        'categories' => _s('Categories'),
        'theme' => _s('Theme'),
        'system' => _s('System'),
        'languages' => _s('Languages'),
        'email' => _s('Email'),
        'tools' => _s('Tools'),
        'logo' => _s('Logo'),
        'site-storage' => _s('Site storage'),
        'upload-storage' => _s('Upload storage'),
        'upload-plugin' => _s('Upload plugin'),
        'homepage' => _s('Homepage'),
        'pages' => _s('Pages'),
        'consent-screen' => _s('Consent screen'),
        'users' => _s('Users'),
        'login-providers' => _s('Login providers'),
        'routing' => _s('Routing'),
        'external-services' => _s('External services'),
        'cookie-compliance' => _s('Cookie compliance'),
        'flood-protection' => _s('Flood protection'),
        'banners' => _s('Banners'),
        'ip-bans' => _s('IP bans'),
        'watermarks' => _s('Watermarks'),
    ];
    $settings_sections_icons = [
        'banners' => 'fas fa-scroll',
        'categories' => 'fas fa-columns',
        'consent-screen' => 'fas fa-desktop',
        'content' => 'fas fa-cubes',
        'cookie-compliance' => 'fas fa-cookie-bite',
        'email' => 'fas fa-at',
        'external-services' => 'fas fa-concierge-bell',
        'site-storage' => 'fas fa-warehouse',
        'upload-storage' => 'fas fa-hdd',
        'file-uploads' => 'fas fa-cloud-upload-alt',
        'flood-protection' => 'fas fa-faucet',
        'api' => 'fas fa-project-diagram',
        'homepage' => 'fas fa-home',
        'ip-bans' => 'fas fa-ban',
        'languages' => 'fas fa-language',
        'listings' => 'fas fa-th-list',
        'login-providers' => 'fas fa-right-to-bracket',
        'logo' => 'fas fa-gem',
        'pages' => 'fas fa-file',
        'routing' => 'fas fa-route',
        'semantics' => 'fas fa-sign-hanging',
        'system' => 'fas fa-server',
        'theme' => 'fas fa-paint-brush',
        'tools' => 'fas fa-tools',
        'upload-plugin' => 'fas fa-plug-circle-plus',
        'users' => 'fas fa-users-cog',
        'watermarks' => 'fas fa-tint',
        'website' => 'fas fa-globe',
    ];
    $paidSettingsEnv = [
        'banners' => ['pro', 'CHEVERETO_ENABLE_BANNERS'],
        'consent-screen' => ['lite', 'CHEVERETO_ENABLE_CONSENT_SCREEN'],
        'cookie-compliance' => ['pro', 'CHEVERETO_ENABLE_COOKIE_COMPLIANCE'],
        'external-services' => ['pro', 'CHEVERETO_ENABLE_EXTERNAL_SERVICES'],
        'flood-protection' => ['pro', 'CHEVERETO_ENABLE_UPLOAD_FLOOD_PROTECTION'],
        'ip-bans' => ['pro', 'CHEVERETO_ENABLE_IP_BANS'],
        'login-providers' => ['lite', 'CHEVERETO_ENABLE_LOGIN_PROVIDERS'],
        'logo' => ['lite', 'CHEVERETO_ENABLE_LOGO_CUSTOM'],
        'pages' => ['lite', 'CHEVERETO_ENABLE_PAGES'],
        'routing' => ['pro', 'CHEVERETO_ENABLE_ROUTING'],
        'watermarks' => ['lite', 'CHEVERETO_ENABLE_UPLOAD_WATERMARK'],
    ];
    $paidSettings = [];
    $default_route = 'stats';
    if ($doing !== null && ! array_key_exists($doing, $routes)) {
        $handler->issueError(404);

        return;
    }
    $route_menu = [];
    foreach ($routes as $route => $label) {
        /** @var string $aux */
        $aux = str_replace('_', '-', $route);
        $handler::setCond($route_prefix . '_' . $aux, $doing === $aux);
        if ($handler::cond($route_prefix . '_' . $aux)) {
            $handler::setVar($route_prefix, $aux);
        }
        $route_menu[$route] = [
            // 'icon' => $icons[$route],
            'label' => $label,
            'url' => in_array($route, $paidRoutes, true)
                ? 'https://chevereto.com/pricing'
                : get_base_url(
                    $route_prefix
                    . (
                        $route === $default_route
                            ? ''
                            : ('/' . $route)
                    )
                ),
            'current' => $handler::cond($route_prefix . '_' . $aux),
        ];
    }
    $handler::setVar('docsBaseUrl', 'https://v5-docs.chevereto.com/');
    $handler::setVar('adminDocsBaseUrl', Settings::MANUAL_ADMIN_URL);
    $handler::setVar('userDocsBaseUrl', Settings::MANUAL_USER_URL);
    unset($route_menu['run-cron'], $routes['run-cron'], $routesLinkLabels['run-cron'], $route_menu['palette-preview']);

    $handler::setVar($route_prefix . '_menu', $route_menu);
    $handler::setVar('tabs', $route_menu);
    $is_error = false;
    $is_changed = false;
    $input_errors = [];
    $error_message = null;
    if (in_array($doing, $paidRoutes, true)) {
        $handler->issueError(404);

        return;
    }
    switch ($doing) {
        case 'run-cron':

            if (! $handler::checkCSRFToken()) {
                $handler->issueError(403);

                return;
            }
            ini_set('log_errors', true);
            ini_set('display_errors', true);
            ignore_user_abort(true);
            @set_time_limit(0);
            ini_set('default_charset', 'utf-8');
            setlocale(LC_ALL, 'en_US.UTF8');
            ini_set('output_buffering', 'off');
            ini_set('zlib.output_compression', false);
            echo '<pre>'
                . 'Trigger cron tasks (HTTP API)'
                . PHP_EOL
                . '--'
                . PHP_EOL;
            require_once PATH_APP_LEGACY . 'commands/cron.php';
            echo '</pre>';
            exit(0);
        case 'stats':
            if (version_compare(cheveretoVersionInstalled(), '3.7.0', '<')) {
                $totals = [];
            } else {
                $totals = Stat::getTotals();
            }
            $totals_display = [];
            $total_handle = ['images', 'users', 'albums', 'tags'];
            foreach ($total_handle as $v) {
                $totals_display[$v] = abbreviate_number($totals[$v] ?? 0);
            }
            $format_disk_usage = explode(' ', format_bytes($totals['disk_used']));
            $totals_display['disk'] = [
                'used' => $format_disk_usage[0],
                'unit' => $format_disk_usage[1],
            ];
            if (empty($totals_display['disk']['used'])) {
                $totals_display['disk'] = [
                    'used' => 0,
                    'unit' => 'KB',
                ];
            }
            $db = DB::getInstance();
            $cheveretoNews = getVariable('chevereto_news')->nullArray() ?? [];
            if ($cheveretoNews === []) {
                $cheveretoNews = updateCheveretoNews();
            }
            $handler::setVar('chevereto_news', $cheveretoNews);
            $chv_version = [
                'files' => get_app_version(),
                'db' => cheveretoVersionInstalled(),
            ];
            $links = [];
            $linksButtons = '';
            $licenseKey = '';
            if (env()['CHEVERETO_CONTEXT'] !== 'saas'
                && (env()['CHEVERETO_SERVICING'] ?? null) !== 'docker'
            ) {
                $licenseKey = getLicenseKey();
                // Never hidden to always enable re-app filesystem flow
                $upgradeClass = match (env()['CHEVERETO_EDITION']) {
                    // 'pro' => 'hidden',
                    default => '',
                };
                $upgradeLink = get_base_url('dashboard/upgrade/?csrf_token=' . $handler::getAuthToken());
                $upgradeTitle = '<i class=\"fa-solid fa-boxes-packing\"></i> ' . _s('Upgrade now');
                $links = array_merge($links, [
                    [
                        'label' => _s('Upgrade now'),
                        'class' => 'green ' . $upgradeClass,
                        'attr' => 'data-action="upgrade" data-options=\'{"title":"' . $upgradeTitle . '"}\' href="' . $upgradeLink . '" data-confirm="' . _s('The latest release will be downloaded and extracted in the filesystem.') . '"',
                    ],
                ]);
                $links = array_merge($links, [
                    [
                        'label' => _s('License key'),
                        'class' => 'accent outline',
                        'attr' => 'data-action="license" data-modal="edit" data-target="modal-license-key"',
                    ],
                ]);
            }
            $handler::setVar('licenseKey', $licenseKey);
            foreach ($links as $link) {
                $attr = $link['attr'] ?? 'href="%href%" target="_blank"';
                $class = $link['class'] ?? 'default';
                $linksButtons .= strtr('<a ' . $attr . ' class="btn btn-small ' . $class . ' margin-right-5"><span class="%icon%"></span><span class="btn-text">%label%</span></a>', [
                    '%href%' => $link['href'] ?? '',
                    '%icon%' => $link['icon'],
                    '%label%' => $link['label'],
                ]);
            }
            $install_update_button = '';
            $version_check = '';
            $cronRemark = '<a href="'
            . get_base_url('dashboard/run-cron')
            . '?csrf_token=' . $handler::getAuthToken()
            . '" target="_blank"><i class="icon fas fa-bolt margin-left-5 margin-right-5"></i>'
                . _s('Run %s', 'CRON')
                . '</a> ';
            $errorLogRemark = '';
            $cron_last_ran = getVariable('cron_last_ran')->nullString() ?? '';
            if (env()['CHEVERETO_CONTEXT'] !== 'saas') {
                if (version_compare($chv_version['files'], $chv_version['db'], '>')) {
                    $install_update_button = $chv_version['db'] . ' DB <span class="fas fa-database"></span> <a href="' . get_base_url('update') . '">' . _s('install update') . '</a>';
                }
                $version_check .= '<a data-action="check-for-updates" class="btn btn-small accent margin-right-5 margin-bottom-5"><span class="fas fa-circle-up"></span> ' . _s('Check updates') . '</a>';
                if (datetime_diff($cron_last_ran, null, 'm') > 5) {
                    $cronRemark .= ' — <span class="color-fail"><span class="fas fa-exclamation-triangle"></span> ' . _s('not running') . '</span>';
                }
                if ((env()['CHEVERETO_SERVICING'] ?? null) === 'docker') {
                    $cronRemark .= '<div><code class="code code--inline-auto code--command" data-click="select-all">docker exec -it --user www-data ' . (gethostname() ?: 'chv-container') . ' app/bin/cli -C cron</code></div>';
                    $errorLogRemark .= '<div><code class="code code--inline-auto code--command" data-click="select-all">docker logs ' . (gethostname() ?: 'chv-container') . ' -f 1>/dev/null</code></div>';
                }
            }
            $chv_versioning = explode('.', APP_VERSION);
            $chv_version_major = $chv_versioning[0] . '.X';
            $chv_version_minor = $chv_versioning[0] . '.' . $chv_versioning[1];
            $cheveretoLinks = [
                [
                    'label' => _s('Support'),
                    'href' => 'https://chevereto.com/support',
                ],
                [
                    'label' => _s('Docs'),
                    'href' => $handler::var('docsBaseUrl'),
                ],
                [
                    'label' => _s('User manual'),
                    'href' => $handler::var('userDocsBaseUrl'),
                ],
                [
                    'label' => _s('Admin manual'),
                    'href' => $handler::var('adminDocsBaseUrl'),
                ],
                [
                    'label' => _s('Releases'),
                    'href' => 'https://releases.chevereto.com',
                ],
                [
                    'label' => 'Chevereto Cloud',
                    'href' => 'https://cloud.chevereto.com',
                ],
                [
                    'label' => _s('Community'),
                    'href' => 'https://chevereto.com/go/community',
                ],
                [
                    'label' => _s('Blog'),
                    'href' => 'https://blog.chevereto.com',
                ],
                [
                    'label' => _s('Chat'),
                    'href' => 'https://chevereto.com/go/discord',
                ],
            ];
            if (env()['CHEVERETO_CONTEXT'] === 'saas') {
                $cheveretoLinks = [
                    [
                        'label' => env()['CHEVERETO_PROVIDER_NAME'],
                        'href' => env()['CHEVERETO_PROVIDER_URL'],
                    ],
                    [
                        'label' => _s('Support'),
                        'href' => env()['CHEVERETO_PROVIDER_SUPPORT_URL'],
                    ],
                    [
                        'label' => _s('Docs'),
                        'href' => env()['CHEVERETO_PROVIDER_DOCS_URL'],
                    ],
                    [
                        'label' => _s('User manual'),
                        'href' => $handler::var('userDocsBaseUrl'),
                    ],
                    [
                        'label' => _s('Admin manual'),
                        'href' => $handler::var('adminDocsBaseUrl'),
                    ],
                    [
                        'label' => _s('Releases'),
                        'href' => 'https://releases.chevereto.com',
                    ],
                    [
                        'label' => _s('Community'),
                        'href' => 'https://chevereto.com/go/community',
                    ],
                    [
                        'label' => _s('Blog'),
                        'href' => 'https://blog.chevereto.com',
                    ],
                    [
                        'label' => _s('Chat'),
                        'href' => 'https://chevereto.com/go/discord',
                    ],
                ];
            }
            $cheveretoLinksButtons = '';
            foreach ($cheveretoLinks as $link) {
                $attr = $link['attr']
                    ?? 'href="%href%" target="_blank"';
                $cheveretoLinksButtons .= strtr('<a ' . $attr . ' class="btn default btn-small margin-right-5 margin-bottom-5">%label%</a>', [
                    '%href%' => $link['href'] ?? '',
                    '%label%' => $link['label'],
                ]);
            }
            $system_values = [
                'chv_version' => [
                    'label' => '<div class="text-align-center"><a href="https://chevereto.com" target="_blank"><img src="'
                        . absolute_to_url(PATH_PUBLIC_CONTENT_LEGACY_SYSTEM
                        . 'chevereto-blue.svg')
                        . '" alt="" width="80%"></a></div>',
                    'content' => '<div class="phone-text-align-center">'
                        . '<h3 class="margin-bottom-10"><a target="_blank" href="https://releases.chevereto.com/' . $chv_version_major . '/' . $chv_version_minor . '/' . $chv_version['files'] . '">'
                        . $chv_version['files']
                        . '<span class="fas fa-code-branch margin-left-5"></span></a><span data-action="welcome" data-modal="simple" data-target="modal-welcome" class="software-version-name margin-left-10 cursor-pointer" title="' . APP_VERSION_AKA . '">' . APP_VERSION_AKA . '</span> </h3>'
                        . $install_update_button
                        . '<div class="margin-bottom-20">' . $version_check . $linksButtons . '</div>
                        </div>',
                ],
                'framework' => [
                    'label' => _s('Library'),
                    'content' => '<a href="https://chevere.org" rel="generator" target="_blank"><img src="' . get_static_url(PATH_PUBLIC_CONTENT_LEGACY_SYSTEM . 'chevere.svg') . '" alt="Chevere" width="28" height="28" class="vertical-align-middle margin-right-10">Chevere.org</a>',
                ],
                'links' => [
                    'label' => _s('Links'),
                    'content' => $cheveretoLinksButtons,
                ],
                'upload_max_filesize' => [
                    'label' => _s('Max. upload file size'),
                    'content' => '<i class="fas fa-cloud-upload-alt"></i> ' . format_bytes(get_ini_bytes(ini_get('upload_max_filesize'))),
                ],
                'rebuild_stats' => [
                    'label' => _s('Stats'),
                    'content' => '<a data-action="dashboardTool"
                        data-ajax-method="POST"
                        data-ajax-redirect="' . get_base_url('/dashboard') . '"
                        data-ajax-url="' . get_base_url('/api/tools/stats-totals-rebuild') . '"
                        ><span class="fas fa-sync-alt margin-right-5"></span>' . _s('Rebuild stats') . '</a>',
                ],
                'connecting_ip' => [
                    'label' => _s('Connecting IP'),
                    'content' => '<i class="fas fa-network-wired"></i> ' . get_client_ip() . ' <a data-modal="simple" data-target="modal-connecting-ip"><i class="fas fa-question-circle margin-right-5"></i>' . _s('Not your IP?') . '</a>',
                ],
                'is_encrypted' => [
                    'label' => _s('Encryption'),
                    'content' => '<i class="fas fa-shield-halved"></i> ' . (hasEncryption() ? _s('Enabled') : _s('Disabled')),
                ],
            ];
            if (env()['CHEVERETO_CONTEXT'] !== 'saas') {
                $isFFmpegError = false;
                $ffmpegContent = '<i class="fas fa-video"></i> FFmpeg bin: ';
                $ffmpegBinary = env()['CHEVERETO_BINARY_FFMPEG'] ?? '';
                if ($ffmpegBinary !== '') {
                    $ffmpegContent .= $ffmpegBinary;

                    try {
                        new ExecutableBinary($ffmpegBinary, 'FFmpeg');
                    } catch (RuntimeException $e) {
                        $isFFmpegError = true;
                        $ffmpegContent .= '<br><span class="color-fail"><i class="fas fa-warning"></i> ' . $e->getMessage() . '</span>';
                    }
                } else {
                    $isFFmpegError = true;
                    $ffmpegContent .= ' <span class="color-fail"><i class="fas fa-warning"></i> ' . _s('Not configured') . '</span>';
                }
                $ffmpegContent .= '<br><i class="fas fa-video"></i> FFprobe bin: ';
                $ffprobeBinary = env()['CHEVERETO_BINARY_FFPROBE'] ?? '';
                if ($ffprobeBinary !== '') {
                    $ffmpegContent .= $ffprobeBinary;

                    try {
                        new ExecutableBinary($ffprobeBinary, 'FFprobe');
                    } catch (RuntimeException $e) {
                        $isFFmpegError = true;
                        $ffmpegContent .= '<br><span class="color-fail"><i class="fas fa-warning"></i> ' . $e->getMessage() . '</span>';
                    }
                } else {
                    $isFFmpegError = true;
                    $ffmpegContent .= ' <span class="color-fail"><i class="fas fa-warning"></i> ' . _s('Not configured') . '</span>';
                }

                try {
                    if (! $isFFmpegError) {
                        $ffmpegErrors = [];

                        try {
                            $ffmpeg = FFMpeg::create(
                                [
                                    'ffmpeg.binaries' => env()['CHEVERETO_BINARY_FFMPEG'],
                                    'ffprobe.binaries' => env()['CHEVERETO_BINARY_FFPROBE'],
                                ]
                            );
                        } catch (Throwable $e) {
                            $ffmpegErrors[] = get_ffmpeg_error($e);
                        }

                        try {
                            $ffprobe = FFProbe::create(
                                [
                                    'ffprobe.binaries' => env()['CHEVERETO_BINARY_FFPROBE'],
                                ]
                            );
                            $ffprobe->getFFProbeDriver()->getName();
                        } catch (Throwable $e) {
                            $ffmpegErrors[] = get_ffmpeg_error($e);
                        }
                        if ($ffmpegErrors !== []) {
                            throw new Exception(implode('<br>', $ffmpegErrors));
                        }
                        if (isset($ffmpeg)) {
                            $ffmpegContent .= '<br>version ' . $ffmpeg->getFFMpegDriver()->getVersion();
                        }
                    }
                } catch (Throwable $e) {
                    $ffmpegContent .= '<br><span class="color-fail"><i class="fas fa-warning"></i> '
                        . get_ffmpeg_error($e)
                        . '</span>';
                }
                $graphicsLibraryContent = '<i class="fas fa-feather"></i> ';
                $imageDriver = imageManager()->driver;
                if ($imageDriver instanceof ImagickDriver) {
                    $graphicVersion = Imagick::getVersion()['versionString'];
                    $graphicsLibraryContent .= $graphicVersion;
                } elseif ($imageDriver instanceof VipsDriver) {
                    $graphicVersion = 'libvips ' . $imageDriver->version();
                    $graphicsLibraryContent .= $graphicVersion;
                } else {
                    $graphicVersion = 'GD Version ' . gd_info()['GD Version'];
                    $graphicsLibraryContent .= $graphicVersion
                        . ' AVIF:' . (gd_info()['AVIF Support'] ?? 0)
                        . ' JPEG:' . gd_info()['JPEG Support']
                        . ' GIF:' . gd_info()['GIF Read Support'] . '/' . gd_info()['GIF Create Support']
                        . ' PNG:' . gd_info()['PNG Support']
                        . ' WEBP:' . (gd_info()['WebP Support'] ?? 0)
                        . ' WBMP:' . gd_info()['WBMP Support']
                        . ' XBM:' . gd_info()['XBM Support'];
                }
                $exifToolBinary = env()['CHEVERETO_BINARY_EXIFTOOL'] ?? '';
                $exifToolContent = '<i class="fas fa-camera"></i> ExifTool bin:';
                if ($exifToolBinary !== '') {
                    $exifToolContent .= $exifToolBinary;

                    try {
                        $exifTool = new ExifTool(env()['CHEVERETO_BINARY_EXIFTOOL']);
                        $exifToolContent .= '<br>version ' . $exifTool->version();
                    } catch (Throwable $e) {
                        $exifToolContent .= '<br><span class="color-fail"><i class="fas fa-warning"></i> ' . $e->getMessage() . '</span>';
                    }
                } else {
                    $exifToolContent .= ' <span class="color-fail"><i class="fas fa-warning"></i> ' . _s('Not configured') . '</span>';
                }
                $exifTranBinary = env()['CHEVERETO_BINARY_EXIFTRAN'] ?? '';
                $exifTranContent = '<i class="fas fa-camera"></i> ExifTran bin: ';
                if ($exifTranBinary !== '') {
                    $exifTranContent .= $exifTranBinary;

                    try {
                        new ExifTran($exifTranBinary);
                    } catch (RuntimeException $e) {
                        $exifTranContent .= '<br><span class="color-fail"><i class="fas fa-warning"></i> ' . $e->getMessage() . '</span>';
                    }
                } else {
                    $exifTranContent .= ' <span class="color-fail"><i class="fas fa-warning"></i> ' . _s('Not configured') . '</span>';
                }
                $mysqlVersion = $db->getAttr(PDO::ATTR_SERVER_VERSION);
                $db->closeCursor();
                $mysqlServerInfo = $db->getAttr(PDO::ATTR_SERVER_INFO);
                $redisVersion = _s('Disabled');
                if (Cache::isEnabled()) {
                    $redisInfo = Cache::instance()->redis()->info();
                    $redisVersion = 'Redis v' . $redisInfo['redis_version'];
                }
                $phpIniLoaded = php_ini_loaded_file();
                $phpIniFiles = php_ini_scanned_files() ?: 'N/A';
                $phpIniFiles = explode(',', $phpIniFiles);
                if ($phpIniLoaded) {
                    array_unshift($phpIniFiles, $phpIniLoaded);
                }
                $phpIniFiles = array_map(function ($v) {
                    return '<div data-click="select-all">' . $v . '</div>';
                }, $phpIniFiles);
                $phpIniFiles = implode('', $phpIniFiles);
                $system_values_more = [
                    'cli' => [
                        'label' => 'CLI',
                        'content' => '<i class="fas fa-terminal"></i> <span data-click="select-all">' . PATH_PUBLIC . 'app/bin/cli</span>',
                    ],
                    'cron' => [
                        'label' => _s('Cron last ran'),
                        'content' => '<i class="fas fa-clock"></i> ' . $cron_last_ran . ' UTC' . $cronRemark,
                    ],
                    'error_log' => [
                        'label' => 'Error log',
                        'content' => '<i class="fas fa-scroll"></i> <span data-click="select-all">' . Config::system()->errorLog() . '</span>' . $errorLogRemark,
                    ],
                    'server' => [
                        'label' => _s('Server'),
                        'content' => '<i class="fas fa-layer-group"></i> '
                            . (
                                (server()['SERVER_SOFTWARE'] ?? '🐍')
                            . ' ~ ' . gethostname()
                            . '<br>'
                            . PHP_OS
                            . '/'
                            . PHP_SAPI
                            . ((env()['CHEVERETO_SERVICING'] ?? null) === 'docker'
                                ? ' <span class="fab fa-docker"></span> Docker'
                                : '')
                            ),
                    ],
                    'mysql' => [
                        'label' => 'MySQL',
                        'content' => '<i class="fas fa-database"></i> '
                            . $mysqlVersion
                            . '<br>'
                            . $mysqlServerInfo,
                    ],
                    'cache' => [
                        'label' => 'Cache',
                        'content' => '<i class="fas fa-database"></i> '
                            . $redisVersion,
                    ],
                    'php_version' => [
                        'label' => _s('PHP version'),
                        'content' => '<span class="fab fa-php"></span> '
                            . PHP_VERSION
                            . $phpIniFiles,
                    ],
                    'file_uploads' => [
                        'label' => _s('File uploads'),
                        'content' => (int) ini_get('file_uploads') === 1
                            ? '<i class="fas fa-check-circle"></i> ' . _s('Enabled')
                            : '<i class="fas fa-times color-fail"></i> ' . _s('Disabled'),
                    ],
                    'max_execution_time' => [
                        'label' => _s('Max. execution time'),
                        'content' => '<i class="fas fa-stopwatch"></i> ' . strtr(_n('%d second', '%d seconds', ini_get('max_execution_time')), [
                            '%d' => ini_get('max_execution_time'),
                        ]),
                    ],
                    'memory_limit' => [
                        'label' => _s('Memory limit'),
                        'content' => '<i class="fas fa-memory"></i> ' . format_bytes(get_ini_bytes(ini_get('memory_limit'))),
                    ],
                    'graphics' => [
                        'label' => _s('Graphics library'),
                        'content' => $graphicsLibraryContent,
                    ],
                    'exiftool' => [
                        'label' => 'ExifTool',
                        'content' => $exifToolContent,
                    ],
                    'exiftran' => [
                        'label' => 'ExifTran',
                        'content' => $exifTranContent,
                    ],
                    'ffmpeg' => [
                        'label' => 'FFmpeg',
                        'content' => $ffmpegContent,
                    ],
                ];
                $openBasedir = ini_get('open_basedir');
                if ($openBasedir) {
                    $system_values_more['open_basedir'] = [
                        'label' => 'open_basedir',
                        'content' => '<span class="color-fail"><i class="fas fa-warning"></i> '
                            . $openBasedir
                            . '</span> <a href="https://www.php.net/manual/en/ini.core.php#ini.open-basedir" target="_blank">open_basedir</a>',
                    ];
                }
                $missingFunctions = [
                    'proc_open' => ! function_exists('proc_open'),
                    'proc_close' => ! function_exists('proc_close'),
                ];
                $missingFunctions = array_filter($missingFunctions);
                if ($missingFunctions) {
                    $system_values_more['disable_functions'] = [
                        'label' => 'disable_functions',
                        'content' => '<span class="color-fail"><i class="fas fa-warning"></i> '
                            . implode(', ', array_keys($missingFunctions))
                            . '</span> <a href="https://www.php.net/manual/en/ini.core.php#ini.disable-functions" target="_blank">disable_functions</a>',
                    ];
                }
                $pos = array_search('upload_max_filesize', array_keys($system_values), true);
                array_splice($system_values, $pos, 0, $system_values_more);
            }
            $handler::setVar('system_values', $system_values);
            $handler::setVar('totals', $totals);
            $handler::setVar('totals_display', $totals_display);

            break;

        case 'settings':
            $max_request_level = ($handler->request()[1] ?? null) === 'pages'
                ? (
                    in_array($handler->request()[2] ?? null, ['edit', 'delete'], true)
                        ? 6
                        : 5
                )
                : 4;
            if ($handler->isRequestLevel($max_request_level)) {
                $handler->issueError(404);

                return;
            }
            $handler::setCond('show_submit', true);
            $settingsSectionsTitles = $settings_sections;
            $exposePaidFeatures = (bool) env()['CHEVERETO_ENABLE_EXPOSE_PAID_FEATURES'];
            foreach ($paidSettingsEnv as $k => $v) {
                $isEnabled = in_array($v[0], editionCombo()[env()['CHEVERETO_EDITION']], true);
                if ($isEnabled) {
                    continue;
                }
                array_push($paidSettings, $k);
            }
            foreach ($settings_sections as $k => $v) {
                $current = ($handler->request()[1] ?? null) ? ($handler->request()[1] === $k) : ($k === 'website');
                $isPaidSetting = in_array($k, $paidSettings, true);
                $settings_sections[$k] = [
                    'icon' => $settings_sections_icons[$k],
                    'key' => $k,
                    'label' => $v,
                    'title' => $settingsSectionsTitles[$k],
                    'url' => get_base_url($route_prefix . '/settings/' . $k),
                    'current' => $current,
                    'isPaid' => $isPaidSetting,
                    'edition' => $isPaidSetting ? $paidSettingsEnv[$k][0] : null,
                ];
                if ($current) {
                    $handler::setVar('settings', $settings_sections[$k]);
                    if (in_array($k, ['categories', 'ip-bans', 'upload-storage'], true)) {
                        $handler::setCond('show_submit', false);
                    }
                }
            }
            if (! empty($handler->request()[1]) && ! array_key_exists($handler->request()[1], $settings_sections)) {
                $handler->issueError(404);

                return;
            }
            $paidRank = function (array $section) use ($paidSettingsEnv): int {
                if (! $section['isPaid']) {
                    return 0;
                }

                return $paidSettingsEnv[$section['key']][0] === 'lite' ? 1 : 2;
            };
            uasort($settings_sections, function ($a, $b) use ($paidRank) {
                return [$paidRank($a), strcoll($a['title'], $b['title'])]
                    <=> [$paidRank($b), 0];
            });
            $handler::setVar('settings_menu', $settings_sections);
            $loginProviderFields = [];
            foreach (Login::getProviders('all') as $name => $provider) {
                if ($name === 'apple') {
                    continue;
                }
                $loginProviderFields[] = [
                    'id' => $name,
                    't' => $provider['label'],
                    'd' => '',
                ];
                $loginProviderFields[] = [
                    'id' => $name . '_id',
                    't' => $provider['label'] . ' ' . _s('%s id', _s('Application')),
                    'd' => '',
                ];
                $loginProviderFields[] = [
                    'id' => $name . '_secret',
                    't' => $provider['label'] . ' ' . _s('%s secret', _s('Application')),
                    'd' => '',
                ];
            }
            $storageApiNames = implode(' · ', array_column(StorageApis::getEnabled(), 'name'));
            $imageFormats = Upload::getAvailableImageFormats();
            $handler::setVar('settings_search', SettingsSearch::index(
                $settings_sections,
                PATH_PUBLIC_LEGACY_THEME . 'views/dashboard/settings/',
                [
                    'login-providers' => $loginProviderFields,
                    'site-storage' => [
                        [
                            'id' => 'form-storage-api_id',
                            't' => _s('API'),
                            'd' => '',
                            'o' => $storageApiNames,
                        ],
                    ],
                    'upload-storage' => [
                        [
                            'id' => '',
                            't' => _s('Add storage'),
                            'd' => '',
                            'o' => $storageApiNames,
                        ],
                    ],
                    'file-uploads' => [
                        [
                            'id' => 'image_format_enable[' . $imageFormats[0] . ']',
                            't' => _s('Enabled file extensions'),
                            'd' => _s('Only checked file extensions will be allowed to be uploaded.'),
                            'o' => implode(' · ', array_map(
                                fn (string $format) => '.' . strtolower($format),
                                $imageFormats
                            )),
                        ],
                    ],
                ]
            ));
            if (isset($handler->request()[1])) {
                $requestSetting = $handler->request()[1];
                if (in_array($requestSetting, $paidSettings, true)) {
                    if ($POST !== []) {
                        $handler->issueError(403);

                        return;
                    }
                    if (isset($handler->request()[2])) {
                        $handler->issueError(404);

                        return;
                    }
                    $handler::setCond('settings_paid', true);
                    $handler::setCond('show_submit', false);
                }
                switch ($requestSetting) {
                    case 'homepage':
                        if ((get()['action'] ?? '') === 'delete-cover' && isset(get()['cover'])) {
                            if (! (bool) (env()['CHEVERETO_ENABLE_HOMEPAGE_CUSTOM'] ?? true)) {
                                $handler->issueError(403);

                                return;
                            }
                            if (! $handler::checkCSRFToken()) {
                                $handler->issueError(403);

                                return;
                            }
                            $cover_index = get()['cover'] - 1;
                            $homecovers = getSetting('homepage_cover_images');
                            $cover_target = $homecovers[$cover_index];
                            if (! is_integer(get()['cover']) || ! isset($cover_target)) {
                                $is_error = true;
                                $error_message = _s('Request denied');
                            }
                            if (is_array($homecovers) && count($homecovers) === 1) {
                                $is_error = true;
                                $input_errors[sprintf('homepage_cover_image_%s', $cover_index)] = _s("Can't delete all homepage cover images");
                            }
                            if (! $is_error) {
                                // Try to delete the image (disk)
                                if (! starts_with('default/', $cover_target['basename'])) {
                                    $cover_file = PATH_PUBLIC_CONTENT_IMAGES_SYSTEM . $cover_target['basename'];
                                    $storagePath = ltrim(absolute_to_relative($cover_file), '/');
                                    AssetStorage::deleteFiles([
                                        'key' => $storagePath,
                                    ]);
                                }
                                unset($homecovers[$cover_index]);
                                $homecovers = array_values($homecovers);
                                $homecovers_db = [];
                                foreach ($homecovers as $v) {
                                    $homecovers_db[] = $v['basename'];
                                }
                                Settings::update([
                                    'homepage_cover_image' => implode(',', $homecovers_db),
                                ]);
                                sessionVar()->put('is_changed', true);
                                headersNoCache();
                                redirect('dashboard/settings/homepage', 302);
                            }
                        }
                        if (session()['is_changed'] ?? false) {
                            $is_changed = true;
                            $changed_message = _s('Homepage cover image deleted');
                            sessionVar()->remove('is_changed');
                        }

                        break;

                    case 'tools':
                        $handler::setCond('show_submit', false);

                        break;

                    case 'upload-storage':
                        $disk_used_all = Stat::getTotals()['disk_used'];
                        $disk_used_external = DB::queryFetchSingle('SELECT SUM(storage_space_used) space_used FROM ' . DB::getTable('storages') . ';')['space_used'];
                        $storage_usage = [
                            'local' => [
                                'label' => _s('Local'),
                                'bytes' => max(0, $disk_used_all - $disk_used_external),
                            ],
                            'external' => [
                                'label' => _s('External'),
                                'bytes' => $disk_used_external,
                            ],
                        ];
                        $storage_usage['all'] = [
                            'label' => _s('All'),
                            'bytes' => $storage_usage['local']['bytes'] + $storage_usage['external']['bytes'],
                        ];
                        foreach ($storage_usage as $k => &$v) {
                            if (empty($v['bytes'])) {
                                $v['bytes'] = 0;
                            }
                            $v['link'] = '<a class="btn btn-small default" href="' . get_base_url('search/images/?q=storage:' . $k) . '" target="_blank"><i class="fas fa-search margin-right-5"></i>' . _s('Search') . '</a>';
                            $v['formatted_size'] = format_bytes($v['bytes'], 2);
                        }

                        $handler::setVar('storage_usage', $storage_usage);

                        break;

                    case 'pages':
                        $settings_pages = [];
                        // Check the sub-request
                        if (isset($handler->request()[2])) {
                            switch ($handler->request()[2]) {
                                case 'add':
                                    $settings_pages['title'] = _s('Add page');
                                    $settings_pages['doing'] = 'add';
                                    $pagesCount = Page::countAll();
                                    $maxPages = (int) envTrialAware()['CHEVERETO_MAX_PAGES'];
                                    if ($maxPages !== 0) {
                                        if ($pagesCount >= $maxPages) {
                                            $is_error = true;
                                            $error_title = _s('Quota limit reached');
                                            $error_message = _s(
                                                'Maximum number of pages allowed reached (limit %s).' . trialAwareLabel(),
                                                $maxPages
                                            );
                                            $handler::setVar('error_title', $error_title);
                                            $handler::setVar('error_message', $error_message);
                                            $handler->setTemplate('error');

                                            return;
                                        }
                                    }

                                    break;
                                case 'edit':
                                case 'delete':
                                    if (! filter_var($handler->request()[3], FILTER_VALIDATE_INT)) {
                                        $handler->issueError(404);

                                        return;
                                    }
                                    $page = Page::getSingle($handler->request()[3], 'id');
                                    if ($page) {
                                        // Workaround for default pages
                                        if (starts_with('default/', $page['file_path'] ?? '')) {
                                            $page['file_path'] = null;
                                        }
                                    } else {
                                        $handler->issueError(404);

                                        return;
                                    }
                                    $handler::setvar('page', $page);
                                    if ($handler->request()[2] === 'edit') {
                                        $settings_pages['title'] = '<i class="fas fa-edit"></i> ' . _s('Edit page ID %s', $page['id']);
                                        $settings_pages['doing'] = 'edit';
                                        if (session()['dashboard_page_added'] ?? false) {
                                            if (isset(session()['dashboard_page_added']['id'])
                                                && session()['dashboard_page_added']['id'] == $page['id']
                                            ) {
                                                $is_changed = true;
                                                $changed_message = _s('The page has been added successfully.');
                                            }
                                            sessionVar()->remove('dashboard_page_added');
                                        }
                                    }
                                    if ($handler->request()[2] === 'delete') {
                                        if (! $handler::checkCSRFToken()) {
                                            $handler->issueError(403);

                                            return;
                                        }
                                        Page::delete($page);
                                        sessionVar()->put('dashboard_page_deleted', [
                                            'id' => $page['id'],
                                        ]);
                                        headersNoCache();
                                        redirect('dashboard/settings/pages', 302);
                                    }

                                    break;
                                default:
                                    $handler->issueError(404);

                                    return;
                            }
                        } else {
                            $pages = Page::getAll([], [
                                'field' => 'sort_display',
                                'order' => 'asc',
                            ]);
                            $handler::setVar('pages', $pages);
                            $settings_pages['doing'] = 'listing';
                            if (session()['dashboard_page_deleted'] ?? false) {
                                $is_changed = true;
                                $changed_message = _s('The %s has been deleted.', _s('page'));
                                sessionVar()->remove('dashboard_page_deleted');
                            }
                            $handler::setCond('show_submit', false);
                        }

                        $handler::setvar('settings_pages', $settings_pages);

                        break;

                    case 'banners':
                        $stock_banners = [
                            'home' => [
                                'label' => _s('Homepage'),
                                'placements' => [
                                    'banner_home_before_title' => [
                                        'label' => _s('Before main title (%s)', _s('homepage')),
                                    ],
                                    'banner_home_after_cta' => [
                                        'label' => _s('After call to action (%s)', _s('homepage')),
                                    ],
                                    'banner_home_after_cover' => [
                                        'label' => _s('After cover (%s)', _s('homepage')),
                                    ],
                                    'banner_home_after_listing' => [
                                        'label' => _s('After listing (%s)', _s('homepage')),
                                    ],
                                ],
                            ],
                            'listing' => [
                                'label' => _s('Listings'),
                                'placements' => [
                                    'banner_listing_before_pagination' => [
                                        'label' => _s('Before pagination'),
                                    ],
                                    'banner_listing_after_pagination' => [
                                        'label' => _s('After pagination'),
                                    ],
                                ],
                            ],
                            'content' => [
                                'label' => _s('Content (image and album)'),
                                'placements' => [
                                    'banner_content_tab-about_column' => [
                                        'label' => _s('Tab about column'),
                                    ],
                                    'banner_content_before_comments' => [
                                        'label' => _s('Before comments'),
                                    ],
                                ],
                            ],
                            'image' => [
                                'label' => _s('Image page'),
                                'placements' => [
                                    'banner_image_image-viewer_top' => [
                                        'label' => _s('Inside viewer top (%s)', _s('image page')),
                                    ],
                                    'banner_image_image-viewer_foot' => [
                                        'label' => _s('Inside viewer foot (%s)', _s('image page')),
                                    ],
                                    'banner_image_after_image-viewer' => [
                                        'label' => _s('After image viewer (%s)', _s('image page')),
                                    ],
                                    'banner_image_before_header' => [
                                        'label' => _s('Before header (%s)', _s('image page')),
                                    ],
                                    'banner_image_after_header' => [
                                        'label' => _s('After header (%s)', _s('image page')),
                                    ],
                                    'banner_image_footer' => [
                                        'label' => _s('Footer (%s)', _s('image page')),
                                    ],
                                ],
                            ],
                            'album' => [
                                'label' => _s('Album page'),
                                'placements' => [
                                    'banner_album_before_header' => [
                                        'label' => _s('Before header (%s)', _s('album page')),
                                    ],
                                    'banner_album_after_header' => [
                                        'label' => _s('After header (%s)', _s('album page')),
                                    ],
                                ],
                            ],
                            'user' => [
                                'label' => _s('User profile page'),
                                'placements' => [
                                    'banner_user_after_top' => [
                                        'label' => _s('After top (%s)', _s('user profile page')),
                                    ],
                                    'banner_user_before_listing' => [
                                        'label' => _s('Before listing (%s)', _s('user profile page')),
                                    ],
                                ],
                            ],
                            'explore' => [
                                'label' => _s('Explore page'),
                                'placements' => [
                                    'banner_explore_after_top' => [
                                        'label' => _s('After top (%s)', _s('explore page')),
                                    ],
                                ],
                            ],
                        ];
                        $banners = [];
                        foreach ($stock_banners as $k => $stock_group) {
                            $banners[$k] = $stock_group;
                            $group_nsfw = [
                                'label' => $stock_group['label'] . ' [' . _s('NSFW') . ']',
                                'placements' => [],
                            ];
                            foreach ($stock_group['placements'] as $id => $placement) {
                                $group_nsfw['placements'][$id . '_nsfw'] = $placement;
                            }
                            $banners[$k . '_nsfw'] = $group_nsfw;
                        }
                        $handler::setVar('banners', $banners);

                        break;
                }
            }
            if ($POST !== []) {
                if (! headers_sent()) {
                    header('X-XSS-Protection: 0');
                }
                if (isset($POST['homepage_uids'])) {
                    $parts = explode(',', trim(preg_replace(['/\s+/', '/,+/'], ['', ','], $POST['homepage_uids']), ','));
                    $POST['homepage_uids'] = array_values(array_unique(array_map(
                        static fn (string $v): int => (int) $v,
                        array_filter($parts, static fn (string $v): bool => preg_match('/^-?\d+$/', $v) === 1)
                    )));
                }
                if (isset($POST['website_mode']) && $POST['website_mode'] === 'personal') {
                    $POST['website_mode_personal_routing'] = get_regex_match(
                        Settings::ROUTING_REGEX,
                        $POST['website_mode_personal_routing'],
                        '#',
                        1
                    );

                    if (! check_value($POST['website_mode_personal_routing'])) {
                        $POST['website_mode_personal_routing'] = '/';
                    }
                }
                if (! empty($POST['homepage_cta_fn_extra'])) {
                    $POST['homepage_cta_fn_extra'] = trim($POST['homepage_cta_fn_extra']);
                }
                foreach (['phone', 'phablet', 'laptop', 'desktop'] as $k) {
                    if (isset($POST['listing_columns_' . $k])) {
                        $key = 'listing_columns_' . $k;
                        $val = $POST[$key];
                        $POST[$key] = (filter_var($val, FILTER_VALIDATE_INT) && $val > 0) ? $val : get_chv_default_setting($key);
                    }
                }
                if (($handler->request()[1] ?? null) === 'pages') {
                    if (Config::enabled()->phpPages()) {
                        $page_file_path_clean = trim(sanitize_relative_path($POST['page_file_path']), '/');
                        $POST['page_file_path'] = str_replace('default/', '', $page_file_path_clean);
                        $POST['page_file_path_absolute'] = Page::getPath($POST['page_file_path']);
                    }
                    if (! filter_var($POST['page_sort_display'], FILTER_VALIDATE_INT)) {
                        $POST['page_sort_display'] = null;
                    }
                    if (isset($POST['page_type']) && $POST['page_type'] === 'internal') {
                        if (! $POST['page_is_active']) {
                            $POST['page_is_link_visible'] = '0';
                        }
                    } else {
                        $POST['page_is_link_visible'] = $POST['page_is_active'];
                    }
                    $handler::updateVar('safe_post', [
                        'page_is_active' => $POST['page_is_active'],
                        'page_is_link_visible' => $POST['page_is_link_visible'],
                        // 'page_file_path_absolute' => $POST['page_file_path_absolute'],
                    ]);
                }
                $mailApis = [
                    '',
                    'smtp',
                    'ahasend',
                    'ses',
                    'azure',
                    'brevo',
                    'infobip',
                    'mailgun',
                    'mailjet',
                    'mailomat',
                    'mailpace',
                    'mailersend',
                    'mailtrap',
                    'mandrill',
                    'microsoftgraph',
                    'postal',
                    'postmark',
                    'resend',
                    'scaleway',
                    'sendgrid',
                    'sweego',
                ];
                if (env()['CHEVERETO_SERVICING'] !== 'docker') {
                    $mailApis[] = 'mail';
                }
                if ((env()['CHEVERETO_ENVIRONMENT'] ?? '') === 'dev') {
                    $mailApis[] = 'null';
                }
                $routeErrorMessage = _s('Only alphanumeric, hyphen and underscore characters are allowed');
                $validations = [
                    'website_name' => [
                        'validate' => isset($POST['website_name']),
                        'error_msg' => _s('Invalid website name'),
                    ],
                    'default_language' => [
                        'validate' => isset($POST['default_language']) && is_available_language($POST['default_language']),
                        'error_msg' => _s('Invalid language'),
                    ],
                    'default_timezone' => [
                        'validate' => isset($POST['default_timezone']) && is_valid_timezone($POST['default_timezone']),
                        'error_msg' => _s('Invalid timezone'),
                    ],
                    'listing_items_per_page' => [
                        'validate' => isset($POST['listing_items_per_page']) && is_integer($POST['listing_items_per_page']),
                        'error_msg' => _s('Invalid value: %s', $POST['listing_items_per_page'] ?? ''),
                    ],
                    'explore_albums_min_image_count' => [
                        'validate' => isset($POST['explore_albums_min_image_count']) && is_integer($POST['explore_albums_min_image_count']),
                        'error_msg' => _s('Invalid value: %s', $POST['explore_albums_min_image_count'] ?? ''),
                    ],
                    'upload_threads' => [
                        'validate' => isset($POST['upload_threads']) && is_integer($POST['upload_threads']),
                        'error_msg' => _s('Invalid value: %s', $POST['upload_threads'] ?? ''),
                    ],
                    'upload_storage_mode' => [
                        'validate' => isset($POST['upload_storage_mode']) && in_array($POST['upload_storage_mode'], ['datefolder', 'direct'], true),
                        'error_msg' => _s('Invalid upload storage mode'),
                    ],
                    'upload_filenaming' => [
                        'validate' => isset($POST['upload_filenaming']) && in_array($POST['upload_filenaming'], ['original', 'random', 'mixed', 'id'], true),
                        'error_msg' => _s('Invalid upload filenaming'),
                    ],
                    'upload_thumb_width' => [
                        'validate' => isset($POST['upload_thumb_width']) && is_integer($POST['upload_thumb_width']),
                        'error_msg' => _s('Invalid thumb width'),
                    ],
                    'upload_thumb_height' => [
                        'validate' => isset($POST['upload_thumb_height']) && is_integer($POST['upload_thumb_height']),
                        'error_msg' => _s('Invalid thumb height'),
                    ],
                    'upload_medium_size' => [
                        'validate' => isset($POST['upload_medium_size']) && is_integer($POST['upload_medium_size']),
                        'error_msg' => _s('Invalid medium size'),
                    ],
                    'watermark_percentage' => [
                        'validate' => isset($POST['watermark_percentage']) && is_integer($POST['watermark_percentage']),
                        'error_msg' => _s('Invalid watermark percentage'),
                    ],
                    'watermark_opacity' => [
                        'validate' => isset($POST['watermark_opacity']) && is_integer($POST['watermark_opacity']),
                        'error_msg' => _s('Invalid watermark opacity'),
                    ],
                    'theme' => [
                        'validate' => isset($POST['theme'])
                            && $handler::isValidPathSegment($POST['theme'])
                            && is_dir(PATH_PUBLIC_CONTENT_LEGACY_THEMES . $POST['theme']),
                        'error_msg' => _s('Invalid theme'),
                    ],
                    'theme_logo_height' => [
                        'validate' => empty($POST['theme_logo_height']) ? (true) : is_integer($POST['theme_logo_height']),
                        'error_msg' => _s('Invalid value'),
                    ],
                    'theme_font' => [
                        'validate' => isset($POST['theme_font']) && in_array(
                            $POST['theme_font'],
                            array_keys($handler::var('fonts')->get()),
                            false
                        ),
                        'error_msg' => _s('Invalid %s', _s('font')),
                    ],
                    'theme_palette' => [
                        'validate' => isset($POST['theme_palette']) && in_array(
                            $POST['theme_palette'],
                            array_keys($handler::var('palettes')->get()),
                            false
                        ),
                        'error_msg' => _s('Invalid %s', _s('palette')),
                    ],
                    'theme_image_listing_sizing' => [
                        'validate' => isset($POST['theme_image_listing_sizing']) && in_array($POST['theme_image_listing_sizing'], ['fluid', 'fixed'], true),
                        'error_msg' => _s('Invalid theme image listing size'),
                    ],
                    'homepage_uids' => [
                        'validate' => empty($POST['homepage_uids'])
                            ? true
                            : is_array($POST['homepage_uids']),
                        'error_msg' => _s('Invalid user id'),
                    ],
                    'email_mode' => [
                        'validate' => isset($POST['email_mode']) && in_array($POST['email_mode'], $mailApis, true),
                        'error_msg' => _s('Invalid email mode'),
                    ],
                    'website_mode' => [
                        'validate' => isset($POST['website_mode']) && in_array($POST['website_mode'], ['community', 'personal'], true),
                        'error_msg' => _s('Invalid website mode'),
                    ],
                    'website_mode_personal_uid' => [
                        'validate' => isset($POST['website_mode'], $POST['website_mode_personal_uid']) && $POST['website_mode'] === 'personal' ? (is_integer($POST['website_mode_personal_uid'])) : true,
                        'error_msg' => _s('Invalid personal mode user ID'),
                    ],
                    'website_mode_personal_routing' => [
                        'validate' => isset($POST['website_mode'], $POST['website_mode_personal_routing']) && $POST['website_mode'] === 'personal' ? ! is_route_available($POST['website_mode_personal_routing']) : true,
                        'error_msg' => _s('Invalid or reserved route'),
                    ],
                    'website_privacy_mode' => [
                        'validate' => isset($POST['website_privacy_mode']) && in_array($POST['website_privacy_mode'], ['public', 'private'], true),
                        'error_msg' => _s('Invalid website privacy mode'),
                    ],
                    'website_content_privacy_mode' => [
                        'validate' => isset($POST['website_content_privacy_mode']) && in_array($POST['website_content_privacy_mode'], ['default', 'private', 'private_but_link'], true),
                        'error_msg' => _s('Invalid website content privacy mode'),
                    ],
                    'homepage_style' => [
                        'validate' => isset($POST['homepage_style']) && in_array($POST['homepage_style'], ['landing', 'split', 'route_explore', 'route_upload'], true),
                        'error_msg' => _s('Invalid homepage style'),
                    ],
                    'homepage_cta_color' => [
                        'validate' => isset($POST['homepage_cta_color']) && in_array($POST['homepage_cta_color'], Settings::AVAILABLE_BUTTON_COLORS, false),
                        'error_msg' => _s('Invalid homepage call to action button color'),
                    ],
                    'homepage_cta_fn' => [
                        'validate' => (isset($POST['homepage_style'], $POST['homepage_cta_fn'])
                            ? ($POST['homepage_style'] === 'route_explore' ? true : in_array($POST['homepage_cta_fn'], ['cta-upload', 'cta-link'], true))
                            : false),
                        'error_msg' => _s('Invalid homepage call to action functionality'),
                    ],
                    'page_title' => [
                        'validate' => ! empty($POST['page_title']),
                        'error_msg' => _s('Invalid title'),
                    ],
                    'page_is_active' => [
                        'validate' => isset($POST['page_is_active']) && in_array($POST['page_is_active'], ['1', '0'], true),
                        'error_msg' => _s('Invalid status'),
                    ],
                    'page_type' => [
                        'validate' => isset($POST['page_type']) && in_array($POST['page_type'], ['internal', 'link'], true),
                        'error_msg' => _s('Invalid type'),
                    ],
                    'page_is_link_visible' => [
                        'validate' => isset($POST['page_type'], $POST['page_is_link_visible']) && $POST['page_type'] === 'internal'
                            ? in_array($POST['page_is_link_visible'], ['1', '0'], true)
                            : true,
                        'error_msg' => _s('Invalid visibility'),
                    ],
                    'page_internal' => [
                        'validate' => isset($POST['page_type'], $POST['page_internal']) && ($POST['page_type'] === 'internal' && $POST['page_internal']) ? in_array($POST['page_internal'], ['tos', 'privacy', 'contact'], true) : true,
                        'error_msg' => _s('Invalid internal type'),
                    ],
                    'page_attr_target' => [
                        'validate' => isset($POST['page_attr_target']) && in_array($POST['page_attr_target'], ['_self', '_blank'], true),
                        'error_msg' => _s('Invalid target attribute'),
                    ],
                    'page_attr_rel' => [
                        'validate' => empty($POST['page_attr_rel']) ? true : preg_match('/^[\w\s\-]+$/', $POST['page_attr_rel']),
                        'error_msg' => _s('Invalid rel attribute'),
                    ],
                    'page_icon' => [
                        'validate' => empty($POST['page_icon']) ? true : preg_match('/^[\w\s\-]+$/', $POST['page_icon']),
                        'error_msg' => _s('Invalid icon'),
                    ],
                    'page_url_key' => [
                        'validate' => isset($POST['page_type'], $POST['page_url_key']) && $POST['page_type'] === 'internal' ? preg_match('/^[\w\-\_\/]+$/', $POST['page_url_key']) : true,
                        'error_msg' => _s('Invalid URL key'),
                    ],
                    'page_link_url' => [
                        'validate' => isset($POST['page_type'], $POST['page_link_url']) && $POST['page_type'] === 'link' ? is_url_web($POST['page_link_url']) : true,
                        'error_msg' => _s('Invalid link URL'),
                    ],
                    'user_minimum_age' => [
                        'validate' => isset($POST['user_minimum_age']) && $POST['user_minimum_age'] !== '' ? is_integer($POST['user_minimum_age']) : true,
                        'error_msg' => _s('Invalid user minimum age'),
                    ],
                    'route_image' => [
                        'validate' => isset($POST['route_image'])
                            && PCRE::RouteName->regex()->match($POST['route_image']),
                        'error_msg' => $routeErrorMessage,
                    ],
                    'route_album' => [
                        'validate' => isset($POST['route_album'])
                            && PCRE::RouteName->regex()->match($POST['route_album']),
                        'error_msg' => $routeErrorMessage,
                    ],
                    'route_user' => [
                        'validate' => isset($POST['route_user'])
                            && PCRE::RouteName->regex()->match($POST['route_user']),
                        'error_msg' => $routeErrorMessage,
                    ],
                    'route_video' => [
                        'validate' => isset($POST['route_video'])
                            && PCRE::RouteName->regex()->match($POST['route_video']),
                        'error_msg' => $routeErrorMessage,
                    ],
                    'route_audio' => [
                        'validate' => isset($POST['route_audio'])
                            && PCRE::RouteName->regex()->match($POST['route_audio']),
                        'error_msg' => $routeErrorMessage,
                    ],
                    'image_load_max_filesize_mb' => [
                        'validate' => isset($POST['image_load_max_filesize_mb']) && $POST['image_load_max_filesize_mb'] !== '' ? is_numeric($POST['image_load_max_filesize_mb']) : true,
                        'error_msg' => _s('Invalid value: %s', $POST['image_load_max_filesize_mb'] ?? ''),
                    ],
                    'upload_max_image_width' => [
                        'validate' => isset($POST['upload_max_image_width']) && is_integer($POST['upload_max_image_width']),
                        'error_msg' => _s('Invalid value: %s', $POST['upload_max_image_width'] ?? ''),
                    ],
                    'upload_max_image_height' => [
                        'validate' => isset($POST['upload_max_image_height']) && is_integer($POST['upload_max_image_height']),
                        'error_msg' => _s('Invalid value: %s', $POST['upload_max_image_height'] ?? ''),
                    ],
                    'auto_delete_guest_uploads' => [
                        'validate' => ($POST['auto_delete_guest_uploads'] ?? '') !== ''
                            ? array_key_exists($POST['auto_delete_guest_uploads'], ImageService::getAvailableExpirations())
                            : true,
                        'error_msg' => _s('Invalid value: %s', $POST['auto_delete_guest_uploads'] ?? 'empty string'),
                    ],
                    'sdk_pup_url' => [
                        'validate' => isset($POST['sdk_pup_url']) && $POST['sdk_pup_url'] ? is_url_web($POST['sdk_pup_url']) : true,
                        'error_msg' => _s('Invalid URL'),
                    ],
                    'manual_user_url' => [
                        'validate' => isset($POST['manual_user_url']) && $POST['manual_user_url'] ? is_url_web($POST['manual_user_url']) : true,
                        'error_msg' => _s('Invalid URL'),
                    ],
                    'manual_admin_url' => [
                        'validate' => isset($POST['manual_admin_url']) && $POST['manual_admin_url'] ? is_url_web($POST['manual_admin_url']) : true,
                        'error_msg' => _s('Invalid URL'),
                    ],
                    'akismet_api_key' => [
                        'validate' => intval($POST['akismet'] ?? 0) === 1 && isset($POST['akismet_api_key'])
                            ? $POST['akismet_api_key'] !== ''
                            : true,
                        'error_msg' => _s('Invalid key'),
                    ],
                    'root_route' => [
                        'validate' => ! isset($POST['root_route'])
                            || in_array($POST['root_route'], ['image', 'album', 'user'], true),
                        'error_msg' => _s('Invalid value'),
                    ],
                ];
                if (Config::enabled()->phpPages()) {
                    $validations['page_file_path'] = [
                        'validate' => isset($POST['page_type'], $POST['page_file_path']) && $POST['page_type'] === 'internal' ? preg_match('/^[\w\-\_\/]+\.html|php$/', $POST['page_file_path']) : true,
                        'error_msg' => _s('Invalid file path'),
                    ];
                }
                $customRoutes = [];
                foreach (['image', 'album', 'user', 'video', 'audio'] as $test) {
                    $tryValue = $POST['route_' . $test] ?? null;
                    if ($tryValue !== null) {
                        if (in_array($tryValue, $customRoutes, true)) {
                            $validations['route_' . $test] = [
                                'validate' => false,
                                'error_msg' => _s("Routes can't be the same"),
                            ];
                        } else {
                            $customRoutes[] = $tryValue;
                        }
                    }
                }
                if (($handler->request()[1] ?? null) === 'login-providers') {
                    $loginProviders = Login::getProviders('all');
                    foreach ($loginProviders as $providerName => $provider) {
                        $validate = in_array($POST[$providerName] ?? null, ['0', '1'], true);
                        if (! $validate) {
                            $validations[$v] = [
                                'validate' => false,
                            ];

                            continue;
                        }
                        $stored = [
                            'key_id' => $provider['key_id'] ?? '',
                            'key_secret' => $provider['key_secret'] ?? '',
                            'is_enabled' => $provider['is_enabled'],
                        ];
                        $compare = [
                            'key_id' => $POST[$providerName . '_id'] ?? '',
                            'key_secret' => $POST[$providerName . '_secret'] ?? '',
                            'is_enabled' => (bool) ($POST[$providerName] ?? false),
                        ];
                        if ($stored !== $compare) {
                            Login::updateProvider($providerName, $compare);
                            $providersChange[] = $providerName;
                        }
                    }
                }
                if (env()['CHEVERETO_ENABLE_LOCAL_STORAGE'] === '1'
                    && isset($POST['upload_image_path'])
                ) {
                    $image_path = PATH_PUBLIC . $POST['upload_image_path'];
                    if (! file_exists($image_path)) {
                        $validations['upload_image_path'] = [
                            'validate' => false,
                            'error_msg' => _s('Invalid upload image path'),
                        ];
                    }
                }
                if (isset($POST['homepage_style'])
                    && $POST['homepage_style'] !== 'route_explore'
                    && ($POST['homepage_cta_fn'] ?? null) === 'cta-link'
                    && ! is_url($POST['homepage_cta_fn_extra'] ?? '')
                ) {
                    if (! empty($POST['homepage_cta_fn_extra'])) {
                        $POST['homepage_cta_fn_extra'] = rtrim(sanitize_relative_path($POST['homepage_cta_fn_extra']), '/');
                        $POST['homepage_cta_fn_extra'] = get_regex_match(
                            Settings::ROUTING_REGEX_PATH,
                            $POST['homepage_cta_fn_extra'],
                            '#',
                            1
                        );
                    } else {
                        $validations['homepage_cta_fn_extra'] = [
                            'validate' => false,
                            'error_msg' => _s('Invalid call to action URL'),
                        ];
                    }
                }
                foreach (
                    [
                        'upload_max_filesize_mb',
                        'upload_max_filesize_mb_guest',
                        'user_image_avatar_max_filesize_mb',
                        'user_image_background_max_filesize_mb',
                    ] as $k) {
                    unset($error_max_filesize);
                    if (isset($POST[$k])) {
                        if (! is_numeric($POST[$k]) || $POST[$k] == 0) {
                            $error_max_filesize = _s('Invalid value');
                        }
                        $validations[$k] = [
                            'validate' => ! isset($error_max_filesize),
                            'error_msg' => $error_max_filesize ?? '',
                        ];
                    }
                }
                foreach (['image', 'album', 'user', 'video', 'audio'] as $k) {
                    $route = 'route_' . $k;
                    if (! isset($POST[$route]) || ! $validations[$route]['validate']) {
                        continue;
                    }
                    if (file_exists(PATH_PUBLIC . $POST[$route])) {
                        $validations[$route] = [
                            'validate' => false,
                            'error_msg' => _s("Can't map %m to an existing folder (%f)", [
                                '%m' => '/' . $k,
                                '%f' => '/' . $POST[$route],
                            ]),
                        ];

                        continue;
                    }
                    if (isset($POST[$route]) && $POST[$route] !== $k && $validations[$route]['validate']) {
                        if (is_route_available($POST[$route])) {
                            $validations[$route] = [
                                'validate' => false,
                                'error_msg' => _s("Can't map %m to an existing route (%r)", [
                                    '%m' => '/' . $k,
                                    '%r' => '/' . $POST[$route],
                                ]),
                            ];
                        } else {
                            $user_exists = UserService::getSingle($POST[$route], 'username', false);
                            if ($user_exists !== []) {
                                $validations[$route] = [
                                    'validate' => false,
                                    'error_msg' => _s("Can't map %m to %r (username collision)", [
                                        '%m' => '/' . $k,
                                        '%r' => '/' . $POST[$route],
                                    ]),
                                ];
                            }
                        }
                    }
                }
                if (isset($POST['image_format_enable']) && is_array($POST['image_format_enable'])) {
                    $image_format_enable = [];
                    foreach ($POST['image_format_enable'] as $v) {
                        if (in_array($v, Upload::getAvailableImageFormats(), true)) {
                            $image_format_enable[] = $v;
                        }
                    }
                    $POST['upload_enabled_image_formats'] = $image_format_enable;
                }
                if (isset($POST['default_language'])
                    && intval($POST['language_chooser_enable'] ?? 0) === 0
                    && array_key_exists($POST['default_language'], L10n::enabledLanguages())
                ) {
                    L10n::processTranslation($POST['default_language']);
                }
                if (isset($POST['languages_enable']) && is_array($POST['languages_enable'])) {
                    if (! in_array($POST['default_language'], $POST['languages_enable'], true)) {
                        $POST['languages_enable'][] = $POST['default_language'];
                    }
                    $enabled_languages = [];
                    $disabled_languages = get_available_languages();
                    $POST['languages_disable'] = [];
                    foreach ($POST['languages_enable'] as $k) {
                        if (! array_key_exists($k, get_available_languages())) {
                            continue;
                        }
                        $enabled_languages[$k] = get_available_languages()[$k];
                        unset($disabled_languages[$k]);
                    }
                    L10n::setStatic('disabled_languages', $disabled_languages);
                    L10n::setStatic('enabled_languages', $enabled_languages);
                    unset($POST['languages_enable']);
                    foreach (array_keys($disabled_languages) as $k) {
                        $POST['languages_disable'][] = $k;
                    }
                }
                if (isset($POST['website_mode'])
                    && $POST['website_mode'] === 'personal'
                    && isset($POST['website_mode_personal_routing'])
                    && isset($POST['website_mode_personal_uid'])
                ) {
                    if (intval($logged_user['id']) === intval($POST['website_mode_personal_uid'])) {
                        Login::setUserProperty('url', get_base_url($POST['website_mode_personal_routing'] !== '/' ? $POST['website_mode_personal_routing'] : ''));
                        Login::setUserProperty('url_albums', UserService::getUrlPath(Login::getUser()['url'], 'albums'));
                    } elseif (UserService::getSingle($POST['website_mode_personal_uid']) === []) { // Is a valid user id anyway?
                        $validations['website_mode_personal_uid'] = [
                            'validate' => false,
                            'error_msg' => _s('Invalid personal mode user ID'),
                        ];
                    }
                }
                $content_image_props = [];
                foreach (getSetting('homepage_cover_images') ?? [] as $k => $v) {
                    $content_image_props[] = sprintf('homepage_cover_image_%s', $k);
                }
                $content_image_props = array_merge(
                    $content_image_props,
                    [
                        'logo_vector',
                        'logo_image',
                        'favicon_image',
                        'watermark_image',
                        'consent_screen_cover_image',
                        'homepage_cover_image_add',
                    ]
                );
                $tamperedContentImageProps = false;
                foreach ($content_image_props as $k) {
                    if (array_key_exists($k, $POST)) {
                        $tamperedContentImageProps = true;
                        $validations[$k] = [
                            'validate' => false,
                            'error_msg' => _s('Invalid value'),
                        ];
                    }
                }
                if ($tamperedContentImageProps) {
                    $content_image_props = [];
                }
                if (! (bool) (env()['CHEVERETO_ENABLE_FAVICON'] ?? true)) {
                    $content_image_props = array_diff($content_image_props, ['favicon_image']);
                    $validations['favicon_image'] = [
                        'validate' => false,
                        'error_msg' => _s('This is a paid feature (%s edition)', 'Lite'),
                    ];
                }
                if (! (bool) (env()['CHEVERETO_ENABLE_UPLOAD_WATERMARK'] ?? true)) {
                    $content_image_props = array_diff($content_image_props, ['watermark_image']);
                    $validations['watermark_image'] = [
                        'validate' => false,
                        'error_msg' => _s('This is a paid feature (%s edition)', 'Lite'),
                    ];
                }
                if (! (bool) (env()['CHEVERETO_ENABLE_CONSENT_SCREEN'] ?? true)) {
                    $content_image_props = array_diff($content_image_props, ['consent_screen_cover_image']);
                    $validations['consent_screen_cover_image'] = [
                        'validate' => false,
                        'error_msg' => _s('This is a paid feature (%s edition)', 'Lite'),
                    ];
                }
                if (! (bool) (env()['CHEVERETO_ENABLE_HOMEPAGE_CUSTOM'] ?? true)) {
                    $content_image_props = array_filter(
                        $content_image_props,
                        fn (string $k) => ! str_starts_with($k, 'homepage_cover_image_')
                    );
                    $homepageRestricted = array_keys(Settings::ENV_TO_SETTINGS['CHEVERETO_ENABLE_HOMEPAGE_CUSTOM'][1]);
                    foreach (array_keys($POST + files()) as $k) {
                        if (str_starts_with($k, 'homepage_cover_image_')
                            || in_array($k, $homepageRestricted, true)
                        ) {
                            $validations[$k] = [
                                'validate' => false,
                                'error_msg' => _s('This is a paid feature (%s edition)', 'Lite'),
                            ];
                        }
                    }
                }
                if (! (bool) (env()['CHEVERETO_ENABLE_LOGO_CUSTOM'] ?? true)) {
                    $content_image_props = array_diff($content_image_props, ['logo_vector', 'logo_image']);
                    $logoRestricted = array_keys(Settings::ENV_TO_SETTINGS['CHEVERETO_ENABLE_LOGO_CUSTOM'][1]);
                    foreach (array_keys($POST + files()) as $k) {
                        if (in_array($k, $logoRestricted, true)) {
                            $validations[$k] = [
                                'validate' => false,
                                'error_msg' => _s('This is a paid feature (%s edition)', 'Lite'),
                            ];
                        }
                    }
                }
                if (! (bool) (env()['CHEVERETO_ENABLE_USERS_CUSTOM'] ?? true)) {
                    $usersRestricted = array_keys(Settings::ENV_TO_SETTINGS['CHEVERETO_ENABLE_USERS_CUSTOM'][1]);
                    foreach (array_keys($POST) as $k) {
                        if (in_array($k, $usersRestricted, true)) {
                            $validations[$k] = [
                                'validate' => false,
                                'error_msg' => _s('This is a paid feature (%s edition)', 'Lite'),
                            ];
                        }
                    }
                }
                foreach ($content_image_props as $k) {
                    if (! empty(files()[$k]['tmp_name'])) {
                        try {
                            upload_to_content_images(files()[$k], $k);
                        } catch (Throwable $e) {
                            $validations[$k] = [
                                'validate' => false,
                                'error_msg' => $e->getMessage(),
                            ];
                        }
                    }
                }

                if (isset($POST['arachnid'])
                    && intval($POST['arachnid']) === 1
                ) {
                    $arachnid_api_username = $POST['arachnid_api_username'] ?? getSetting('arachnid_api_username');
                    $arachnid_api_password = $POST['arachnid_api_password'] ?? getSetting('arachnid_api_password');
                    $sample = PATH_PUBLIC_CONTENT_LEGACY_SYSTEM . 'favicon.png';
                    $arachnid = new ProjectArachnid($arachnid_api_username, $arachnid_api_password, $sample);
                    if (! $arachnid->isSuccess()) {
                        $validations['arachnid'] = [
                            'validate' => false,
                            'error_msg' => $arachnid->errorMessage(),
                        ];
                    }
                }

                $emailMode = $POST['email_mode'] ?? '';
                $emailApiRequiredFields = EmailApis::getRequiredFields($emailMode);
                if ((env()['CHEVERETO_SERVICING'] !== 'server' && $emailMode === 'mail')
                        || (env()['CHEVERETO_CONTEXT'] === 'saas' && in_array($emailMode, ['smtp', 'mail'], true))
                ) {
                    $validations['email_mode'] = [
                        'validate' => false,
                        'error_msg' => _s('The %s API is not available in this context', $emailMode),
                    ];
                }
                if ($emailApiRequiredFields !== []) {
                    foreach ($emailApiRequiredFields as $field) {
                        $validations[$field] = [
                            'validate' => ! empty($POST[$field]),
                            'error_msg' => _s('Invalid value'),
                        ];
                    }
                    $emailFieldsValid = array_reduce(
                        $emailApiRequiredFields,
                        fn (bool $carry, string $field) => $carry && ($validations[$field]['validate'] ?? false),
                        true
                    );
                    if ($emailMode === 'smtp') {
                        $validations['email_smtp_server'] = [
                            'validate' => (bool) ($POST['email_smtp_server'] ?? ''),
                            'error_msg' => _s('Invalid SMTP server'),
                        ];
                        $validations['email_smtp_server_port'] = [
                            'validate' => isset($POST['email_smtp_server_port']) && $POST['email_smtp_server_port'] > 0 && $POST['email_smtp_server_port'] < 65536,
                            'error_msg' => _s('Invalid SMTP port'),
                        ];
                        $validations['email_smtp_server_security'] = [
                            'validate' => isset($POST['email_smtp_server_security']) && in_array($POST['email_smtp_server_security'], ['tls', 'ssl', 'unsecured'], true),
                            'error_msg' => _s('Invalid SMTP security'),
                        ];
                        $emailFieldsValid = $validations['email_smtp_server']['validate']
                            && $validations['email_smtp_server_port']['validate']
                            && $validations['email_smtp_server_security']['validate'];
                    }
                    if ($emailFieldsValid) {
                        try {
                            $dsn = match ($emailMode) {
                                'smtp' => (function () use ($POST): string {
                                    $username = urlencode($POST['email_smtp_server_username'] ?? '');
                                    $password = urlencode($POST['email_smtp_server_password'] ?? '');
                                    $host = (string) $POST['email_smtp_server'];
                                    $port = (int) $POST['email_smtp_server_port'];
                                    $security = $POST['email_smtp_server_security'];
                                    $scheme = $security === 'ssl' ? 'smtps' : 'smtp';
                                    $auth = ($username !== '' || $password !== '') ? "{$username}:{$password}@" : '';
                                    $dsn = "{$scheme}://{$auth}{$host}:{$port}";
                                    if ($security === 'tls') {
                                        $dsn .= '?encryption=tls';
                                    } elseif (! in_array($security, ['ssl', 'tls'], true)) {
                                        $dsn .= '?verify_peer=false';
                                    }

                                    return $dsn;
                                })(),
                                'ahasend' => 'ahasend+api://' . urlencode($POST['email_ahasend_api_key']) . '@default',
                                'ses' => 'ses+api://' . urlencode($POST['email_ses_access_key']) . ':' . urlencode($POST['email_ses_secret_key']) . '@default',
                                'azure' => 'azure+api://' . urlencode($POST['email_azure_resource_name']) . ':' . urlencode($POST['email_azure_key']) . '@default',
                                'brevo' => 'brevo+api://' . urlencode($POST['email_brevo_api_key']) . '@default',
                                'infobip' => 'infobip+api://' . urlencode($POST['email_infobip_api_key']) . '@' . urlencode($POST['email_infobip_base_url']),
                                'mailersend' => 'mailersend+api://' . urlencode($POST['email_mailersend_api_key']) . '@default',
                                'mailgun' => 'mailgun+api://' . urlencode($POST['email_mailgun_api_key']) . ':' . urlencode($POST['email_mailgun_domain']) . '@default',
                                'mailjet' => 'mailjet+api://' . urlencode($POST['email_mailjet_access_key']) . ':' . urlencode($POST['email_mailjet_secret_key']) . '@default',
                                'mailomat' => 'mailomat+api://' . urlencode($POST['email_mailomat_api_key']) . '@default',
                                'mailpace' => 'mailpace+api://' . urlencode($POST['email_mailpace_api_token']) . '@default',
                                'mailtrap' => 'mailtrap+api://' . urlencode($POST['email_mailtrap_api_token']) . '@default',
                                'mandrill' => 'mandrill+api://' . urlencode($POST['email_mandrill_api_key']) . '@default',
                                'microsoftgraph' => 'microsoftgraph+api://' . urlencode($POST['email_microsoftgraph_client_id']) . ':' . urlencode($POST['email_microsoftgraph_client_secret']) . '@default?tenantId=' . urlencode($POST['email_microsoftgraph_tenant_id']),
                                'postal' => 'postal+api://' . urlencode($POST['email_postal_api_key']) . '@' . urlencode($POST['email_postal_base_url']),
                                'postmark' => 'postmark+api://' . urlencode($POST['email_postmark_api_token']) . '@default',
                                'resend' => 'resend+api://' . urlencode($POST['email_resend_api_key']) . '@default',
                                'scaleway' => 'scaleway+api://' . urlencode($POST['email_scaleway_project_id']) . ':' . urlencode($POST['email_scaleway_api_key']) . '@default',
                                'sendgrid' => 'sendgrid+api://' . urlencode($POST['email_sendgrid_api_key']) . '@default',
                                'sweego' => 'sweego+api://' . urlencode($POST['email_sweego_api_key']) . '@default',
                            };
                            $transport = Transport::fromDsn($dsn);
                            if ($transport instanceof SmtpTransport) {
                                $GLOBALS['SMTPDebug'] = '';
                                $transport->start();
                                $GLOBALS['SMTPDebug'] = "SMTP Debug>>\nConnected successfully";
                            } else {
                                $GLOBALS['SMTPDebug'] = "Transport configured: {$emailMode}";
                            }
                        } catch (Throwable $e) {
                            $GLOBALS['SMTPDebug'] = "Error>>\n" . $e->getMessage();
                        }
                    }
                }

                if (isset($POST['akismet'])
                    && intval($POST['akismet']) === 1
                    && $validations['akismet_api_key']['validate']
                ) {
                    $akismet = new Akismet($POST['akismet_api_key']);

                    try {
                        $verifyAkismet = $akismet->verifyKey();
                    } catch (Throwable) {
                        $verifyAkismet = false;
                    }
                    $validations['akismet_api_key'] = [
                        'validate' => $verifyAkismet,
                        'error_msg' => _s('Invalid key'),
                    ];
                }

                if (isset($POST['cdn'])
                    && intval($POST['cdn']) === 1
                ) {
                    $cdn_url = trim($POST['cdn_url'], '/') . '/';
                    if (! is_url($cdn_url)) {
                        $cdn_url = 'http://' . $cdn_url;
                    }
                    if (! is_url($cdn_url) && ! is_valid_url($cdn_url)) {
                        $validations['cdn_url'] = [
                            'validate' => false,
                            'error_msg' => _s('Invalid URL'),
                        ];
                    } else {
                        $POST['cdn_url'] = $cdn_url;
                        $handler::updateVar('safe_post', [
                            'cdn_url' => $cdn_url,
                        ]);
                    }
                }

                if (isset($POST['captcha'])
                    && intval($POST['captcha']) === 1
                ) {
                    foreach (['captcha_sitekey', 'captcha_secret'] as $v) {
                        $validations[$v] = [
                            'validate' => (bool) $POST[$v],
                        ];
                    }
                }

                foreach (array_keys($POST + files()) as $k) {
                    if (isset($validations[$k]) && ! $validations[$k]['validate']) {
                        $input_errors[$k] = $validations[$k]['error_msg'] ?? _s('Invalid value');
                    }
                }

                if (($handler->request()[1] ?? null) === 'pages'
                    && in_array($handler->request()[2] ?? null, ['edit', 'add'], true)
                    && ($POST['page_type'] ?? null) === 'internal'
                ) {
                    if ($page ?? false) {
                        $try_page_db = $page['url_key'] !== ($POST['page_url_key'] ?? null);
                        if (! $try_page_db) {
                            $try_page_db = $page['file_path'] !== ($POST['page_file_path'] ?? null);
                        }
                    } else {
                        $try_page_db = true;
                    }
                    if ($try_page_db) {
                        $db = DB::getInstance();
                        $db->query('SELECT * FROM ' . DB::getTable('pages') . ' WHERE page_url_key = :page_url_key OR page_file_path = :page_file_path');
                        $db->bind(':page_url_key', $POST['page_url_key'] ?? null);
                        $db->bind(':page_file_path', $POST['page_file_path'] ?? null);
                        $page_fetch_db = $db->fetchAll();
                        if ($page_fetch_db) {
                            foreach ($page_fetch_db as $k => $v) {
                                foreach ([
                                    'page_url_key' => _s('This URL key is already being used by another page (ID %s)'),
                                    'page_file_path' => _s('This file path is already being used by another page (ID %s)'),
                                ] as $kk => $vv) {
                                    if (isset($page['id'])
                                        && intval($page['id']) === intval($v['page_id'])
                                    ) {
                                        continue; // Skip on same thing
                                    }
                                    if (! isset($v[$kk], $POST[$kk])) {
                                        continue;
                                    }
                                    if (hash_equals((string) $v[$kk], (string) $POST[$kk])) {
                                        $input_errors[$kk] = sprintf($vv, $v['page_id']);
                                    }
                                }
                            }
                        }
                    }
                }

                if (isset($POST['api_id'])) {
                    $assetForm = [
                        'account_id',
                        'account_name',
                        'api_id',
                        'bucket',
                        'key',
                        'region',
                        'secret',
                        'server',
                        'service',
                        'url',
                        'use_path_style_endpoint',
                    ];
                    $settingAsset = [
                        'name' => 'try_asset',
                    ];
                    foreach ($assetForm as $assetField) {
                        $assetKey = $assetField;
                        $settingAssetKey = 'asset_storage_' . $assetKey;
                        $settingAsset[$assetKey] = getSetting($settingAssetKey);
                        if (! array_key_exists($assetField, $POST)) {
                            $POST[$settingAssetKey] = $settingAsset[$assetKey];

                            continue;
                        }
                        $settingAsset[$assetKey] = $POST[$assetField];
                        $POST[$settingAssetKey] = $POST[$assetField];
                    }

                    try {
                        $tryStorageApi = StorageApis::getAnon(...$settingAsset);
                        StorageService::test($tryStorageApi);
                        $handler::updateVar('safe_post', $POST);
                    } catch (Throwable $throwable) {
                        $is_error = true;
                        $error_message = StorageService::getThrowableMessage($throwable);
                        $input_errors['api_id'] = $error_message;
                    }
                }

                if (is_array($input_errors) && count($input_errors) === 0) {
                    if (isset($handler->request()[1]) && $handler->request()[1] === 'pages') {
                        if (in_array($handler->request()[2], ['edit', 'add'], true) && $POST['page_type'] === 'internal') {
                            $page_write_code = (array_key_exists('page_code', $POST))
                                ? (
                                    empty($POST['page_code'])
                                        ? null
                                        : html_entity_decode($POST['page_code'])
                                )
                                : null;

                            try {
                                if (Config::enabled()->phpPages()) {
                                    Page::writePage([
                                        'file_path' => $POST['page_file_path'],
                                        'code' => $page_write_code,
                                    ]);
                                    if ($handler->request()[2] === 'edit'
                                        && isset($page['file_path'])
                                        && ! hash_equals((string) $page['file_path'], (string) $POST['page_file_path'])
                                    ) {
                                        unlinkIfExists(Page::getPath($page['file_path']));
                                    }
                                }
                                if (isset($page['id'])) {
                                    Page::update((int) $page['id'], [
                                        'code' => $page_write_code,
                                    ]);
                                }
                            } catch (Exception $e) {
                                $input_errors['page_code'] = _s("Can't save page contents: %s.", $e->getMessage());
                            }
                        }
                        if (isset($POST['page_internal']) && $POST['page_internal'] === '') {
                            $POST['page_internal'] = null;
                        }
                        $page_fields = Page::getFields();
                        $page_values = [];
                        foreach ($page_fields as $v) {
                            $postPage = $POST['page_' . $v];
                            if ($handler->request()[2] === 'edit') {
                                if (hash_equals(
                                    (string) ($page[$v] ?? ''),
                                    (string) ($postPage ?? '')
                                )) {
                                    continue;
                                } // Skip not updated values
                            }
                            $page_values[$v] = $postPage;
                        }
                        if ($page_values !== []) {
                            if ($handler->request()[2] === 'add') {
                                try {
                                    $page_inserted = Page::insert($page_values);
                                    sessionVar()->put('dashboard_page_added', [
                                        'id' => $page_inserted,
                                    ]);
                                    headersNoCache();
                                    redirect('dashboard/settings/pages/edit/' . $page_inserted, 302);
                                } catch (Exception $e) {
                                    $is_error = true;
                                    $error_message = _s("Can't save page: %s.", $e->getMessage());
                                }
                            } else {
                                if (isset($page['id'])) {
                                    Page::update((int) $page['id'], $page_values);
                                }
                                $is_changed = true;
                                $pages_sort_changed = false;
                                foreach (['sort_display', 'is_active', 'is_link_visible'] as $k) {
                                    if (isset($page[$k], $page_values[$k]) && $page[$k] !== $page_values[$k]) {
                                        $pages_sort_changed = true;

                                        break;
                                    }
                                }
                                // Update 'page' var
                                $page = array_merge($handler::var('page'), $page_values);
                                Page::fill($page);
                                $handler::updateVar('page', $page);
                                // Update pages_link_visible (menu)
                                $pages_link_visible = $handler::var('pages_link_visible');
                                $pages_link_visible[$page['id']] = $page; // Either update or append
                                if (! $page['is_active'] || ! $page['is_link_visible']) {
                                    unset($pages_link_visible[$page['id']]);
                                } elseif ($pages_sort_changed) { // Need to update the sort display?
                                    uasort($pages_link_visible, function ($a, $b) {
                                        return $a['sort_display'] - $b['sort_display'];
                                    });
                                }
                                $handler::setVar('pages_link_visible', $pages_link_visible);
                            }
                        }
                    } else { // Settings
                        $update_settings = [];
                        $skip_settings = [
                            'homepage_cover_image',
                            'logo_image_homepage',
                            'logo_vector_homepage',
                            'logo_vector',
                            'logo_image',
                            'favicon_image',
                            'watermark_image',
                            'consent_screen_cover_image',
                        ];
                        $settingsKeys = array_diff(array_keys(getSettings()), $skip_settings);
                        foreach ($settingsKeys as $k) {
                            $kValue = is_bool(getSetting($k))
                                ? (getSetting($k) ? 1 : 0)
                                : getSetting($k);
                            if (! array_key_exists($k, $POST)) {
                                continue;
                            }
                            if ($POST[$k] != $kValue) {
                                $postValue = $POST[$k];
                                if (is_string($postValue)
                                    && ! in_array($k, Settings::ALLOW_HTML, true)
                                ) {
                                    $postValue = strip_tags_content($postValue);
                                }
                                if (getSetting($k) !== $postValue) {
                                    $update_settings[$k] = $POST[$k];
                                }
                            }
                            if (str_starts_with($k, 'asset_storage_')) {
                                $update_settings[$k] = $POST[$k];
                            }
                        }
                        $oldSettings = Settings::get();
                        if ($update_settings !== [] && Settings::update($update_settings)) {
                            new Settings(reCache: true);
                            $diffSettings = array_diff_key($oldSettings, Settings::get());
                            foreach ($diffSettings as $k => $v) {
                                Settings::setValue($k, $v);
                            }
                            $is_changed = true;
                            $reset_notices = false;
                            $settings_to_vars = [
                                'website_doctitle' => 'doctitle',
                                'website_description' => 'meta_description',
                                'theme_font' => 'theme_font',
                            ];
                            foreach (array_keys($update_settings) as $k) {
                                if ($k === 'maintenance') {
                                    $reset_notices = true;
                                }
                                if (array_key_exists($k, $settings_to_vars)) {
                                    $handler::setVar($settings_to_vars[$k], getSetting($k));
                                }
                            }
                            if ($reset_notices) {
                                $system_notices = getSystemNotices();
                                $handler::setVar('system_notices', $system_notices);
                            }
                            if (isset($tryStorageApi)) {
                                new AssetStorage(
                                    StorageApis::getAnon(
                                        ...AssetStorage::getDbSettings()
                                    )
                                );
                            }
                        }
                    }
                } else {
                    $is_error = true;
                }
            }

            break;

        case 'files':
        case 'albums':
        case 'tags':
        case 'users':
            $type = $doing;
            $listing = new Listing();
            $listing->setParams(get());
            $listing->setTabs([
                'listing' => $type,
                'tools' => true,
            ]);
            $sub_tabs = $listing->tabs();
            $current = false;
            foreach ($sub_tabs as $k => $v) {
                if ($v['current']) {
                    $current = $k;
                }
                $sub_tabs[$k]['type'] = $type;
                $sub_tabs[$k]['url'] = get_base_url('dashboard/' . $type . '/?' . $sub_tabs[$k]['params']);
            }
            if (! $current) {
                $current = 0;
                $sub_tabs[0]['current'] = true;
            }
            parse_str($sub_tabs[$current]['params'], $tab_params);
            $fix_sort = explode('_', $tab_params['sort']);
            if (count($fix_sort) == 2) {
                $listing->setParam(sort: $fix_sort); // note: was commented!
            }
            $listing->setType($type);
            $listing->setRequester($logged_user);
            $listing->setOutputTpl($type);
            $listing->exec();
            $handler::setVar('list_params', $listing->params());

            break;
        case 'palette-preview':
            $listing = new Listing();
            $listing->setParams(get());
            $listing->setTabs([
                'listing' => 'recent',
                'basename' => 'dashboard/palette-preview',
                'tools' => true,
            ], true);
            $listingTabs = $listing->tabs();
            $sub_tabs = $listingTabs['tabs'];
            $type = $sub_tabs[$listingTabs['currentKey']]['type'];
            parse_str($sub_tabs[$listingTabs['currentKey']]['params'], $tab_params);
            $fix_sort = explode('_', $tab_params['sort']);
            if (count($fix_sort) == 2) {
                $listing->setParam(sort: $fix_sort);
            }
            $listing->setLimit(12);
            $listing->setType($type);
            $listing->setRequester($logged_user);
            $listing->setOutputTpl($type);
            $listing->exec();
            $handler::setVar('list_params', $listing->params());

            break;
    }
    if ($doing !== 'stats') {
        $pre_doctitle[] = $routesLinkLabels[$doing];
        if ($doing === 'settings') {
            $dashSettingsProp = $handler::var('settings');
            $pre_doctitle[] = $dashSettingsProp['title'];
        }
    }
    $pre_doctitle[] = _s('Dashboard');
    $handler::setVar('pre_doctitle', implode(' - ', $pre_doctitle));
    $handler::setCond('error', $is_error);
    $handler::setCond('changed', $is_changed);
    $handler::setVar('error_message', $error_message);
    $handler::setVar('input_errors', $input_errors);
    $handler::setVar('changed_message', $changed_message ?? null);
    if (isset($sub_tabs)) {
        $handler::setVar('sub_tabs', $sub_tabs);
        $handler::setVar('sub_title', $routesLinkLabels[$doing]);
        $handler::setVar('sub_icon', $icons[$doing]);
    }
    if (isset($listing)) {
        $handler::setVar('listing', $listing);
    }
    $handler::setVar('share_links_array', get_share_links());
    $handler::setVar('paid_settings', $paidSettings);
};
