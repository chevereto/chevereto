<?php

use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\G\Handler;

use function Chevereto\Legacy\badgePaid;
use function Chevereto\Legacy\get_select_options_html;
use function Chevereto\Legacy\inputDisabledPaid;
use function Chevereto\Legacy\tooltipPaid;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
echo read_the_docs_settings('external-services', _s('External services'));
$isPaidGated = Handler::cond('settings_paid');
$badge = $isPaidGated ? badgePaid('pro') : '';
$toggleAttr = $isPaidGated ? tooltipPaid('pro') : '';
$inputAttr = $isPaidGated
    ? (inputDisabledPaid('pro') ?: ' disabled')
    : ''; ?>

<div class="input-label">
    <?php echo $badge; ?><label for="comments_api"><?php echo _s('Comments API'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="comments_api" id="comments_api" class="text-input" data-combo="comments_api-combo"<?php echo $toggleAttr; ?>>
        <?php
                echo get_select_options_html([
                    'disqus' => 'Disqus',
                    'js' => 'JavaScript/HTML',
                ], Handler::var('safe_post') ? Handler::var('safe_post')['comments_api'] : Settings::get('comments_api')); ?>
    </select></div>
    <div class="input-below"><?php echo _s('Disqus API works with %s.', '<a rel="external" href="https://help.disqus.com/customer/portal/articles/236206" target="_blank">Single Sign-On</a> (SSO)'); ?></div>
</div>
<div id="comments_api-combo">
    <div data-combo-value="disqus" class="switch-combo<?php if ((Handler::var('safe_post') ? Handler::var('safe_post')['comments_api'] : Settings::get('comments_api')) !== 'disqus') {
                    echo ' soft-hidden';
                } ?>">
        <div class="c9 phablet-c1">
            <div class="input-label">
                <?php echo $badge; ?><label for="disqus_shortname"><?php echo _s('Disqus shortname'); ?></label>
                <input type="text" name="disqus_shortname" id="disqus_shortname"<?php echo $inputAttr; ?> class="text-input" value="<?php echo Handler::var('safe_post')['disqus_shortname'] ?? Settings::get('disqus_shortname'); ?>">
                <div class="input-warning red-warning"><?php echo Handler::var('input_errors')['disqus_shortname'] ?? ''; ?></div>
            </div>
            <div class="input-label">
                <?php echo $badge; ?><label for="disqus_secret_key"><?php echo _s('%s secret key', 'Disqus'); ?></label>
                <input type="text" name="disqus_secret_key" id="disqus_secret_key"<?php echo $inputAttr; ?> class="text-input" value="<?php echo Handler::var('safe_post')['disqus_secret_key'] ?? Settings::get('disqus_secret_key'); ?>">
                <div class="input-warning red-warning"><?php echo Handler::var('input_errors')['disqus_secret_key'] ?? ''; ?></div>
            </div>
            <div class="input-label">
                <?php echo $badge; ?><label for="disqus_public_key"><?php echo _s('%s public key', 'Disqus'); ?></label>
                <input type="text" name="disqus_public_key" id="disqus_public_key"<?php echo $inputAttr; ?> class="text-input" value="<?php echo Handler::var('safe_post')['disqus_public_key'] ?? Settings::get('disqus_public_key'); ?>">
                <div class="input-warning red-warning"><?php echo Handler::var('input_errors')['disqus_public_key'] ?? ''; ?></div>
            </div>
        </div>
    </div>
    <div data-combo-value="js" class="switch-combo<?php if ((Handler::var('safe_post') ? Handler::var('safe_post')['comments_api'] : Settings::get('comments_api')) !== 'js') {
                    echo ' soft-hidden';
                } ?>">
        <div class="input-label">
            <?php echo $badge; ?><label for="comment_code"><?php echo _s('Comment code'); ?></label>
            <div class="c12 phablet-c1"><textarea type="text" name="comment_code" id="comment_code"<?php echo $inputAttr; ?> class="text-input r4" value="" placeholder="<?php echo _s('Disqus, Facebook or anything you want. It will be used in image view.'); ?>"><?php echo Settings::get('comment_code'); ?></textarea></div>
            <div class="input-below"><?php echo _s('You can use placeholders: %s', '<code class="code" data-click="select-all">{{ PAGE_URL }}</code> <code class="code" data-click="select-all">{{ PAGE_ID }}</code> <code class="code" data-click="select-all">{{ PAGE_TITLE }}</code> <code class="code" data-click="select-all">{{ LANGUAGE_CODE }}</code>'); ?></div>
        </div>
    </div>
