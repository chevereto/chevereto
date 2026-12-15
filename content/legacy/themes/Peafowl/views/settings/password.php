<?php

use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\Classes\Settings;

use function Chevereto\Legacy\G\get_base_url;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\getSetting;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
if (Handler::var('post') && Handler::cond('changed') && Handler::var('changed_message')) { ?>
<script>
document.addEventListener("DOMContentLoaded", function(event) {
    PF.fn.growl.call(<?php echo json_encode(Handler::var('changed_message'), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT); ?>);
});
</script>
<?php }
if (Login::hasPassword(Handler::var('user')['id'])) { ?>
    <div class="c12 phablet-c1">
        <?php
                if (!Handler::cond('dashboard_user')) {
                    ?>
            <div class="input-label input-password margin-top-0">
                <label for="current-password"><?php echo _s('Current password'); ?></label>
                <input autocomplete="current-password" type="password" name="current-password" id="current-password" class="text-input" value="<?php echo Handler::var('safe_post')["current-password"] ?? ''; ?>" placeholder="<?php echo _s('Enter your current password'); ?>" required>
                <span class="input-warning red-warning"><?php echo Handler::var('input_errors')["current-password"] ?? ''; ?></span>
                <div class="input-below text-align-right"><a href="<?php echo get_base_url("account/password-forgot"); ?>"><i class="fas fa-key margin-right-5"></i><?php echo _s('Forgot password?'); ?></a></div>
            </div>
        <?php
                } ?>
        <div class="input-label input-password">
            <label for="new-password"><?php echo _s('New password'); ?></label>
            <input autocomplete="new-password" type="password" name="new-password" id="new-password" class="text-input" value="<?php echo Handler::var('safe_post')["new-password"] ?? ''; ?>" pattern="<?php echo Settings::USER_PASSWORD_PATTERN; ?>" rel="tooltip" title="<?php echo _s('%d characters min', Settings::USER_PASSWORD_MIN_LENGTH); ?>" data-tipTip="right" placeholder="<?php echo _s('Enter your new password'); ?>" required>
            <span class="input-warning position-absolute"><?php echo Handler::var('input_errors')["new-password"] ?? ''; ?></span>
        </div>
        <div class="input-label input-password">
            <label for="new-password-confirm"><?php echo _s('Confirm new password'); ?></label>
            <input autocomplete="new-password" type="password" name="new-password-confirm" id="new-password-confirm" class="text-input" value="<?php echo Handler::var('safe_post')["new-password-confirm"] ?? ''; ?>" placeholder="<?php echo _s('Re-enter your new password'); ?>" required>
            <span class="text-align-right input-warning input-below red-warning<?php echo isset(Handler::var('input_errors')["new-password-confirm"]) ? "" : " hidden-visibility"; ?>" data-text="<?php echo _s("Passwords don't match"); ?>"><?php if (isset(Handler::var('input_errors')["new-password-confirm"])) {
                    echo _s("Passwords don't match");
                } ?></span>
        </div>
    </div>
<?php } else { ?>
    <p class="margin-bottom-20"><?php if (!Handler::cond('dashboard_user')) {
                    echo _s('Add a password to be able to login using your username or email.');
                } else {
                    echo _s("This user doesn't have a password. Add one using this form.");
                } ?></p>
    <div class="c12 phablet-c1">
        <div class="input-label input-password">
            <label for="new-password"><?php echo _s('Password'); ?></label>
            <input type="password" name="new-password" id="new-password" class="text-input" value="<?php echo Handler::var('safe_post')["new-password"] ?? ''; ?>" pattern="<?php echo Settings::USER_PASSWORD_PATTERN; ?>" rel="tooltip" title="<?php echo _s('%d characters min', Settings::USER_PASSWORD_MIN_LENGTH); ?>" data-tipTip="right" placeholder="<?php echo _s('Enter your password'); ?>" required>
            <div class="input-password-strength"><span style="width: 0%" data-content="password-meter-bar"></span></div>
            <span class="input-warning position-absolute" data-text="password-meter-message"><?php echo Handler::var('input_errors')["new-password"] ?? ''; ?></span>
        </div>
        <div class="input-label input-password">
            <label for="new-password-confirm"><?php echo _s('Confirm password'); ?></label>
            <input type="password" name="new-password-confirm" id="new-password-confirm" class="text-input" value="<?php echo Handler::var('safe_post')["new-password-confirm"] ?? ''; ?>" maxlength="255" placeholder="<?php echo _s('Re-enter your password'); ?>" required>
            <span class="input-warning red-warning<?php echo isset(Handler::var('input_errors')["new-password-confirm"]) ? "" : " hidden-visibility"; ?>" data-text="<?php echo _s("Passwords don't match"); ?>"><?php echo _s("Passwords don't match"); ?></span>
        </div>
    </div>
<?php } ?>
