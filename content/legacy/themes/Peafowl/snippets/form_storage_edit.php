<?php

use Chevereto\Legacy\Classes\StorageService;
use Chevereto\Legacy\Classes\StorageApis;
use Chevereto\Legacy\Classes\Upload;
use Chevereto\Legacy\G\Handler;
use Chevereto\PCRE;

use function Chevereto\Vars\env;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>
<div id="growl-placeholder"></div>
<div class="input-label">
	<label for="form-storage-api_id"><?php echo _s('API'); ?></label>
	<div class="c8">
		<select name="api_id" id="form-storage-api_id" class="text-input" data-combo="storage-combo">
<?php
$pos = 0;
foreach (StorageApis::getEnabled() as $v) {
	$pos++;
	echo strtr('<option value="%key" data-url="%url"%disabled' . ($pos == 1 ? ' selected' : '') . '>%name</option>', [
		'%key' => $v['id'],
		'%url' => '',
		'%name' => (($v['disabled'] ?? false) ? '* ' : '') . $v['name'],
		'%disabled' => ($v['disabled'] ?? false) ? ' disabled' : null,
	]);
}
?>
		</select>
	</div>
<?php if(!(bool) env()['CHEVERETO_ENABLE_EXTERNAL_STORAGE_PROVIDERS']) { ?>
	<div class="input-below">(*) <?php echo _s('Not available in %s edition.', '<b>Chevereto ' . ucfirst((string) env()['CHEVERETO_EDITION']) . '</b>'); ?></div>
<?php } ?>
	<div class="input-below input-warning red-warning"><?php echo Handler::var('input_errors')['api_id'] ?? ''; ?></div>
</div>
<div class="input-label c8">
	<label for="form-storage-name"><?php echo _s('Name'); ?></label>
	<input type="text" id="form-storage-name" name="name" class="text-input" placeholder="<?php echo _s('Storage name'); ?>" required maxlength="32">