</div>
<hr class="line-separator">
<div class="input-label">
    <?php echo $badge; ?><label for="analytics_code"><?php echo _s('Analytics code'); ?></label>
    <div class="c12 phablet-c1"><textarea type="text" name="analytics_code" id="analytics_code"<?php echo $inputAttr; ?> class="text-input r4" value="" placeholder="<?php echo _s('Google Analytics or anything you want. It will be added to the theme footer.'); ?>"><?php echo Settings::get('analytics_code'); ?></textarea></div>
</div>
<hr class="line-separator"></hr>
<div class="input-label">
    <?php echo $badge; ?><label for="akismet"><?php echo _s('%s spam protection', 'Akismet'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="akismet" id="akismet" class="text-input" data-combo="akismet-combo"<?php echo $toggleAttr; ?>>
        <?php
                echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Handler::var('safe_post') ? Handler::var('safe_post')['akismet'] : Settings::get('akismet')); ?>
    </select></div>
    <div class="input-below"><?php echo _s('Enable this to use %l to block spam on %c.', [
                                                            '%l' => '<a rel="external" href="https://akismet.com/" target="_blank">Akismet</a>',
                                                            '%c' => _s('user generated content')
                                                        ]); ?></div>
</div>
<div id="akismet-combo" class="c9 phablet-c1">
    <div data-combo-value="1" class="switch-combo<?php if (!(Handler::var('safe_post') ? Handler::var('safe_post')['akismet'] : Settings::get('akismet'))) {
                                                            echo ' soft-hidden';
                                                        } ?>">
        <div class="input-label">
            <?php echo $badge; ?><label for="akismet_api_key"><?php echo _s('%s API key', 'Akismet'); ?></label>
            <input type="text" name="akismet_api_key" id="akismet_api_key"<?php echo $inputAttr; ?> class="text-input" value="<?php echo Handler::var('safe_post')['akismet_api_key'] ?? Settings::get('akismet_api_key'); ?>" >
            <div class="input-warning red-warning"><?php echo Handler::var('input_errors')['akismet_api_key'] ?? ''; ?></div>
        </div>
    </div>
</div>
<div class="input-label">
    <?php echo $badge; ?><label for="stopforumspam"><?php echo _s('%s spam protection', 'StopForumSpam'); ?></label>
    <div class="c5 phablet-c1"><select type="text" name="stopforumspam" id="stopforumspam" class="text-input"<?php echo $inputAttr; ?>>
        <?php
                echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Handler::var('safe_post') ? Handler::var('safe_post')['stopforumspam'] : Settings::get('stopforumspam')); ?>
    </select></div>
    <div class="input-below"><?php echo _s('Enable this to use %l to block spam on %c.', [
                                                            '%l' => '<a rel="external" href="https://stopforumspam.com/" target="_blank">StopForumSpam</a>',
                                                            '%c' => _s('user signup')
                                                        ]); ?></div>
</div>
<hr class="line-separator">
<div class="input-label">
    <?php echo $badge; ?><label for="captcha">CAPTCHA</label>
    <div class="c5 phablet-c1"><select type="text" name="captcha" id="captcha" class="text-input" data-combo="captcha-combo"<?php echo $toggleAttr; ?>>
        <?php
                echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Handler::var('safe_post') ? Handler::var('safe_post')['captcha'] : Settings::get('captcha')); ?>
    </select></div>
