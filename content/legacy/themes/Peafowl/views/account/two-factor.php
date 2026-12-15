<?php

use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\G\require_theme_file;
use function Chevereto\Legacy\G\require_theme_footer;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>
<?php require_theme_file('head'); ?>
<body id="login" class="full--wh">
	<div data-modal="unable" class="hidden">
        <span class="modal-box-title"><i class="fas fa-question-circle"></i> <?php echo _s('Unable to authenticate?'); ?></span>
        <p><?php echo _s('If you lost your authentication device you must contact the system administrator.'); ?></p>
    </div>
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
				<h1 class="fancy-box-heading"><i class="fas fa-key"></i> <?php echo _s('Two-factor authentication'); ?></h1>
                <div class="content-section"><?php echo _s('Enter the security code from your authenticator app.'); ?></div>
                <form method="post" autocomplete="off" data-action="validate">
					<fieldset class="fancy-fieldset">
                        <div>
							<input autofocus inputmode="numeric" pattern="\d*" autocomplete="one-time-code" type="number" name="user-two-factor" id="form-user-two-factor" class="input" value="" placeholder="<?php echo _s('Security code'); ?>" required>
						</div>
						<div class="text-align-left red-warning font-size-small margin-top-5"><?php echo Handler::var('input_errors')['user-two-factor'] ?? ''; ?></div>
                        <div class="input-label-below text-align-right margin-top-5">
							<a class="user-select-none" data-modal="simple" data-target="unable"><i class="fas fa-question-circle margin-right-5"></i><?php echo _s('Unable to authenticate?'); ?></a>
						</div>
					</fieldset>
					<?php require_theme_file('snippets/quickty/recaptcha_form'); ?>
					<div class="btn-container">
						<button class="btn btn-input accent" type="submit"><i class="btn-icon fas fa-key"></i><span class="btn-text"><?php echo _s('Authenticate'); ?></span></button>
					</div>
				</form>
			</div>
		</div>
	</div>
	<?php require_theme_file('snippets/quickty/top_left'); ?>
</div>
<?php require_theme_footer(); ?>
