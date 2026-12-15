<?php

use Chevereto\Legacy\Classes\Login;
use Chevereto\Legacy\Classes\Settings;
use function Chevereto\Legacy\badgePaid;
use function Chevereto\Legacy\G\get_base_url;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\G\safe_html;
use function Chevereto\Legacy\get_select_options_html;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\inputDisabledPaid;
use function Chevereto\Vars\env;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
if (getSetting('website_mode') === 'personal' && getSetting('website_mode_personal_routing') === '/') {
    echo '<div class="margin-bottom-10"><span class="icon fas fa-info-circle color-fail"></span> '
        . _s('These settings do not have any effect as "%s" is overriding / (root).', [
            '%s' => '<b>' . _s('%s routing', _s('Single profile')) . '</b>',
        ])
        . '</div>';
}
echo read_the_docs_settings('homepage', _s('Homepage'));
$homepageCustomDisabled = ! (bool) (env()['CHEVERETO_ENABLE_HOMEPAGE_CUSTOM'] ?? true);
$homepageCustomBadge = badgePaid('lite');
$homepageCustomAttr = $homepageCustomDisabled
    ? (inputDisabledPaid('lite') ?: ' disabled')
    : ''; ?>
<div class="input-label">
    <label for="homepage_style"><?php echo _s('Style'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="homepage_style" id="homepage_style" class="text-input" data-combo="home-style-combo">
            <?php
            echo get_select_options_html([
                'landing' => _s('Landing page'),
                'split' => _s('Split landing + images'),
                'route_explore' => _s('Route %s', _s('explore')),
                'route_upload' => _s('Route %s', _s('upload')),
            ], Settings::get('homepage_style')); ?>
        </select></div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['homepage_style'] ?? ''; ?></div>
    <div class="input-below"><?php echo _s('Select the homepage style.'); ?></div>
</div>
<div id="home-style-combo">
    <div data-combo-value="landing split" class="switch-combo<?php if (!in_array((Handler::var('safe_post') ? Handler::var('safe_post')['homepage_style'] : Settings::get('homepage_style')), ['split', 'landing'])) {
                echo ' soft-hidden';
            } ?>">
        <?php
        foreach (Settings::get('homepage_cover_images') ?? [] as $k => $v) {
            $cover_index = $k + 1;
            $cover_label = 'homepage_cover_image_' . $k;
            $coverName = _s('Cover') . ' (' . $cover_index . ')'; ?>
            <div class="input-label">
                <?php echo $homepageCustomBadge; ?><label for="<?php echo $cover_label; ?>"><?php echo $coverName; ?></label>
                <div class="transparent-canvas dark margin-bottom-10 col-12-max col-12"><a href="<?php echo $v['url']; ?>" target="_blank"><img class="display-block" width="100%" src="<?php echo $v['url']; ?>"></a></div>
                <?php if (! $homepageCustomDisabled && count(Settings::get('homepage_cover_images')) > 1) {
                ?>
                    <div class="margin-top-10 margin-bottom-10">
                        <a class="btn btn-small default" data-confirm="<?php echo _s("Do you really want to delete?"); ?> <?php echo _s("This can't be undone."); ?>" href="<?php echo get_base_url('dashboard/settings/homepage/?action=delete-cover&cover=' . $cover_index . '&csrf_token=' . Handler::getAuthToken()); ?>"><i class="fas fa-trash-alt margin-right-5"></i><?php echo _s('Delete %s', $coverName); ?></a>
                    </div>
                <?php
            } ?>
                <div class="c5 phablet-c1">
                    <input id="<?php echo $cover_label; ?>" name="<?php echo $cover_label; ?>" type="file" accept="image/*"<?php echo $homepageCustomAttr; ?>>
                </div>
                <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['homepage_cover_image_' . $k] ?? ''; ?></div>
            </div>
        <?php
        } ?>
        <div class="input-label">
            <?php echo $homepageCustomBadge; ?><label for="homepage_cover_image_add"><?php echo _s('Add new cover image'); ?></label>
            <div class="c5 phablet-c1">
                <input id="homepage_cover_image_add" name="homepage_cover_image_add" type="file" accept="image/*"<?php echo $homepageCustomAttr; ?>>
            </div>
            <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['homepage_cover_image_add'] ?? ''; ?></div>
        </div>
        <hr class="line-separator">
        <div class="input-label">
            <?php echo $homepageCustomBadge; ?><label for="homepage_title_html"><?php echo _s('Title'); ?></label>
            <div class="c12 phablet-c1"><textarea<?php echo $homepageCustomAttr; ?> type="text" name="homepage_title_html" id="homepage_title_html" class="text-input r2 resize-vertical"><?php echo Settings::get('homepage_title_html'); ?></textarea></div>
            <div class="input-below"><?php echo _s('This will be added inside the homepage %s tag. Leave it blank to use the default contents.', safe_html('<h1>')); ?></div>
        </div>
        <div class="input-label">
            <?php echo $homepageCustomBadge; ?><label for="homepage_paragraph_html"><?php echo _s('Paragraph'); ?></label>
            <div class="c12 phablet-c1"><textarea<?php echo $homepageCustomAttr; ?> type="text" name="homepage_paragraph_html" id="homepage_paragraph_html" class="text-input r2 resize-vertical"><?php echo Settings::get('homepage_paragraph_html'); ?></textarea></div>
            <div class="input-below"><?php echo _s('This will be added inside the homepage %s tag. Leave it blank to use the default contents.', safe_html('<p>')); ?></div>
        </div>
        <hr class="line-separator">
        <div class="input-label">
            <?php echo $homepageCustomBadge; ?><label for="homepage_cta_color"><?php echo _s('Call to action button color'); ?></label>
            <div class="c5 phablet-c1"><select<?php echo $homepageCustomAttr; ?> type="text" name="homepage_cta_color" id="homepage_cta_color" class="text-input">
                    <?php
                    echo get_select_options_html(
                    [
                        'accent' => 'Accent',
                        'blue' => _s('Blue'),
                        'green' => _s('Green'),
                        'orange' => _s('Orange'),
                        'red' => _s('Red'),
                        'grey' => _s('Grey'),
                        'black' => _s('Black'),
                        'white' => _s('White'),
                        'default' => _s('Default'),
                    ],
                    Handler::var('safe_post')['homepage_cta_color']
                        ?? Settings::get('homepage_cta_color')
                ); ?>
                </select></div>
            <div class="input-below input-warning red-warning clear-both"><?php echo Handler::var('input_errors')['homepage_cta_color'] ?? ''; ?></div>
            <div class="input-below"><?php echo _s('Color of the homepage call to action button.'); ?></div>
        </div>
        <div class="input-label">
            <?php echo $homepageCustomBadge; ?><label for="homepage_cta_outline"><?php echo _s('Call to action outline style button'); ?></label>
            <div class="c5 phablet-c1"><select<?php echo $homepageCustomAttr; ?> type="text" name="homepage_cta_outline" id="homepage_cta_outline" class="text-input">
                    <?php
                    echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Settings::get('homepage_cta_outline')); ?>
                </select></div>
            <div class="input-below input-warning red-warning clear-both"><?php echo Handler::var('input_errors')['homepage_cta_outline'] ?? ''; ?></div>
            <div class="input-below"><?php echo _s('Enable this to use outline style for the homepage call to action button.'); ?></div>
        </div>
        <div class="input-label">
            <?php echo $homepageCustomBadge; ?><label for="homepage_cta_fn"><?php echo _s('Call to action functionality'); ?></label>
            <div class="c5 phablet-c1"><select<?php echo $homepageCustomAttr; ?> type="text" name="homepage_cta_fn" id="homepage_cta_fn" class="text-input" data-combo="cta-fn-combo">
                    <?php
                    echo get_select_options_html([
                        'cta-upload' => _s('Trigger uploader'),
                        'cta-link' => _s('Open URL'),
                    ], Settings::get('homepage_cta_fn')); ?>
                </select></div>
            <div class="input-warning red-warning"><?php echo Handler::var('input_errors')['homepage_cta_fn'] ?? ''; ?></div>
        </div>
        <div id="cta-fn-combo">
            <div data-combo-value="cta-link" class="switch-combo<?php if ((Handler::var('safe_post')['homepage_cta_fn'] ?? Settings::get('homepage_cta_fn')) !== 'cta-link') {
                        echo ' soft-hidden';
                    } ?>">
                <div class="input-label">
                    <?php echo $homepageCustomBadge; ?><label for="homepage_cta_fn_extra"><?php echo _s('Call to action URL'); ?></label>
                    <div class="c9 phablet-c1"><input<?php echo $homepageCustomAttr; ?> type="text" name="homepage_cta_fn_extra" id="homepage_cta_fn_extra" class="text-input" value="<?php echo Settings::get('homepage_cta_fn_extra'); ?>" placeholder="<?php echo _s('Enter an absolute or relative URL'); ?>" <?php echo ((Handler::var('safe_post')['homepage_cta_fn'] ?? Settings::get('homepage_cta_fn')) !== 'cta-link') ? 'data-required' : 'required'; ?>></div>
                    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['homepage_cta_fn_extra'] ?? ''; ?></div>
                    <div class="input-below"><?php echo _s('A relative URL like %r will be mapped to %l', ['%r' => 'page/welcome', '%l' => get_base_url('page/welcome')]); ?></div>
                </div>
            </div>
        </div>
        <div class="input-label">
            <?php echo $homepageCustomBadge; ?><label for="homepage_cta_html"><?php echo _s('Call to action HTML'); ?></label>
            <div class="c12 phablet-c1"><textarea<?php echo $homepageCustomAttr; ?> type="text" name="homepage_cta_html" id="homepage_cta_html" class="text-input r2 resize-vertical"><?php echo Settings::get('homepage_cta_html'); ?></textarea></div>
            <div class="input-below"><?php echo _s('This will be added inside the call to action %s tag. Leave it blank to use the default contents.', safe_html('<a>')); ?></div>
        </div>
    </div>
    <div data-combo-value="split" class="switch-combo<?php if ((Handler::var('safe_post') ? Handler::var('safe_post')['homepage_style'] : Settings::get('homepage_style')) !== 'split') {
                        echo ' soft-hidden';
                    } ?>">
        <div class="input-label">
            <label for="homepage_uids"><?php echo _s('User IDs'); ?></label>
            <div class="c4"><input type="text" name="homepage_uids" id="homepage_uids" class="text-input" value="<?php echo implode(',', (array) Settings::get('homepage_uids')); ?>" placeholder="<?php echo _s('Empty'); ?>" rel="tooltip" title="<?php echo _s('Your user id is: %s', Login::getUser()['id']); ?>" data-tipTip="right"></div>
            <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['homepage_uids'] ?? ''; ?></div>
            <div class="input-below"><?php echo _s('Comma-separated list of target user IDs (integers) to show most recent images on homepage. Leave it empty to display trending images.'); ?></div>
        </div>
    </div>
</div>
