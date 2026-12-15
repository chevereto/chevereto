<?php

use Chevereto\Legacy\G\Handler;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>
<script data-cfasync="false">
    var divLoading = document.createElement("div");
    var panelThumbs = document.querySelector('.panel-thumbs');
    var panelThumbList = document.querySelectorAll('.panel-thumb-list > li');
	document.addEventListener('DOMContentLoaded', function(event) {
		CHV.obj.image_viewer.image = {
			width: <?php echo Handler::var('image')["width"]; ?>,
			height: <?php echo Handler::var('image')["height"]; ?>,
			ratio: <?php echo number_format((float) (Handler::var('image')['ratio'] ?? 1), 6, '.', ''); ?>,
			url: "<?php echo Handler::var('image')["url"]; ?>",
			medium: {
				url: "<?php echo Handler::var('image')["medium"]["url"] ?? ''; ?>"
			},
			thumb: <?php echo json_encode(Handler::var('image')["thumb"]); ?>,
			display: <?php echo json_encode(Handler::var('image')["display"]); ?>,
			url_viewer: "<?php echo Handler::var('image')["url_viewer"]; ?>",
			path_viewer: "<?php echo Handler::var('image')["path_viewer"]; ?>",
			is_360: <?php echo Handler::var('image')["is_360"] ? 'true' : 'false'; ?>,
			mime: "<?php echo Handler::var('image')["mime"]; ?>"
		};
		CHV.obj.image_viewer.album = {
			id_encoded: "<?php echo Handler::var('image')["album"]["id_encoded"] ?? ''; ?>"
		};
		if (
			typeof CHV.obj.image_viewerReady !== "undefined" &&
			typeof CHV.obj.image_viewerReady.resolve === "function"
		) {
			CHV.obj.image_viewerReady.resolve(CHV.obj.image_viewer.image);
			CHV.obj.image_viewerReady.resolve = null;
		}

	});
</script>