</div>
<div id="storage-combo">
	<div data-combo-value="11" class="red-warning input-label switch-combo soft-hidden"><i class="fas fa-exclamation-triangle"></i> <?php echo _s('This is for the old deprecated B2 API. For new buckets you have to use S3 Compatible API.'); ?></div>
	<div data-combo-value="1 9" class="input-label switch-combo">
		<label for="form-storage-use_path_style_endpoint"><input type="checkbox" name="use_path_style_endpoint" id="form-storage-use_path_style_endpoint" value="1" data-checked="0"> <?php echo _s('Use path style endpoint'); ?></label>
	</div>
	<div data-combo-value="1" class="input-label c8 switch-combo">
		<label for="form-storage-region"><?php echo _s('Region'); ?></label>
		<select name="region" id="form-storage-region" class=" text-input">
			<?php foreach (StorageService::getAPIRegions('s3') as $type => $v) {
            ?>
			<option value="<?php echo $type; ?>" data-url="<?php echo $v['url']; ?>"><?php echo $v['name']; ?></option>
			<?php
        } ?>
		</select>
	</div>
	<div data-combo-value="9" class="input-label c8 switch-combo soft-hidden">
		<label for="form-storage-region"><?php echo _s('Region'); ?></label>
		<input type="text" id="form-storage-region" name="region" class="text-input" placeholder="<?php echo _s('Storage region'); ?>" required>
	</div>
	<div data-combo-value="1 2 9 3 10 11" class="switch-combo">
		<div class="input-label c8">
			<label for="form-storage-bucket">Bucket</label>
			<input type="text" id="form-storage-bucket" name="bucket" class="text-input" placeholder="<?php echo _s('Storage bucket'); ?>" required>
		</div>
	</div>
	<div data-combo-value="1 9 10" class="switch-combo">
		<div class="input-label c8">
			<label for="form-storage-key"><?php echo _s('Key'); ?></label>
			<input type="text" id="form-storage-key" name="key" class="text-input" placeholder="<?php echo _s('Storage key'); ?>" required>
		</div>
		<div class="input-label c8">
			<label for="form-storage-secret"><?php echo _s('Secret'); ?></label>
			<input type="text" id="form-storage-secret" name="secret" class="text-input" placeholder="<?php echo _s('Storage secret'); ?>" required>
		</div>
	</div>
	<div data-combo-value="11" class="switch-combo soft-hidden">

		<div class="input-label c8">
			<label for="form-storage-key"><?php echo _s('Key'); ?></label>
			<input type="text" id="form-storage-key" name="key" class="text-input" placeholder="keyID" required>
		</div>
		<div class="input-label c8">
			<label for="form-storage-secret"><?php echo _s('Secret'); ?></label>
			<input type="text" id="form-storage-secret" name="secret" class="text-input" placeholder="Master Application Key" required>
		</div>
	</div>
	<div data-combo-value="3" class="switch-combo soft-hidden">
		<div class="input-label c8">
			<label for="form-storage-key"><?php echo _s('Account'); ?></label>
			<input type="text" id="form-storage-key" name="key" class="text-input" placeholder="AccountName" required>
		</div>
		<div class="input-label c8">
			<label for="form-storage-secret"><?php echo _s('Key'); ?></label>
			<input type="text" id="form-storage-secret" name="secret" class="text-input" placeholder="AccountKey" required>
		</div>
	</div>
	<div data-combo-value="2" class="switch-combo soft-hidden">
		<div class="input-label c15">
			<label for="form-storage-secret"><?php echo _s('Private key'); ?></label>
			<textarea id="form-storage-secret" class="resize-vertical" name="secret" class="text-input" placeholder="<?php echo _s('Google Cloud JSON key'); ?>" required></textarea>
			<div class="input-below"><?php echo _s('You will need a <a %s>service account</a> for this.', 'href="https://cloud.google.com/storage/docs/authentication#service_accounts" target="_blank"'); ?></div>
		</div>
	</div>
	<div data-combo-value="7" class="switch-combo soft-hidden">
		<div class="input-label c8">
			<label for="form-storage-service"><?php echo _s('Service name'); ?></label>
			<input type="text" id="form-storage-service" name="service" class="text-input" placeholder="swift">
		</div>
		<div class="input-label c8">
			<label for="form-storage-server"><?php echo _s('Identity URL'); ?></label>
			<input type="text" id="form-storage-server" name="server" class="text-input" placeholder="<?php echo _s('Identity API endpoint'); ?>" required rel="template-tooltip" data-tiptip="right" data-title="<?php echo _s('API endpoint for OpenStack identity'); ?>">
		</div>
		<div class="input-label c8">
			<label for="form-storage-key"><?php echo _s('Username'); ?></label>
			<input type="text" id="form-storage-key" name="key" class="text-input" placeholder="<?php echo _s('Username'); ?>" required>
		</div>
		<div class="input-label c8">
			<label for="form-storage-secret"><?php echo _s('Password'); ?></label>
			<input type="text" id="form-storage-secret" name="secret" class="text-input" placeholder="<?php echo _s('Password'); ?>" required>
		</div>
		<div class="input-label c8">
			<label for="form-storage-region"><?php echo _s('Region'); ?></label>
			<input type="text" id="form-storage-region" name="region" class="text-input" placeholder="<?php echo _s('Storage region'); ?>">
		</div>
		<div class="input-label c8">
			<label for="form-storage-bucket"><?php echo _s('Container'); ?></label>
			<input type="text" id="form-storage-bucket" name="bucket" class="text-input" placeholder="<?php echo _s('Storage container'); ?>" required>
		</div>
		<div class="input-label c8">
			<label for="form-storage-account_id"><?php echo _s('Tenant id'); ?> <span class="optional"><?php echo _s('optional'); ?></span></label>
			<input type="text" id="form-storage-account_id" name="account_id" class="text-input" placeholder="<?php echo _s('Tenant id (account id)'); ?>">
		</div>
		<div class="input-label c8">
			<label for="form-storage-account_name"><?php echo _s('Tenant name'); ?> <span class="optional"><?php echo _s('optional'); ?></span></label>
			<input type="text" id="form-storage-account_name" name="account_name" class="text-input" placeholder="<?php echo _s('Tenant name (account name)'); ?>">
		</div>
	</div>
	<div data-combo-value="9" class="switch-combo soft-hidden">
		<div class="input-label">
			<label for="form-storage-server">Endpoint</label>
			<input type="url" id="form-storage-server" name="server" class="text-input" placeholder="Endpoint" pattern="https?://.+" required rel="template-tooltip" data-tiptip="right" data-title="<?php echo _s('Storage endpoint'); ?>">
		</div>
	</div>
	<div data-combo-value="3" class="switch-combo soft-hidden">
		<div class="input-label c8">
			<label for="form-storage-server">Endpoint <span class="optional"><?php echo _s('optional'); ?></span></label>
			<input type="url" id="form-storage-server" name="server" class="text-input" placeholder="Endpoint" pattern="https?://.+" rel="template-tooltip" data-tiptip="right" data-title="<?php echo _s('Storage endpoint'); ?>">
		</div>
	</div>
	<div data-combo-value="10" class="switch-combo soft-hidden">
		<div class="input-label c8">
			<label for="form-storage-server">Endpoint</label>
			<input type="text" id="form-storage-server" name="server" class="text-input" placeholder="Endpoint" required rel="template-tooltip" data-tiptip="right" data-title="<?php echo _s('Storage endpoint'); ?>">
		</div>
	</div>
	<div data-combo-value="5 6" class="switch-combo soft-hidden">
		<div class="input-label c8">
			<label for="form-storage-server"><?php echo _s('Server'); ?></label>
			<input type="text" id="form-storage-server" name="server" class="text-input" placeholder="<?php echo _s('Server address'); ?>" required rel="template-tooltip" data-tiptip="right" data-title="<?php echo _s('Hostname or IP of the storage server'); ?>">
		</div>
		<div class="input-label">
			<label for="form-storage-bucket"><?php echo _s('Path'); ?></label>
			<div class="c8">
				<input type="text" id="form-storage-bucket" name="bucket" class="text-input" placeholder="<?php echo _s('Server path'); ?>" required rel="template-tooltip" data-tiptip="right" data-title="<?php echo _s('Absolute path where the files will be stored in the context of the %p login. Use %s for root path.', [
                '%s' => '<code>&#47;</code>',
                '%p' => 'SFTP/FTP',
            ]); ?>">
			</div>
		</div>
		<div class="input-label c8">
			<label for="form-storage-key"><?php echo _s('User'); ?></label>
			<input type="text" id="form-storage-key" name="key" class="text-input" placeholder="<?php echo _s('Server login'); ?>" required>
		</div>
		<div class="input-label c8">
			<label for="form-storage-secret"><?php echo _s('Password'); ?></label>
			<input type="text" id="form-storage-secret" name="secret" class="text-input" placeholder="<?php echo _s('Server password'); ?>" required>
		</div>
	</div>
	<div data-combo-value="8" class="switch-combo soft-hidden">
		<div class="input-label c8">
			<label for="form-storage-bucket"><?php echo _s('Path'); ?></label>
			<input type="text" id="form-storage-bucket" name="bucket" class="text-input" placeholder="<?php echo _s('Local path'); ?>" required rel="template-tooltip" data-tiptip="right" data-title="<?php echo _s('Local path where the files will be stored'); ?>">
		</div>
	</div>
	<div class="input-label">
		<div class="c8">
			<label for="form-storage-capacity_formatted"><?php echo _s('Storage capacity'); ?></label>
			<input type="text" id="form-storage-capacity_formatted" name="capacity_formatted" class="text-input" placeholder="<?php echo _s('Example: 20 GB, 1 TB, etc.'); ?>" pattern="<?php echo PCRE::HumanReadableSize->regex()->noDelimitersNoAnchors(); ?>">
		</div>
		<div class="input-below"><?php echo _s('This storage will be disabled when it reach this capacity. Leave it blank or zero for no limit.'); ?></div>
	</div>
	<div class="input-label">
		<label for="form-storage-url">URL</label>
		<input type="url" id="form-storage-url" name="url" class="text-input" placeholder="<?php echo _s('Storage URL'); ?>" required>
		<div class="input-below"><?php echo _s('Map files in this storage under this URL.'); ?></div>
	</div>
	<div class="input-label">
		<label for="form-storage-types"><?php echo _s('Enabled types'); ?></label>
		<div class="checkbox-label">
			<ul class="c20 phablet-c1">
			<?php
                foreach (Upload::AVAILABLE_TYPES as $bit => $type) {
                    echo strtr('<li class="c5 display-inline-block margin-right-10"><label class="display-block" for="form-storage-is_%k" %tip> <input type="checkbox" name="is_%k" id="form-storage-is_%k" value="%k" %checked %disabled>%K</label></li>', [
                        '%k' => $type,
                        '%K' => ucfirst($type),
                        '%checked' => 'checked data-checked="1"',
                        '%disabled' => '',
                        '%tip' => ''
                    ]);
                } ?>
			</ul>
			<p class="margin-top-20"><i class="fas fa-check-square"></i> <?php echo _s("The storage will be used only for selected types."); ?></p>
		</div>
	</div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
	$(document).on("change", "select[name=api_id]", function() {
		$(this)
			.data(
				"value",
				$("option:selected", this).prop("value")
			);
		CHV.fn.storage.prepareForm(
			$(this).data("value"),
			false
		);
	});
});
</script>
