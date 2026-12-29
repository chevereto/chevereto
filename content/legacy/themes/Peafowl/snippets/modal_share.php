<?php

use function Chevereto\Legacy\G\get_global;
use Chevereto\Legacy\G\Handler;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>
<?php $share_links_array = Handler::hasVar('share_links_array') ? Handler::var('share_links_array') : get_global("share_links_array"); ?>
<div id="modal-share" class="hidden">
	<span class="modal-box-title"><i class="fa-solid fa-share"></i> <?php echo _s('Share'); ?></span>
    <div class="image-preview"></div>
    <p class="highlight margin-bottom-20 font-size-small text-align-center padding-5" data-content="privacy-private">__privacy_notes__</p>
	<ul class="panel-share-networks">
		<?php echo join("", $share_links_array ?? []); ?>
	</ul>
	<div class="input-label margin-bottom-0">
        <label for="modal-share-url"><?php echo _s('Link'); ?></label>
        <div class="position-relative">
            <input type="text" name="modal-share-url" id="modal-share-url" class="text-input" value="__url__" data-focus="select-all" readonly>
            <button type="button" class="input-action" data-action="copy" data-action-target="#modal-share-url" value=""><i class="far fa-copy"></i> <?php echo _s('copy'); ?></button>
        </div>
    </div>
    <div class="input-label margin-top-20 margin-bottom-0 hidden" data-content="share-embed-codes">
        <label for="modal-share-embed-toggle"><?php echo _s('Embed codes'); ?></label>
        <div class="c8 margin-bottom-10">
            <select name="modal-share-embed-toggle" id="modal-share-embed-toggle" class="text-input" data-combo="modal-share-embed-toggle-combo">
                <?php
                    foreach (get_global('embed_share_tpl') ?? [] as $value) {
                        echo '<optgroup label="' . $value['label'] . '">' . "\n";
                        foreach ($value['options'] as $k => $v) {
                            if ($k === 'delete-links') {
                                continue;
                            }
                            echo '	<option value="' . $k . '" data-size="' . $v["size"] . '">' . $v["label"] . '</option>' . "\n";
                        }
                        echo '</optgroup>';
                    }
                ?>
            </select>
        </div>
        <div id="modal-share-embed-toggle-combo" class="position-relative">
            <?php
                $i = 0;
                foreach (get_global('embed_share_tpl') ?? [] as $value) {
                    foreach ($value['options'] as $k => $v) {
                        echo '<div data-combo-value="' . $k . '" class="switch-combo' . ($i > 0 ? " soft-hidden" : "") . '">
                            <textarea id="modal-share-embed-code-' . $i . '" class="r3 resize-vertical" name="' . $k . '" data-size="' . $v["size"] . '" data-focus="select-all" readonly></textarea>
                            <button type="button" class="input-action" data-action="copy" data-action-target="#modal-share-embed-code-' . $i . '"><i class="far fa-copy"></i> ' . _s('copy') . '</button>
                        </div>' . "\n";
                        $i++;
                    }
                }
            ?>
        </div>
    </div>
</div>
