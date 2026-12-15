<?php // @phpstan-ignore-next-line

use Chevereto\Legacy\Classes\Category;

if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>

<div class="input-label c8">
	 <label for="form-tag-name"><?php echo _s('Name'); ?></label>
	 <input type="text" id="form-tag-name" name="name" class="text-input" value="" placeholder="<?php echo _s('%s name', _n('Tag', 'Tags', 1)) ?>" required maxlength="32">
</div>
<div class="input-label">
	<label for="form-tag-description"><?php echo _s('Description'); ?> <span class="optional"><?php echo _s('optional'); ?></span></label>
	<textarea id="form-tag-description" name="description" class="text-input no-resize" data-rich-text placeholder="<?php echo _s('Brief description of this %s', _n('tag', 'tags', 1)); ?>"></textarea>
</div>
