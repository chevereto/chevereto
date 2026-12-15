<?php

use function Chevereto\Legacy\G\get_global;
use Chevereto\Legacy\G\Handler;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>

<?php
$listing = Handler::hasVar('listing') ? Handler::var('listing') : get_global('listing');
$tabs = (array) (get_global('tabs') ? get_global('tabs') : Handler::var('tabs'));
foreach ($tabs as $tab) {
    if (!in_array($tab['type'] ?? '', ['images', 'files'], true) || (isset($tab['list']) && $tab['list'] === false)) {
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
<div data-content="list-slideshow" data-tab="<?php echo $tab['id']; ?>" class="header--height header--centering list-slideshow user-select-none <?php echo implode(' ', $class); ?>">
	<a data-action="slideshow" class="header-link" title="<?php echo _s('Slideshow'); ?>"><span class="icon fas fa-play-circle"></span><span class="margin-left-5 phone-hide"><?php echo _s('Slideshow'); ?></span></a>
</div>
<?php
}
?>
