<?php

use function Chevereto\Legacy\G\get_global;
use function Chevereto\Legacy\G\safe_html;

use Chevereto\Legacy\G\Handler;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>

<?php
$owner = Handler::var('owner')
	?? get_global("owner");
// Profiles are behind the private gate, don't link guests to the login wall
$ownerLinkTag = Handler::cond('private_gate') ? 'span' : 'a';
?>
<div class="breadcrum-item pop-btn pop-btn-auto pop-keep-click pop-btn-desktop">
	<<?php echo $ownerLinkTag; ?> aria-label="<?php echo _s('Avatar'); ?>"<?php if ($ownerLinkTag === 'a') { ?> href="<?php echo $owner['url']; ?>"<?php } ?> class="user-image">
		<?php if (isset($owner['avatar']['url'])) {
    ?>
		<img class="user-image" src="<?php echo $owner['avatar']['url']; ?>" alt="<?php echo safe_html($owner['username']); ?>">
		<?php
} else {
        ?>
		<span class="user-image default-user-image"><span class="icon fas fa-user-circle"></span></span>
		<?php
    } ?>
	</<?php echo $ownerLinkTag; ?>>
</div>
