<?php

use function Chevereto\Legacy\G\get_input_csrf_token;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\G\require_theme_file;
use function Chevereto\Legacy\G\require_theme_footer;
use function Chevereto\Legacy\G\require_theme_header;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
$settingsTabs = Handler::var('tabs') ?? [];
$settingsCurrentTab = [];
foreach ($settingsTabs as $tab) {
    if ($tab['current'] ?? false) {
        $settingsCurrentTab = $tab;

        break;
    }
}
require_theme_header(); ?>
<div class="top-sub-bar follow-scroll">
    <div class="content-width">
        <div class="header header-tabs no-select header--centering settings-centered">
            <h1 class="header-title"><strong><span class="header-icon fas fa-user-cog"></span><span class="margin-left-5"><?php echo _s('Settings'); ?></span></strong>
            </h1>
            <?php if ($settingsTabs !== []) { ?>
            <div data-content="pop-selection" class="pop-btn pop-keep-click header-link float-left margin-left-5 settings-nav-pop">
                <div class="pop-btn-text">
                    <span class="icon <?php echo $settingsCurrentTab['icon'] ?? ''; ?>"></span>
                    <span class="btn-text"><?php echo $settingsCurrentTab['label'] ?? ''; ?></span>
                    <span class="fas fa-angle-down"></span>
                </div>
                <div class="pop-box anchor-left arrow-box arrow-box-top margin-top-10">
                    <div class="pop-box-inner pop-box-menu">
                        <ul>
                            <?php foreach ($settingsTabs as $tab) { ?>
                            <li class="with-icon<?php echo ($tab['current'] ?? false) ? ' current' : ''; ?>">
                                <a href="<?php echo $tab['url'] ?? ''; ?>"><span class="btn-icon <?php echo $tab['icon'] ?? ''; ?>"></span><span class="btn-text"><?php echo $tab['label']; ?></span></a>
                            </li>
                            <?php } ?>
                        </ul>
                    </div>
                </div>
            </div>
            <?php } ?>
        </div>
    </div>
</div>
<?php
if (Handler::cond('settings_account')
    && (Handler::cond('dashboard_user') || Handler::cond('content_manager'))
    && Handler::var('user')['registration_ip']
) { ?>
<div data-modal="modal-add-ip_ban" class="hidden" data-submit-fn="CHV.fn.ip_ban.add.submit" data-before-fn="CHV.fn.ip_ban.add.before" data-ajax-deferred="CHV.fn.ip_ban.add.complete">
    <span class="modal-box-title"><i class="fas fa-ban"></i> <?php echo _s('Add IP ban'); ?></span>
    <div class="modal-form">
        <?php require_theme_file('snippets/form_ip_ban_edit'); ?>
    </div>
</div>
<?php } ?>
<div class="content-width">
<div class="settings-layout settings-centered">
    <nav class="settings-nav no-select" aria-label="<?php echo _s('Settings'); ?>">
        <ul class="settings-nav-list">
            <?php foreach ($settingsTabs as $tab) {
                $isCurrent = (bool) ($tab['current'] ?? false); ?>
            <li<?php echo $isCurrent ? ' class="current"' : ''; ?>>
                <a href="<?php echo $tab['url'] ?? ''; ?>"<?php echo $isCurrent ? ' aria-current="page"' : ''; ?>><span class="btn-icon <?php echo $tab['icon'] ?? ''; ?>"></span><span class="btn-text"><?php echo $tab['label']; ?></span></a>
            </li>
            <?php } ?>
        </ul>
    </nav>
    <div class="form-content settings-layout-main">
        <form data-content="main-form" class="overflow-auto--" method="post" data-type="<?php echo Handler::var('setting'); ?>" data-action="validate">
            <?php echo get_input_csrf_token(); ?>
            <?php
            if (Handler::cond('settings_account')) {
                require_theme_file('views/settings/account.php');
            }
            if (Handler::cond('settings_powered-by')) {
                require_theme_file('views/settings/powered-by.php');
            }
            if (Handler::cond('settings_api')) {
                require_theme_file('views/settings/api.php');
            }
            if (Handler::cond('settings_password')) {
                require_theme_file('views/settings/password.php');
            }
            if (Handler::cond('settings_profile')) {
                require_theme_file('views/settings/profile.php');
            }
            if (Handler::cond('settings_connections')) {
                require_theme_file('views/settings/connections.php');
            }
            if (Handler::cond('settings_security')) {
                require_theme_file('views/settings/security.php');
            }
            if (Handler::cond('settings_homepage')) {
                require_theme_file('views/settings/homepage.php');
            } ?>
            <?php if (Handler::cond('captcha_needed') && Handler::var('captcha_html') !== null) {
                ?>
                <div class="input-label">
                    <label for="recaptcha_response_field">CAPTCHA</label>
                    <?php echo Handler::var('captcha_html'); ?>
                </div>
            <?php
            }
            if (!Handler::cond('settings_connections')
                && !Handler::cond('settings_powered-by')
                && !Handler::cond('settings_api')
                && !Handler::cond('settings_security')
            ) {
                ?>
                <div class="btn-container btn-container--fixed">
                    <div class="c24 center-box text-align-center">
                        <button class="btn btn-input accent" type="submit" title="Ctrl/Cmd + Enter"><span class="fa fa-check-circle btn-icon"></span><span class="btn-text"><?php echo _s('Save changes'); ?></span></button>
                    </div>
                </div>
            <?php
            } ?>
        </form>
    </div>
</div>
</div>
<?php if (Handler::var('post') && Handler::cond('error')) { ?>
<script>
document.addEventListener("DOMContentLoaded", function(event) {
    PF.fn.growl.call(<?php echo json_encode(Handler::var('error_message') ?? _s('Check the errors to proceed.')); ?>);
});
</script>
<?php }

require_theme_footer();
