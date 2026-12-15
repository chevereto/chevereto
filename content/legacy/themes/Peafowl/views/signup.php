<?php

use function Chevereto\Legacy\G\get_base_url;

use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\G\require_theme_file;
use function Chevereto\Legacy\G\require_theme_footer;
use function Chevereto\Legacy\getSetting;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>
<?php require_theme_file('head'); ?>
<body id="login" class="full--wh">
<?php
try {
	require_theme_file('custom_hooks/body_open');
} catch (Throwable $e) {
}
$allowForm = !getSetting('require_user_email_confirmation') || !empty(getSetting('email_mode'));
?>
	<div class="display-flex height-min-full">
		<?php require_theme_file('snippets/quickty/background_cover'); ?>
		<div class="flex-center">
			<div class="content-box card-box col-8-max text-align-center">
				<div class="fancy-box">
					<h1 class="fancy-box-heading"><i class="fas fa-user-plus"></i> <?php echo _s('Create account'); ?></h1>
					<div class="content-section"><?php echo _s('Already have an account? %s now.', '<a href="' . get_base_url('login') . '"><i class="fas fa-sign-in-alt margin-right-5"></i>' . _s('Login') . '</a>'); ?> <?php
                        if (Handler::cond('show_resend_activation')) {
                            ?><?php echo _s('If you have already signed up maybe you need to request to %s to activate your account.', '<a href="' . get_base_url('account/resend-activation') . '"><i class="fas fa-sync-alt margin-right-5"></i>' . _s('resend account activation') . '</a>'); ?><?php
                        } else {
                            ?><?php echo _s('You can also %s.', '<a href="' . get_base_url('account/resend-activation') . '"><i class="fas fa-sync-alt margin-right-5"></i>' . _s('resend account activation') . '</a>'); ?></div>
					<?php
                        }
                    ?>
					<?php if (!$allowForm) {?>
						<div class="content-section">
							<div class="growl static inline font-size-small">
								<?php echo _s('Account creation is disabled because email confirmation is required but email sending is not configured.'); ?> <?php echo _s('Please contact the site administrator.'); ?>
							</div>
						</div>
					<?php }?>
					<form class="content-section" method="post" autocomplete="off" data-action="validate"<?php if (! $allowForm) { ?> inert<?php } ?>>
						<fieldset class="fancy-fieldset">
							<div class="position-relative">
								<input autofocus autocomplete="email" name="email" tabindex="1" autocomplete="off" autocorrect="off" autocapitalize="off" type="email" placeholder="<?php echo _s('Email address'); ?>" class="input" required value="<?php echo Handler::var('safe_post')['email'] ?? ''; ?>">
								<div class="text-align-left red-warning font-size-small"><?php echo Handler::var('input_errors')['email'] ?? ''; ?></span>
							</div>
							<div class="position-relative">
								<input autocomplete="nickname" name="username" tabindex="2" autocomplete="off" autocorrect="off" autocapitalize="off" type="text" class="input" value="<?php echo Handler::var('safe_post')['username'] ?? ''; ?>" pattern="<?php echo Settings::USERNAME_PATTERN; ?>" rel="tooltip" title='<?php echo _s('%i to %f characters<br>Letters, numbers and "_"', ['%i' => Settings::USERNAME_MIN_LENGTH, '%f' => Settings::USERNAME_MAX_LENGTH]); ?>' data-tipTip="right" placeholder="<?php echo _s('Username'); ?>" required>
								<div class="text-align-left red-warning font-size-small"><?php echo Handler::var('input_errors')['username'] ?? ''; ?></div>
							</div>
							<div class="input-with-button margin-bottom-10 position-relative">
								<input autocomplete="new-password" name="password" tabindex="4" type="password" placeholder="<?php echo _s('Password'); ?>" class="input" pattern="<?php echo Settings::USER_PASSWORD_PATTERN; ?>" rel="tooltip" title="<?php echo _s('%d characters min', Settings::USER_PASSWORD_MIN_LENGTH); ?>" data-tipTip="right" required>
								<button type="button" class="input-action-icon cursor-pointer --hide-password" data-action="toggle-password">
									<span data-show-if="--hide-password" class="fas fa-eye-slash"></span>
									<span data-show-if="--show-password" class="fas fa-eye"></span>
								</button>
							</div>
							<?php
                                if (getSetting('user_minimum_age') > 0) {
                                    ?>
							<div class="input-label text-align-left">
								<div class="checkbox-label"><label for="form-minimum-age-signup"><input type="checkbox" name="minimum-age-signup" id="form-minimum-age-signup" value="1" required><?php echo _s("I'm at least %s years old", getSetting('user_minimum_age')); ?></label></div>
								<div class="text-align-left red-warning font-size-small"><?php echo Handler::var('input_errors')['minimum-age-signup'] ?? ''; ?></div>
							</div>
							<?php
                                } ?>
							<div class="input-label text-align-left">
								<div class="checkbox-label">
									<label for="signup-accept-terms-policies" data-shake="0">
										<input type="checkbox" name="signup-accept-terms-policies" id="signup-accept-terms-policies" value="1" required>
										<span><?php echo Handler::var('tos_privacy_agreement'); ?></span>
									</label>
								</div>
								<div class="text-align-left red-warning font-size-small"><?php echo Handler::var('input_errors')['signup-accept-terms-policies'] ?? ''; ?></div>
							</div>
						</fieldset>
						<?php require_theme_file('snippets/quickty/recaptcha_form'); ?>
						<div class="btn-container">
							<button class="btn btn-input accent" type="submit"><i class="btn-icon fas fa-user-plus"></i><span class="btn-text"><?php echo _s('Create account'); ?></span></button>
						</div>
					</form>
					<?php require_theme_file('snippets/quickty/login_providers'); ?>
				</div>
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
