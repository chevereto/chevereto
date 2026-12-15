<?php
use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\G\Handler;

use function Chevereto\Legacy\badgePaid;
use function Chevereto\Legacy\G\get_base_url;
use function Chevereto\Legacy\G\random_string;
use function Chevereto\Legacy\get_select_options_html;
use function Chevereto\Legacy\inputDisabledPaid;
use function Chevereto\Legacy\tooltipPaid;
use function Chevereto\Legacy\get_system_image_url;
use function Chevereto\Vars\env;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
echo read_the_docs_settings('logo', _s('Logo'));
$logoCustomDisabled = ! (bool) (env()['CHEVERETO_ENABLE_LOGO_CUSTOM'] ?? true);
$logoCustomBadge = badgePaid('lite');
$logoCustomAttr = $logoCustomDisabled
    ? (inputDisabledPaid('lite') ?: ' disabled')
    : '';
$logoToggleAttr = $logoCustomDisabled
    ? tooltipPaid('lite')
    : ''; ?>
<div class="input-label">
    <?php echo $logoCustomBadge; ?><label for="logo_type"><?php echo _s('Logo'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="logo_type" id="logo_type" class="text-input" data-combo="logo-combo"<?php echo $logoToggleAttr; ?>>
            <?php
            echo get_select_options_html(
                [
                    'vector' => _s('Vector'),
                    'image' => _s('Image'),
                    'text' => _s('Text')
                ],
                Handler::var('safe_post')
                    ? Handler::var('safe_post')['logo_type']
                    : Settings::get('logo_type')
            ); ?>
        </select></div>
    <div class="input-below input-warning red-warning clear-both"><?php echo Handler::var('input_errors')['logo_type'] ?? ''; ?></div>
    <div class="input-below clear-both"><?php echo _s('Text option uses the %s as logo.', '<a href="'.get_base_url('dashboard/settings/website').'">' . _s('Website name') . '</a>'); ?></div>
</div>
<div id="logo-combo">
<?php
$logoType = Handler::var('safe_post') && ! $logoCustomDisabled
    ? Handler::var('safe_post')['logo_type']
    : Settings::get('logo_type');
$logoComboVisibility = function (string ...$try) use ($logoType): string {
    return !in_array($logoType, $try)
        ? ' soft-hidden'
        : '';
}
?>
    <div data-combo-value="vector" class="input-label switch-combo<?php echo $logoComboVisibility('vector'); ?>">
        <?php echo $logoCustomBadge; ?><label for="logo_vector"><?php echo _s('Logo vector'); ?></label>
        <div class="transparent-canvas dark margin-bottom-10" style="max-width: 200px;"><img class="display-block" width="100%" src="<?php echo get_system_image_url(Settings::get('logo_vector')) . '?' . random_string(8); ?>"></div>
        <div class="c5 phablet-c1">
            <input id="logo_vector" name="logo_vector" type="file" accept="image/svg"<?php echo $logoCustomAttr; ?>>
        </div>
        <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['logo_vector'] ?? ''; ?></div>
        <div class="input-below"><?php echo _s('Vector version or your website logo in SVG format.'); ?></div>
    </div>
    <div data-combo-value="image" class="input-label switch-combo<?php echo $logoComboVisibility('image'); ?>">
        <?php echo $logoCustomBadge; ?><label for="logo_image"><?php echo _s('Logo image'); ?></label>
        <div class="transparent-canvas dark margin-bottom-10" style="max-width: 200px;"><img class="display-block" width="100%" src="<?php echo get_system_image_url(Settings::get('logo_image')) . '?' . random_string(8); ?>"></div>
        <div class="c5 phablet-c1">
            <input id="logo_image" name="logo_image" type="file" accept="image/*"<?php echo $logoCustomAttr; ?>>
        </div>
        <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['logo_image'] ?? ''; ?></div>
        <div class="input-below"><?php echo _s('Bitmap version or your website logo. PNG format is recommended.'); ?></div>
    </div>
    <div data-combo-value="vector image" class="input-label switch-combo<?php echo $logoComboVisibility('vector', 'image'); ?>">
        <?php echo $logoCustomBadge; ?><label for="theme_logo_height"><?php echo _s('Logo height'); ?></label>
        <div class="c4"><input<?php echo $logoCustomAttr; ?> type="number" min="0" pattern="\d+" name="theme_logo_height" id="theme_logo_height" class="text-input" value="<?php echo Settings::get('theme_logo_height'); ?>" placeholder="<?php echo _s('No value'); ?>"></div>
        <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['theme_logo_height'] ?? ''; ?></div>
        <div class="input-below"><?php echo _s('Use this to set the logo height if needed.'); ?></div>
    </div>
</div>
<hr class="line-separator">
<?php
$faviconDisabled = ! (bool) (env()['CHEVERETO_ENABLE_FAVICON'] ?? true);
?>
<div class="input-label">
    <?php echo badgePaid('lite'); ?><label for="favicon_image"><?php echo _s('Favicon image'); ?></label>
    <div class="transparent-canvas dark margin-bottom-10" style="max-width: 100px;"><img class="display-block" width="100%" src="<?php echo get_system_image_url(Settings::get('favicon_image')) . '?' . random_string(8); ?>"></div>
    <div class="c5 phablet-c1">
        <input id="favicon_image" name="favicon_image" type="file" accept="image/*"<?php echo $faviconDisabled ? (inputDisabledPaid('lite') ?: ' disabled') : ''; ?>>
    </div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['favicon_image'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('Image must have same width and height.'); ?></div>
</div>
