<?php

use Chevereto\Legacy\Classes\Settings;
use function Chevereto\Legacy\badgePaid;
use function Chevereto\Legacy\G\format_bytes;
use function Chevereto\Legacy\G\get_ini_bytes;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\get_select_options_html;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\inputDisabledPaid;
use function Chevereto\Vars\env;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
echo read_the_docs_settings('users', _s('Users'));
$usersCustomDisabled = ! (bool) (env()['CHEVERETO_ENABLE_USERS_CUSTOM'] ?? true);
$usersCustomBadge = badgePaid('lite');
$usersCustomAttr = $usersCustomDisabled
    ? (inputDisabledPaid('lite') ?: ' disabled')
    : ''; ?>
<div class="input-label">
    <label for="enable_signups"><?php echo _s('Enable signups'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="enable_signups" id="enable_signups" class="text-input"<?php if (getSetting('website_mode') == 'personal') {
                echo ' disabled';
            } ?>>
            <?php
            echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Settings::get('enable_signups')); ?>
        </select></div>
    <div class="input-below"><?php echo _s('Enable this if you want to allow users to signup.'); ?></div>
    <?php personal_mode_warning(); ?>
</div>
<div class="input-label">
    <?php echo $usersCustomBadge; ?><label for="require_user_email_confirmation"><?php echo _s('Require email confirmation'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="require_user_email_confirmation" id="require_user_email_confirmation" class="text-input"<?php if ($usersCustomDisabled) {
                echo $usersCustomAttr;
            } elseif (getSetting('website_mode') == 'personal' || empty(getSetting('email_mode'))) {
                echo ' disabled';
            } ?>>
            <?php
            echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Settings::get('require_user_email_confirmation')); ?>
        </select></div>
    <div class="input-below"><?php echo _s('Enable this if users must validate their email address on sign up.'); ?></div>
    <?php email_mode_warning(); ?>
    <?php personal_mode_warning(); ?>
</div>
<div class="input-label">
    <?php echo $usersCustomBadge; ?><label for="require_user_email_social_signup"><?php echo _s('Require email for social signup'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="require_user_email_social_signup" id="require_user_email_social_signup" class="text-input"<?php if ($usersCustomDisabled) {
                echo $usersCustomAttr;
            } elseif (getSetting('website_mode') == 'personal' || empty(getSetting('email_mode'))) {
                echo ' disabled';
            } ?>>
            <?php
            echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Settings::get('require_user_email_social_signup')); ?>
        </select></div>
    <div class="input-below"><?php echo _s('Enable this if users using social networks to register must provide an email address.'); ?></div>
    <?php email_mode_warning(); ?>
    <?php personal_mode_warning(); ?>
</div>
<div class="input-label">
    <?php echo $usersCustomBadge; ?><label for="notify_user_signups"><?php echo _s('Notify on user signup'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="notify_user_signups" id="notify_user_signups" class="text-input"<?php if ($usersCustomDisabled) {
                echo $usersCustomAttr;
            } elseif (empty(getSetting('email_mode'))) {
                echo ' disabled';
            } ?>>
            <?php
            echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Settings::get('notify_user_signups')); ?>
        </select></div>
    <div class="input-below"><?php echo _s('Enable this if you want to get an email notification for each new user signup.'); ?></div>
    <?php email_mode_warning(); ?>
</div>
<hr class="line-separator">
<div class="input-label">
    <?php echo $usersCustomBadge; ?><label for="user_minimum_age"><?php echo _s('Minimum age required'); ?></label>
    <div class="c3"><input type="number" min="0" pattern="\d+" name="user_minimum_age" id="user_minimum_age" class="text-input"<?php if ($usersCustomDisabled) {
                echo $usersCustomAttr;
            } elseif (getSetting('website_mode') == 'personal') {
                echo ' disabled';
            } ?> value="<?php echo Handler::var('safe_post')['user_minimum_age'] ?? Settings::get('user_minimum_age'); ?>" placeholder="<?php echo _s('Empty'); ?>"></div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['user_minimum_age'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s("Leave it empty to don't require a minimum age to use the website."); ?></div>
    <?php personal_mode_warning(); ?>
</div>
<hr class="line-separator">
<div class="input-label">
    <label for="user_profile_view"><?php echo _s('Profile view'); ?></label>
    <div class="c5 phablet-c1">
        <select type="text" name="user_profile_view" id="user_profile_view" class="text-input">
            <?php
            echo get_select_options_html(['files' => _s('Files'), 'albums' => _s('Albums')], Settings::get('user_profile_view')); ?>
        </select>
    </div>
    <div class="input-below"><?php echo _s('Determine the default view for user profile.'); ?></div>
</div>
<div class="input-label">
    <label for="enable_user_content_delete"><?php echo _s('Enable user content delete'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="enable_user_content_delete" id="enable_user_content_delete" class="text-input">
            <?php
            echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Settings::get('enable_user_content_delete')); ?>
        </select></div>
    <div class="input-below"><?php echo _s("Enable this if you want to allow users to delete their own content."); ?> <?php echo _s("This setting doesn't affect administrators or managers."); ?></div>
    <?php personal_mode_warning(); ?>
</div>
<div class="input-label">
    <?php echo $usersCustomBadge; ?><label for="user_image_avatar_max_filesize_mb"><?php echo _s('User avatar max. filesize'); ?> (MB)</label>
    <div class="c3"><input type="number" min="0" pattern="\d+" name="user_image_avatar_max_filesize_mb" id="user_image_avatar_max_filesize_mb" class="text-input"<?php echo $usersCustomAttr; ?> value="<?php echo Handler::var('safe_post')['user_image_avatar_max_filesize_mb'] ?? Settings::get('user_image_avatar_max_filesize_mb'); ?>" placeholder="MB" required></div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['user_image_avatar_max_filesize_mb'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('Max. allowed filesize for user avatar image. (Max allowed by server is %s)', format_bytes(get_ini_bytes(ini_get('upload_max_filesize')))); ?></div>
</div>
<div class="input-label">
    <?php echo $usersCustomBadge; ?><label for="user_image_background_max_filesize_mb"><?php echo _s('User background max. filesize'); ?> (MB)</label>
    <div class="c3"><input type="number" min="0" pattern="\d+" name="user_image_background_max_filesize_mb" id="user_image_background_max_filesize_mb" class="text-input"<?php echo $usersCustomAttr; ?> value="<?php echo Handler::var('safe_post')['user_image_background_max_filesize_mb'] ?? Settings::get('user_image_background_max_filesize_mb'); ?>" placeholder="MB" required></div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['user_image_background_max_filesize_mb'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('Max. allowed filesize for user background image. (Max allowed by server is %s)', format_bytes(get_ini_bytes(ini_get('upload_max_filesize')))); ?></div>
</div>
