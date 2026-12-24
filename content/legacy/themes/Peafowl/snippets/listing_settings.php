<?php

use function Chevereto\Legacy\G\get_global;
use function Chevereto\Legacy\getSetting;
use Chevereto\Legacy\G\Handler;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>

<?php
$listing = Handler::hasVar('listing') ? Handler::var('listing') : get_global('listing');
$tabs = (array) (get_global('tabs') ? get_global('tabs') : Handler::var('tabs'));
foreach ($tabs as $tab) {
    if ((isset($tab['list']) && $tab['list'] === false) || ($tab['type'] ?? '') === 'tags') {
        continue;
    }
    $class = [];
    if ($tab['current'] && isset($listing) && (is_array($listing->output) == false || count($listing->output) == 0)) {
        $class[] = 'disabled';
    }
    if (!$tab['current']) {
        $class[] = 'hidden';
    }
?>
<div data-content="list-settings" data-tab="<?php echo $tab['id']; ?>" class="header--height header--centering list-settings <?php echo implode(' ', $class); ?>">
	<div class="pop-btn pop-btn-show pop-keep-click user-select-none" title="<?php echo _s('Listing settings'); ?>">
		<span class="btn btn-small default"><span class="btn-icon icon-listing-sizing" aria-hidden="true"><svg viewBox="0 0 16 16"><rect/><rect/><rect/><rect/></svg></span><span class="btn-text hidden" data-content="label"><?php echo _s('Listing settings'); ?></span></span>
		<div class="pop-box anchor-right arrow-box arrow-box-top margin-top-0">
			<div class="pop-box-inner pop-box-menu">
<?php if (in_array($tab['type'] ?? '', ['images', 'files'], true)) { ?>
				<div class="pop-box-label"><?php echo _s('Image listing size'); ?></div>
				<div class="list-settings-options" data-listing-setting="sizing">
					<button type="button" data-value="fluid"<?php echo getSetting('theme_image_listing_sizing') === 'fluid' ? ' class="current"' : ''; ?>><?php echo _s('Fluid'); ?></button>
					<button type="button" data-value="fixed"<?php echo getSetting('theme_image_listing_sizing') === 'fixed' ? ' class="current"' : ''; ?>><?php echo _s('Fixed'); ?></button>
				</div>
<?php } ?>
				<div class="pop-box-label"><?php echo _s('Listing columns'); ?> (<span data-content="listing-device" data-phone="<?php echo _s('Phone'); ?>" data-phablet="<?php echo _s('Phablet'); ?>" data-tablet="<?php echo _s('Tablet'); ?>" data-laptop="<?php echo _s('Laptop'); ?>" data-desktop="<?php echo _s('Desktop'); ?>"></span>)</div>
				<div class="list-settings-options" data-listing-setting="columns">
<?php foreach (range(1, 8) as $columns) { ?>
					<button type="button" data-value="<?php echo $columns; ?>"><?php echo $columns; ?></button>
<?php } ?>
				</div>
				<div class="or-separator margin-top-10 margin-bottom-5"></div>
				<ul>
					<li class="with-icon"><a data-action="listing-settings-reset"><span class="btn-icon fas fa-undo"></span><?php echo _s('Reset'); ?></a></li>
				</ul>
			</div>
		</div>
	</div>
</div>
<?php
}
?>
<script data-cfasync="false">
// Applies the visitor sizing before first paint
(function() {
	try {
		var sizing = JSON.parse(localStorage.getItem("listingSettings")).sizing;
		if (sizing !== "fluid" && sizing !== "fixed") return;
		document.querySelectorAll("[data-listing-setting=sizing] [data-value]").forEach(function(button) {
			button.classList.toggle("current", button.getAttribute("data-value") === sizing);
		});
	} catch (e) {}
})();
</script>
