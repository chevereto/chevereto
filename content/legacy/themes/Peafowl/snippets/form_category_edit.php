<?php // @phpstan-ignore-next-line

use Chevereto\Legacy\Classes\Category;

if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>

<div class="input-label c8">
	 <label for="form-category-name"><?php echo _s('Name'); ?></label>
	 <input type="text" id="form-category-name" name="name" class="text-input" value="" placeholder="<?php echo _s('%s name', _s('Category')) ?>" required maxlength="32">
</div>
<div class="input-label c8">
	 <label for="form-category-url_key"><?php echo _s('URL key'); ?></label>
     <input type="text" id="form-category-url_key" name="url_key" class="text-input" value="" placeholder="<?php echo _s('%s URL key', _s('Category')) ?>" required rel="template-tooltip" data-tiptip="right" data-title="<?php echo _s('Only letters, numbers, and hyphens'); ?>" pattern="<?php echo Category::URL_KEY_PATTERN; ?>">
</div>
<div class="input-label">
	<label for="form-category-description"><?php echo _s('Description'); ?> <span class="optional"><?php echo _s('optional'); ?></span></label>
	<textarea id="form-category-description" name="description" class="text-input no-resize" data-rich-text placeholder="<?php echo _s('Brief description of this %s', _s('category')); ?>"></textarea>
</div>
