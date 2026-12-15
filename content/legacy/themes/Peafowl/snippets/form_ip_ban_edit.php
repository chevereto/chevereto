<?php

use function Chevereto\Legacy\G\datetimegmt;
use Chevereto\Legacy\G\Handler;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>
<div class="input-label c8">
	 <label for="form-ip_ban-ip"><?php echo _s('IP address'); ?></label>
	 <input type="text" <?php if (Handler::var('image') !== null) {
    echo 'readonly';
} ?> id="form-ip_ban-ip" name="form-ip_ban-ip" class="text-input" value="<?php  echo Handler::var('content_ip') ?? ''; ?>" placeholder="127.0.0.1" required>
	 <div class="input-below font-size-small"><?php echo _s('You can use wildcard * characters.'); ?></div>
</div>
<div class="input-label">
	 <div class="c8">
		<label for="form-ip_ban-expires"><?php echo _s('Expiration date'); ?> <span class="optional"><?php echo _s('optional'); ?></span></label>
		<input type="datetime" id="form-ip_ban-expires" name="form-ip_ban-expires" class="text-input" value="" placeholder="<?php echo _s('YYYY-MM-DD HH:MM:SS'); ?>" pattern="^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2}$" rel="template-tooltip" data-tiptip="right" data-title="<?php echo _s('Example') . ' ' . datetimegmt(); ?>">
	 </div>
	 <div class="input-below font-size-small"><?php echo _s('Until which date this IP address will be banned? Leave it empty for no expiration.'); ?></div>
</div>
<div class="input-label">
	<label for="form-ip_ban-message"><?php echo _s('Message'); ?> <span class="optional"><?php echo _s('optional'); ?></span></label>
	<textarea id="form-ip_ban-message" name="form-ip_ban-message" class="text-input no-resize" placeholder="<?php echo _s('Text message, HTML or a redirect URL'); ?>"></textarea>
</div>
