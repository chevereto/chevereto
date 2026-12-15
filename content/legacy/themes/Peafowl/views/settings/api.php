<?php

use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\G\Handler;

use function Chevereto\Legacy\G\get_base_url;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\time_elapsed_string;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
$api_date = Handler::var('api_v1_date_created'); ?>
<div class="growl static inline font-size-small"><?php
    echo _s(
    'Learn about %s at %t %d.',
    [
                '%t' => 'Chevereto',
                '%s' => '<b><i class="fas fa-project-diagram"></i> API</b>',
                '%d' => '<a rel="external" href="https://v5-user.chevereto.com/settings/api" target="_blank">' . _s('documentation') . '</a>',
            ]
); ?></div>
<div class="input-label"><i class="fas fa-info-circle"></i> <?php echo _s('The API enables to programmatically interact with %s.', 'Chevereto'); ?></div>
<div>
    <?php
        $api = get_base_url('api/files', true);
        $key = 'YOUR_API_KEY';
        $code = <<<COMMAND
        curl --fail-with-body -X POST \
            -H "X-API-Key: $key" \
            -H "Content-Type: multipart/form-data" \
            -F "file=@image.jpeg" \
            $api
        COMMAND;
    ?>
    <div class="margin-bottom-10 margin-top-10">
        <code class="code code--command display-inline-block" data-click="select-all"><?php echo $code; ?></code>
    </div>
    <p><?php echo _s('Check the %s documentation to learn more.', '<a rel="external" href="https://v5-docs.chevereto.com/api/" target="_blank">API</a>'); ?></p>
</div>
<div class="input-label">
    <label for="api_v1_key"><?php echo _s('%s key', _s('API')); ?></label>
    <?php if (Handler::hasVar('api_v1_key')) { ?>
    <div class="input-below"><span class="highlight padding-5 display-inline-block"><i class="fas fa-exclamation-triangle"></i> <?php echo _s('Store the %s in a secure location as it will be shown just once.', _s('%s key', _s('API'))); ?></span></div>
    <div class="c12 phablet-c1 position-relative margin-top-10">
        <input readonly type="text" data-focus="select-all" name="api_v1_key" id="api_v1_key" class="text-input" value="<?php echo Handler::var('api_v1_key'); ?>">
        <button type="button" class="input-action" data-action="copy" data-action-target="#api_v1_key"><i class="far fa-copy"></i> <?php echo _s('copy'); ?></button>
    </div>
    <?php } ?>
    <div class="margin-top-10">
        <p><?php echo Handler::var('api_v1_public_display'); ?></p>
        <?php echo '<i class="far fa-clock"></i> <span title="' . $api_date . '">' . time_elapsed_string($api_date) . '</span>'; ?>
    </div>
    <div class="margin-top-10">
        <button type="button" class="btn btn-small default" data-confirm="<?php echo _s("Are you sure that you want to revoke the existing %s?", _s('%s key', _s('API'))); ?>" data-submit-fn="CHV.fn.user_api.delete.submit" data-ajax-deferred="CHV.fn.user_api.delete.deferred"><span class="icon fas fa-redo"></span><span class="margin-left-5"><?php echo _s('Regen key'); ?></span></button>
    </div>
</div>
