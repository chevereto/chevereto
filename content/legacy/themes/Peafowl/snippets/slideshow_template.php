<?php
// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>
<script id="slideshow-template" type="text/x-chv-template">
	<div class="slideshow no-select" role="dialog" aria-label="<?php echo _s('Slideshow'); ?>">
		<div class="slideshow-stage"></div>
		<div class="slideshow-progress"></div>
		<div class="slideshow-spinner"></div>
		<a class="slideshow-title" data-content="slideshow-title" target="_blank"></a>
		<button type="button" class="slideshow-btn slideshow-close" data-slideshow="close" title="<?php echo _s('Close'); ?> (Esc)"><span class="fas fa-times"></span></button>
		<div class="slideshow-bar">
			<button type="button" class="slideshow-btn slideshow-mute" data-slideshow="toggleMute" title="<?php echo _s('Mute'); ?> / <?php echo _s('Unmute'); ?> (M)"><span class="fas fa-volume-up"></span><span class="fas fa-volume-mute"></span></button>
			<div class="slideshow-timeline">
				<span class="slideshow-timeline-time" data-content="slideshow-elapsed"></span>
				<div class="slideshow-timeline-track" role="slider" aria-label="<?php echo _s('Seek'); ?>" aria-valuemin="0" aria-valuemax="100" aria-valuenow="0"><div class="slideshow-timeline-fill"></div></div>
				<span class="slideshow-timeline-time" data-content="slideshow-duration"></span>
			</div>
			<div class="slideshow-controls">
				<button type="button" class="slideshow-btn" data-slideshow="prev" title="<?php echo _s('Previous'); ?>"><span class="fa-solid fa-backward-step"></span></button>
				<button type="button" class="slideshow-btn" data-slideshow="toggle" title="<?php echo _s('Play'); ?> / <?php echo _s('Pause'); ?>"><span class="fas fa-pause"></span><span class="fas fa-play"></span></button>
				<button type="button" class="slideshow-btn" data-slideshow="next" title="<?php echo _s('Next'); ?>"><span class="fa-solid fa-forward-step"></span></button>
			</div>
		</div>
	</div>
</script>
