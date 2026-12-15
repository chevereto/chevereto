<?php

use Chevereto\Legacy\Classes\Settings;
use Chevereto\Legacy\G\Handler;

use function Chevereto\Legacy\G\get_global;
use function Chevereto\Legacy\G\require_theme_file;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
$user_items_editor = get_global('user_items_editor') ?: Handler::var('user_items_editor');
$user_albums = $user_items_editor['user_albums'] ?? [];
$is_user = $user_albums !== []; ?>
<div class="input-label">
	<label for="form-image-title"><?php echo _s('Title'); ?> <span class="optional"><?php echo _s('optional'); ?></span></label>
	<input type="text" id="form-image-title" name="form-image-title" class="text-input" value="<?php echo Handler::var('image_safe_html')["title"] ?? ''; ?>" placeholder="<?php echo _s('Untitled %s', _n('image', 'images', 1)); ?>" maxlength="<?php echo Settings::IMAGE_TITLE_MAX_LENGTH; ?>">
</div>
<?php if ($is_user) { ?>
<div class="input-label">
	<label for="form-image-tags"><?php echo _n('Tag', 'Tags', 10); ?> <span class="optional"><?php echo _s('optional'); ?></span></label>
	<input autocomplete="off" data-autocomplete="tags" data-target="#form-image-tags-autocomplete" type="text" id="form-image-tags" name="form-image-tags" class="text-input" value="<?php echo Handler::var('image_safe_html')["tags_string"] ?? ''; ?>" placeholder="<?php echo _s('Multiple tags may be separated by commas'); ?>" maxlength="">
    <ul id="form-image-tags-autocomplete" class="content-tags content-tags-autocomplete hide-empty"></ul>
    <div class="input-below font-size-small"></div>
</div>
<?php } ?>
<?php if ($user_albums !== []) { ?>
<div id="move-existing-album" data-view="switchable" class="c8 input-label">
    <?php require_theme_file("snippets/form_move_existing_album"); ?>
</div>
<?php
    }
?>
<?php
    if (Handler::var('categories') !== []) {
        ?>
<div class="input-label c8">
	<?php require_theme_file('snippets/form_category'); ?>
</div>
<?php
    }
?>
<div class="checkbox-label"><span rel="template-tooltip" data-tiptip="right" data-title="<?php echo _s('Mark this if the image is not safe for work'); ?>"><label for="form-nsfw"><input class="float-left" type="checkbox" name="form-nsfw" id="form-nsfw"<?php if (Handler::hasVar('image') and Handler::var('image')['nsfw']) {
    echo ' checked';
}
if (!Handler::cond('allowed_nsfw_flagging')) {
    echo ' disabled';
}
?>><span class="no-select"><i class="fas fa-flag margin-right-5"></i><?php echo _s('Flag not safe'); ?></span></label></span></div>
<div class="input-label">
    <label for="form-image-description"><?php echo _s('Description'); ?> <span class="optional"><?php echo _s('optional'); ?></span></label>
    <textarea id="form-image-description" name="form-image-description" class="text-input resize-vertical" data-rich-text placeholder="<?php echo _s('Brief description of this %s', _n('image', 'images', 1)); ?>"><?php echo Handler::var('image_safe_html')["description"] ?? ''; ?></textarea>
</div>
