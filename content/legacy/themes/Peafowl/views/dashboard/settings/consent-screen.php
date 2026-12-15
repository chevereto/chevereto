<?php

use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\G\Handler;

use function Chevereto\Legacy\badgePaid;
use function Chevereto\Legacy\get_select_options_html;
use function Chevereto\Legacy\inputDisabledPaid;
use function Chevereto\Legacy\tooltipPaid;
use function Chevereto\Legacy\get_system_image_url;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>
<?php echo read_the_docs_settings('consent-screen', _s('Consent screen'));
$isPaidGated = Handler::cond('settings_paid');
$badge = $isPaidGated ? badgePaid('lite') : '';
$toggleAttr = $isPaidGated ? tooltipPaid('lite') : '';
$coverImageAttr = $isPaidGated
    ? (inputDisabledPaid('lite') ?: ' disabled')
    : ''; ?>
<div class="input-label"><i class="fas fa-info-circle"></i> <?php echo _s("Shows a consent screen before accessing the website. Useful for adult content websites where minors shouldn't be allowed."); ?></div>
<div class="input-label">
    <?php echo $badge; ?><label for="enable_consent_screen"><?php echo _s('Enable consent screen'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="enable_consent_screen" id="enable_consent_screen" class="text-input" data-combo="consent-screen-combo"<?php echo $toggleAttr; ?>>
            <?php
            echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Handler::var('safe_post') ? Handler::var('safe_post')['enable_consent_screen'] : Settings::get('enable_consent_screen')); ?>
        </select></div>
</div>
<div id="consent-screen-combo">
    <div data-combo-value="1" class="switch-combo <?php if (!(Handler::var('safe_post') ? Handler::var('safe_post')['enable_consent_screen'] : Settings::get('enable_consent_screen'))) {
                echo ' soft-hidden';
            } ?>">
        <div class="input-label">
            <?php echo $badge; ?><label for="consent_screen_cover_image"><?php echo _s('Consent screen cover image'); ?></label>
            <div class="transparent-canvas dark margin-bottom-10" style="max-width: 200px;"><img class="display-block" width="100%" src="<?php echo get_system_image_url(Settings::get('consent_screen_cover_image')); ?>"></div>
            <div class="c5 phablet-c1">
                <input id="consent_screen_cover_image" name="consent_screen_cover_image" type="file" accept="image/*"<?php echo $coverImageAttr; ?>>
            </div>
            <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['consent_screen_cover_image'] ?? ''; ?></div>
        </div>
    </div>
</div>
