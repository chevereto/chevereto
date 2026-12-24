<?php

use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\get_select_options_html;
use function Chevereto\Vars\env;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
echo read_the_docs_settings('listings', _s('Listings')); ?>
<div class="input-label">
    <label for="listing_items_per_page"><?php echo _s('List items per page'); ?></label>
    <div class="c2"><input type="number" min="1" max="<?php echo env()['CHEVERETO_MAX_LISTING_ITEMS_PER_PAGE']; ?>" name="listing_items_per_page" id="listing_items_per_page" class="text-input" value="<?php echo Settings::get('listing_items_per_page'); ?>" placeholder="<?php echo Settings::getDefault('listing_items_per_page'); ?>" required></div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['listing_items_per_page'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('How many items should be displayed per page listing.'); ?></div>
</div>
<div class="input-label">
    <label for="listing_pagination_mode"><?php echo _s('List pagination mode'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="listing_pagination_mode" id="listing_pagination_mode" class="text-input">
            <?php
            echo get_select_options_html(['endless' => _s('Endless scrolling'), 'classic' => _s('Classic pagination')], Settings::get('listing_pagination_mode')); ?>
        </select></div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['listing_pagination_mode'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('What pagination method should be used.'); ?></div>
</div>
<div class="input-label">
    <label for="listing_viewer"><?php echo _s('Listing viewer'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="listing_viewer" id="listing_viewer" class="text-input">
            <?php
            echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Handler::var('safe_post') ? Handler::var('safe_post')['listing_viewer'] : Settings::get('listing_viewer')); ?>
        </select></div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['listing_viewer'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('Enable this to use the listing viewer when clicking on an image.'); ?></div>
</div>
<div class="input-label">
    <label for="theme_image_listing_sizing"><?php echo _s('Image listing size'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="theme_image_listing_sizing" id="theme_image_listing_sizing" class="text-input">
        <?php
            echo get_select_options_html(
    ['fluid' => _s('Fluid'), 'fixed' => _s('Fixed')],
    Handler::var('safe_post')
                        ? Handler::var('safe_post')['theme_image_listing_sizing']
                        : Settings::get('theme_image_listing_sizing')
); ?>
        </select></div>
    <div class="input-below input-warning red-warning clear-both"><?php echo Handler::var('input_errors')['theme_image_listing_sizing'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('Both methods use a fixed width but fluid method uses automatic heights.'); ?></div>
</div>
<hr class="line-separator">
<div class="input-label">
    <label for="explore_albums_min_image_count"><?php echo _s('Album listing requirement'); ?> (<?php echo _s('explore'); ?>)</label>
    <div class="c2"><input type="number" min="1" name="explore_albums_min_image_count" id="explore_albums_min_image_count" class="text-input" value="<?php echo Settings::get('explore_albums_min_image_count'); ?>" placeholder="<?php echo Settings::getDefault('explore_albums_min_image_count'); ?>" required></div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['explore_albums_min_image_count'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('Sets the minimum content count needed to show %t in %s.', [
        '%t' => _s('Albums'),
        '%s' => _s('explore'),
    ]); ?></div>
</div>
<hr class="line-separator">
<div class="input-label">
    <label><?php echo _s('Listing columns number'); ?></label>
    <div class="input-below"><?php echo _s('Here you can set how many columns are used based on each target device.'); ?></div>
    <div class="device-columns" oninput="if (event.target.value && event.target.validity.valid) event.target.closest('.device-columns-item').style.setProperty('--columns', event.target.value)">
        <div class="device-columns-item" style="--columns: <?php echo (int) Settings::get('listing_columns_phone'); ?>">
            <span class="device-columns-screen device-columns-screen--phone" aria-hidden="true"></span>
            <label for="listing_columns_phone"><?php echo _s('Phone'); ?></label>
            <input type="number" name="listing_columns_phone" id="listing_columns_phone" class="text-input" value="<?php echo Settings::get('listing_columns_phone'); ?>" placeholder="<?php echo Settings::getDefault('listing_columns_phone'); ?>" pattern="\d*" min="1" max="7" required>
        </div>
        <div class="device-columns-item" style="--columns: <?php echo (int) Settings::get('listing_columns_phablet'); ?>">
            <span class="device-columns-screen device-columns-screen--phablet" aria-hidden="true"></span>
            <label for="listing_columns_phablet"><?php echo _s('Phablet'); ?></label>
            <input type="number" name="listing_columns_phablet" id="listing_columns_phablet" class="text-input" value="<?php echo Settings::get('listing_columns_phablet'); ?>" placeholder="<?php echo Settings::getDefault('listing_columns_phablet'); ?>" pattern="\d*" min="1" max="8" required>
        </div>
        <div class="device-columns-item" style="--columns: <?php echo (int) Settings::get('listing_columns_tablet'); ?>">
            <span class="device-columns-screen device-columns-screen--tablet" aria-hidden="true"></span>
            <label for="listing_columns_tablet"><?php echo _s('Tablet'); ?></label>
            <input type="number" name="listing_columns_tablet" id="listing_columns_tablet" class="text-input" value="<?php echo Settings::get('listing_columns_tablet'); ?>" placeholder="<?php echo Settings::getDefault('listing_columns_tablet'); ?>" pattern="\d*" min="1" max="8" required>
        </div>
        <div class="device-columns-item" style="--columns: <?php echo (int) Settings::get('listing_columns_laptop'); ?>">
            <span class="device-columns-screen device-columns-screen--laptop" aria-hidden="true"></span>
            <label for="listing_columns_laptop"><?php echo _s('Laptop'); ?></label>
            <input type="number" name="listing_columns_laptop" id="listing_columns_laptop" class="text-input" value="<?php echo Settings::get('listing_columns_laptop'); ?>" placeholder="<?php echo Settings::getDefault('listing_columns_laptop'); ?>" pattern="\d*" min="1" max="8" required>
        </div>
        <div class="device-columns-item" style="--columns: <?php echo (int) Settings::get('listing_columns_desktop'); ?>">
            <span class="device-columns-screen device-columns-screen--desktop" aria-hidden="true"></span>
            <label for="listing_columns_desktop"><?php echo _s('Desktop'); ?></label>
            <input type="number" name="listing_columns_desktop" id="listing_columns_desktop" class="text-input" value="<?php echo Settings::get('listing_columns_desktop'); ?>" placeholder="<?php echo Settings::getDefault('listing_columns_desktop'); ?>" pattern="\d*" min="1" max="8" required>
        </div>
    </div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['listing_columns'] ?? ''; ?></div>
</div>
