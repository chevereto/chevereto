<?php

use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\Classes\Settings;
use function Chevereto\Legacy\G\get_base_url;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\G\require_theme_file;
use function Chevereto\Legacy\G\require_theme_footer;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\obfuscate;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
require_theme_file('head');
$allowForm = !empty(getSetting('email_mode')); ?>
<body id="login" class="full--wh">
<?php
try {
	require_theme_file('custom_hooks/body_open');
} catch (Throwable $e) {
}
?>
	<div class="display-flex height-min-full">
		<?php require_theme_file('snippets/quickty/background_cover'); ?>
		<div class="flex-center">
			<div class="content-box card-box col-8-max text-align-center">
			<div class="fancy-box">
				<h1 class="fancy-box-heading"><i class="fas fa-key"></i> <?php echo _s('Forgot password?'); ?></h1>
				<?php
                    if (Handler::cond('process_done')) {
                        ?>
				<div class="content-section"><?php echo _s("An email with instructions to reset your password has been sent to the registered email address. If you don't receive the instructions try checking your junk or spam filters."); ?></div>
				<?php
                    } elseif (Login::isLoggedUser()) {
                        ?>
				<?php if (Handler::cond('error')) {
                            ?>
				<div class="content-section"><?php echo Handler::var('error'); ?></div>
				<?php
                        } else {
                            ?>
				<div class="content-section"><?php echo _s('A previous email has been sent with instructions to reset your password. If you did not receive the instructions try checking your junk or spam filters.'); ?></div>
				<div class="content-section"><a href="<?php echo get_base_url('account/password-forgot'); ?>" class="btn btn-input accent"><?php echo _s('Resend instructions'); ?></a></div>
				<?php
                        }
                    } else {
                        ?>
				<div class="content-section"><?php echo _s('Enter your username or email address to continue. You may need to check your spam folder or whitelist %s', obfuscate(Settings::get('email_from_email'))); ?></div>
				<?php if (!$allowForm) { ?>
					<div class="content-section">
						<div class="growl static inline font-size-small">
							<?php echo _s('This functionality is disabled because email sending is not configured.'); ?> <?php echo _s('Please contact the site administrator.'); ?>
						</div>
					</div>
				<?php } ?>
				<form method="post" autocomplete="off" data-action="validate"<?php if (! $allowForm) { ?> inert<?php } ?>>
					<fieldset class="fancy-fieldset">
						<div>
							<input autofocus autocomplete="username" type="text" name="user-subject" id="form-user-subject" class="input" value="<?php echo Handler::var('safe_post')['user-subject'] ?? ''; ?>" placeholder="<?php echo _s('Username or Email address'); ?>" required>
							<div class="text-align-left red-warning font-size-small"><?php echo Handler::var('input_errors')['user-subject'] ?? ''; ?></div>
						</div>
					</fieldset>
					<?php require_theme_file('snippets/quickty/recaptcha_form'); ?>
					<div class="content-section">
						<button class="btn btn-input accent" type="submit"><i class="btn-icon fas fa-check-circle"></i><span class="btn-text"><?php echo _s('Submit'); ?></span></button>
					</div>
				</form>
				<?php
                    }
                ?>
			</div>
		</div>
	</div>
	<?php require_theme_file('snippets/quickty/top_left'); ?>
</div>
<?php if (Handler::var('post') && Handler::cond('error')) {
                    ?>
<script>
document.addEventListener("DOMContentLoaded", function() {
	PF.fn.growl.call(<?php echo json_encode(Handler::var('error')); ?>);
});
</script>
<?php
                }
require_theme_footer(); ?>