</div>
<div id="captcha-combo">
    <div data-combo-value="1" class="switch-combo<?php if (!(Handler::var('safe_post') ? Handler::var('safe_post')['captcha'] : Settings::get('captcha'))) {
                    echo ' soft-hidden';
                } ?>">
        <div class="input-label">
            <?php echo $badge; ?><label for="captcha_api">CAPTCHA API</label>
            <div class="c5 phablet-c1"><select type="text" name="captcha_api" id="captcha_api" class="text-input"<?php echo $inputAttr; ?>>
                <?php
                echo get_select_options_html(
                    [
                        '2' => 'reCAPTCHA V2',
                        '3' => 'reCAPTCHA V3',
                        'hcaptcha' => 'hCaptcha',
                        'turnstile' => 'Cloudflare Turnstile',
                    ],
                    Handler::var('safe_post')
                        ? Handler::var('safe_post')['captcha_api']
                        : Settings::get('captcha_api')
                ); ?>
            </select></div>
        </div>
        <div class="c9 phablet-c1">
            <div class="input-label">
                <?php echo $badge; ?><label for="captcha_sitekey"><?php echo _s('%s site key', 'CAPTCHA'); ?></label>
                <input type="text" name="captcha_sitekey" id="captcha_sitekey"<?php echo $inputAttr; ?> class="text-input" value="<?php echo Handler::var('safe_post')['captcha_sitekey'] ?? Settings::get('captcha_sitekey'); ?>">
                <div class="input-warning red-warning"><?php echo Handler::var('input_errors')['captcha_sitekey'] ?? ''; ?></div>
            </div>
            <div class="input-label">
                <?php echo $badge; ?><label for="captcha_secret"><?php echo _s('%s secret key', 'CAPTCHA'); ?></label>
                <input type="text" name="captcha_secret" id="captcha_secret"<?php echo $inputAttr; ?> class="text-input" value="<?php echo Handler::var('safe_post')['captcha_secret'] ?? Settings::get('captcha_secret'); ?>">
                <div class="input-warning red-warning"><?php echo Handler::var('input_errors')['captcha_secret'] ?? ''; ?></div>
            </div>
        </div>
        <div class="input-label">
            <div class="c9 phablet-c1">
                <?php echo $badge; ?><label for="captcha_threshold"><?php echo _s('%s threshold', 'CAPTCHA'); ?></label>
                <div class="c2">
                    <input type="number" min="0" name="captcha_threshold" id="captcha_threshold"<?php echo $inputAttr; ?> class="text-input" value="<?php echo Handler::var('safe_post')['captcha_threshold'] ?? Settings::get('captcha_threshold'); ?>">
                </div>
            </div>
            <div class="input-below"><?php echo _s('How many failed attempts are needed to ask for CAPTCHA? Use zero (0) to always show CAPTCHA.'); ?></div>
        </div>
        <div class="input-label">
            <?php echo $badge; ?><label for="force_captcha_contact_page"><?php echo _s('Force %s on contact page', 'CAPTCHA'); ?></label>
            <div class="c5 phablet-c1"><select type="text" name="force_captcha_contact_page" id="force_captcha_contact_page" class="text-input"<?php echo $inputAttr; ?>>
                <?php
                echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Handler::var('safe_post') ? Handler::var('safe_post')['force_captcha_contact_page'] : Settings::get('force_captcha_contact_page')); ?>
            </select></div>
            <div class="input-below"><?php echo _s('Enable this to always show %s on contact page.', 'CAPTCHA'); ?></div>
        </div>
    </div>
</div>
<hr class="line-separator"></hr>
<div class="input-label">
    <?php echo $badge; ?><label for="arachnid">Project Arachnid</label>
    <div class="c5 phablet-c1"><select type="text" name="arachnid" id="arachnid" class="text-input" data-combo="arachnid-combo"<?php echo $toggleAttr; ?>>
        <?php
            echo get_select_options_html([1 => _s('Enabled'), 0 => _s('Disabled')], Handler::var('safe_post') ? Handler::var('safe_post')['arachnid'] : Settings::get('arachnid')); ?>
    </select></div>
    <div class="input-below"><?php echo _s('Use %s to combat child sexual abuse material (CSAM).', '<a rel="external" href="https://projectarachnid.ca/" target="_blank">Project Arachnid</a>'); ?></div>
    <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['arachnid'] ?? ''; ?></div>
</div>
<div id="arachnid-combo" class="c12 phablet-c1">
    <div data-combo-value="1" class="switch-combo<?php if ((Handler::var('safe_post') ? Handler::var('safe_post')['arachnid'] : Settings::get('arachnid')) == 0) {
                echo ' soft-hidden';
            } ?>">
        <div class="input-label">
            <?php echo $badge; ?><label for="arachnid_api_username"><?php echo _s('Project Arachnid API username'); ?></label>
            <input type="text" name="arachnid_api_username" id="arachnid_api_username"<?php echo $inputAttr; ?> class="text-input" value="<?php echo Handler::var('safe_post')['arachnid_api_username'] ?? Settings::get('arachnid_api_username'); ?>" placeholder="">
            <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['arachnid_api_username'] ?? ''; ?></div>
        </div>
        <div class="input-label">
            <?php echo $badge; ?><label for="arachnid_api_password"><?php echo _s('Project Arachnid API password'); ?></label>
            <input type="text" name="arachnid_api_password" id="arachnid_api_password"<?php echo $inputAttr; ?> class="text-input" value="<?php echo Handler::var('safe_post')['arachnid_api_password'] ?? Settings::get('arachnid_api_password'); ?>" placeholder="">
            <div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['arachnid_api_password'] ?? ''; ?></div>
        </div>
    </div>
</div>
<hr class="line-separator"></hr>
<div class="input-label">
    <?php echo $badge; ?><label for="twitter_account"><?php echo _s('%s account', 'X'); ?></label>
    <div class="c5 phablet-c1">
        <input type="text" name="twitter_account" id="twitter_account"<?php echo $inputAttr; ?> class="text-input" placeholder="chevereto" value="<?php echo Handler::var('safe_post')['twitter_account'] ?? Settings::get('twitter_account'); ?>">
    </div>
    <div class="input-warning red-warning"><?php echo Handler::var('input_errors')['twitter_account'] ?? ''; ?></div>
</div>
