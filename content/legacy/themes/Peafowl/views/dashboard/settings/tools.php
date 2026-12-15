<?php

use function Chevereto\Legacy\badgePaid;
use function Chevereto\Legacy\encodeID;
use function Chevereto\Legacy\G\get_base_url;
use function Chevereto\Legacy\inputDisabledPaid;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
echo read_the_docs_settings('tools', _s('Tools')); ?>
<div class="input-label">
    <label for="decode-id"><?php echo _s('Decode ID'); ?></label>
    <div class="phablet-c1">
        <input type="text" data-dashboard-tool="decodeId" name="decode-id" id="decode-id" class="c4 text-input" placeholder="<?php echo encodeID(1337); ?>"> <a class="btn btn-input btn-input-inline default" data-action="dashboardTool" data-tool="decodeId" data-args='{"id":"#decode-id"}' data-ajax-url="<?php echo get_base_url('/api/tools/id-decode/{id}'); ?>"><span class="loading display-inline-block"></span><span class="text"><?php echo _s('Decode ID'); ?></span></a>
    </div>
</div>
<div class="input-label">
    <label for="encode-id"><?php echo _s('Encode ID'); ?></label>
    <div class="phablet-c1">
        <input type="number" data-dashboard-tool="encodeId" min="1" name="encode-id" id="encode-id" class="c4 text-input" placeholder="1234"> <a class="btn btn-input btn-input-inline default" data-action="dashboardTool" data-tool="encodeId" data-args='{"id":"#encode-id"}' data-ajax-url="<?php echo get_base_url('/api/tools/id-encode/{id}'); ?>"><span class="loading display-inline-block"></span><span class="text"><?php echo _s('Encode ID'); ?></span></a>
    </div>
</div>
<hr class="line-separator">
<div class="input-label">
    <label for="test-email"><?php echo _s('Send test email'); ?></label>
    <div class="phablet-c1">
        <input type="email" data-dashboard-tool="testEmail" name="test-email" id="test-email" class="c4 text-input" placeholder="test@mail.com"> <a class="btn btn-input btn-input-inline default" data-action="dashboardTool" data-tool="testEmail" data-ajax-success-message="<?php echo _s('Test email sent successfully'); ?>" data-data='{"email":"#test-email"}' data-body="{email}" data-ajax-method="POST" data-ajax-url="<?php echo get_base_url('/api/tools/email-test'); ?>"><span class="loading display-inline-block"></span><span class="text"><?php echo _s('Send test email'); ?></span></a>
    </div>
    <div class="input-below"><?php echo _s('Use this to test how your emails are being delivered. We recommend you to use %s.', '<a rel="external" href="https://www.mail-tester.com/" target="_blank">mail-tester</a>'); ?></div>
</div>
<hr class="line-separator">
<div class="input-label">
    <label for="export-user"><?php echo _s('Export an user'); ?></label>
    <div class="phablet-c1">
        <input type="text" data-dashboard-tool="exportUser" name="export-user" id="export-user" class="c4 text-input" placeholder="<?php echo _s('Username'); ?>"> <a class="btn btn-input btn-input-inline default" data-action="dashboardTool" data-tool="exportUser" data-args='{"username":"#export-user"}' data-ajax-url="<?php echo get_base_url('/api/tools/user/{username}/export'); ?>"><span class="loading display-inline-block"></span><span class="text"><?php echo _s('Export user'); ?></span></a>
    </div>
    <div class="input-below"><?php echo _s("This will allow you to download a user's standard personal information in JSON format."); ?></div>
</div>
<hr class="line-separator">
<div class="input-label">
    <label for="storageId"><?php echo _s('Rebuild upload storage stats'); ?></label>
    <div class="phablet-c1">
        <input type="number" data-dashboard-tool="rebuildStorageStats" min="1" step="1" name="storageId" id="storageId" class="c4 text-input" placeholder="<?php echo _s('Storage id'); ?>"> <a class="btn btn-input btn-input-inline default" data-action="dashboardTool" data-tool="rebuildStorageStats" data-ajax-success-message="<?php echo _s('Storage stats rebuilt successfully'); ?>" data-args='{"id":"#storageId"}' data-body="{id}" data-ajax-method="POST" data-ajax-url="<?php echo get_base_url('/api/upload-storages/{id}/stats/rebuild'); ?>"><span class="loading display-inline-block"></span>
        <span class="text"><?php echo _s('Rebuild'); ?></span></a>
    </div>
    <div class="input-below"><?php echo _s('This will re-calculate the sum of all the files associated to the target storage.'); ?></div>
</div>
<div class="input-label">
    <label for="sourceStorageId"><?php echo _s('Migrate upload storage records'); ?></label>
    <div class="phablet-c1">
        <input type="number" data-dashboard-tool="migrateStorage" min="0" step="1" name="sourceStorageId" id="sourceStorageId" class="c5 text-input" placeholder="<?php echo _s('Source storage id'); ?>">
        <input type="number" data-dashboard-tool="migrateStorage" min="0" step="1" name="targetStorageId" id="targetStorageId" class="c5 text-input" placeholder="<?php echo _s('Target storage id'); ?>">
        <a class="btn btn-input btn-input-inline default" data-action="dashboardTool" data-tool="migrateStorage" data-args='{"id":"#sourceStorageId"}' data-data='{"to":"#targetStorageId"}' data-body="{to}" data-ajax-method="POST" data-ajax-url="<?php echo get_base_url('/api/upload-storages/{id}/records/migrate'); ?>">
            <span class="loading display-inline-block"></span>
            <span class="text"><?php echo _s('Migrate'); ?></span>
        </a>
    </div>
    <div class="input-below"><?php echo _s('This only updates the database. You must transfer the actual files to target storage container on your own. URL rewriting is strongly recommended. Use zero (0) for local storage.'); ?></div>
</div>
