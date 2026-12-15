<?php

use Chevereto\Legacy\Classes\Settings;
use function Chevereto\Legacy\G\get_base_url;
use Chevereto\Legacy\G\Handler;
use Chevereto\PCRE;
use function Chevereto\Legacy\badgePaid;
use function Chevereto\Legacy\get_select_options_html;
use function Chevereto\Legacy\inputDisabledPaid;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
$routePattern = PCRE::RouteName->regex()->noDelimiters();
$isPaidGated = Handler::cond('settings_paid');
$badge = $isPaidGated ? badgePaid('pro') : '';
$inputAttr = $isPaidGated
    ? (inputDisabledPaid('pro') ?: ' disabled')
    : '';
echo read_the_docs_settings('routing', _s('Routing')); ?>
<div class="input-label"><i class="fas fa-info-circle"></i> <?php echo _s('Routing allows you to customize default route binds on the fly. Only alphanumeric, hyphen and underscore characters are allowed.'); ?></div>
<div class="input-label">
    <?php echo $badge; ?><label for="route_user"><?php echo _s('Routing'); ?> [<?php echo _s('User'); ?>]</label>
    <div class="c9 phablet-c1">
        <input type="text" name="route_user" id="route_user"<?php echo $inputAttr; ?> class="text-input" value="<?php echo Settings::get('route_user'); ?>" required pattern="<?php echo $routePattern; ?>" placeholder="user">
    </div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['route_user'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('Routing for %s', get_base_url('user/&lt;id&gt;')); ?></div>
</div>
<div class="input-label">
    <?php echo $badge; ?><label for="route_image"><?php echo _s('Routing'); ?> [<?php echo _s('Image'); ?>]</label>
    <div class="c9 phablet-c1">
        <input type="text" name="route_image" id="route_image"<?php echo $inputAttr; ?> class="text-input" value="<?php echo Settings::get('route_image'); ?>" required pattern="<?php echo $routePattern; ?>" placeholder="image">
    </div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['route_image'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('Routing for %s', get_base_url('image/&lt;id&gt;')); ?></div>
</div>
<div class="input-label">
    <?php echo $badge; ?><label for="route_video"><?php echo _s('Routing'); ?> [<?php echo _s('Video'); ?>]</label>
    <div class="c9 phablet-c1">
        <input type="text" name="route_video" id="route_video"<?php echo $inputAttr; ?> class="text-input" value="<?php echo Settings::get('route_video'); ?>" required pattern="<?php echo $routePattern; ?>" placeholder="video">
    </div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['route_video'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('Routing for %s', get_base_url('video/&lt;id&gt;')); ?></div>
</div>
<div class="input-label">
    <?php echo $badge; ?><label for="route_album"><?php echo _s('Routing'); ?> [<?php echo _s('Album'); ?>]</label>
    <div class="c9 phablet-c1">
        <input type="text" name="route_album" id="route_album"<?php echo $inputAttr; ?> class="text-input" value="<?php echo Settings::get('route_album'); ?>" required pattern="<?php echo $routePattern; ?>" placeholder="album">
    </div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['route_album'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('Routing for %s', get_base_url('album/&lt;id&gt;')); ?></div>
</div>
<hr class="line-separator">
<div class="input-label">
    <?php echo $badge; ?><label for="root_route"><?php echo _s('Routing'); ?> [<?php echo _s('Root'); ?>]</label>
    <div class="c5 phablet-c1"><select type="text" name="root_route" id="root_route" class="text-input"<?php echo $inputAttr; ?>>
        <?php
                foreach ([
                    'user' => _s('User'),
                    'album' => _s('Album'),
                    'image' => _s('Image') . ' | ' . _s('Video'),
                ] as $k => $v) {
                    $sel_root_route = $k == Settings::get('root_route')
                        ? ' selected' : '';
                    echo '<option value="' . $k . '"' . $sel_root_route . '>' . $v . '</option>' . "\n";
                } ?>
    </select></div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['root_route'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('Determine which content to resolve on root route.'); ?></div>
</div>
<hr class="line-separator">
<?php foreach (['image', 'album'] as $v) {
                    ?>
<div class="input-label">
    <?php echo $badge; ?><label for="seo_<?php echo $v; ?>_urls"><?php echo _s('SEO URLs'); ?> [<?php echo _s(ucfirst($v)); ?>]</label>
    <div class="c5 phablet-c1"><select type="text" name="seo_<?php echo $v; ?>_urls" id="seo_<?php echo $v; ?>_urls" class="text-input"<?php echo $inputAttr; ?>>
        <?php
                    echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Settings::get('seo_' . $v . '_urls')); ?>
    </select></div>
    <div class="input-below"><?php echo _s('Enable this if you want to use SEO %s URLs.', _s($v)); ?></div>
</div>
<?php
                } ?>
