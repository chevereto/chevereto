<?php // @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>

<div class="input-label c15">
	 <label for="form-path"><?php echo _s('Path'); ?></label>
	 <input type="text" id="form-path" name="form-path" class="text-input" value="" placeholder="<?php echo _s('Local path (absolute)'); ?>" required>
</div>
<div class="input-label">
	 <div class="c15">
		<label for="form-structure"><?php echo _s('Directory structure'); ?></label>
		<select name="form-structure" id="form-structure" class="text-input">
			<option value="users"><?php echo _s('Parse top level folders as users (username)'); ?></option>
			<option value="albums"><?php echo _s('Parse top level folders as albums'); ?></option>
			<option value="plain"><?php echo _s("Don't parse folders"); ?></option>
		</select>
	 </div>
	 <div class="input-below font-size-small"><?php echo _s('When parsing top level folders as users, second level folders will be parsed as user albums. Parsing top level folders as albums adds these as guest albums.'); ?></div>
</div>
