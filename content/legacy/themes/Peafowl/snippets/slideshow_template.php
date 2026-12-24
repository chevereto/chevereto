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
				<div class="slideshow-settings">
					<button type="button" class="slideshow-btn" data-slideshow="toggleSettings" title="<?php echo _s('Settings'); ?>" aria-haspopup="true" aria-expanded="false"><span class="fas fa-cog"></span></button>
					<div class="slideshow-settings-panel" role="group" aria-label="<?php echo _s('Settings'); ?>">
						<label class="slideshow-settings-field">
							<span><?php echo _s('Time'); ?></span>
							<select data-slideshow-setting="interval">
<?php foreach ([3, 5, 10, 15, 30, 60] as $seconds) { ?>
								<option value="<?php echo $seconds * 1000; ?>"<?php echo $seconds === 5 ? ' selected' : ''; ?>><?php echo strtr(_n('%d second', '%d seconds', $seconds), ['%d' => $seconds]); ?></option>
<?php } ?>
							</select>
						</label>
						<label class="slideshow-settings-field">
							<span><?php echo _s('Direction'); ?></span>
							<select data-slideshow-setting="direction">
								<option value="forward" selected><?php echo _s('Forward'); ?></option>
								<option value="backward"><?php echo _s('Backward'); ?></option>
								<option value="shuffle"><?php echo _s('Shuffle'); ?></option>
							</select>
						</label>
						<label class="slideshow-settings-field">
							<span><?php echo _s('Transition'); ?></span>
							<select data-slideshow-setting="transition">
								<option value="fade"><?php echo _s('Fade'); ?></option>
								<option value="slide" selected><?php echo _s('Slide'); ?></option>
								<option value="parallax"><?php echo _s('Parallax'); ?></option>
								<option value="soft-wipe"><?php echo _s('Soft wipe'); ?></option>
								<option value="cube"><?php echo _s('Cube'); ?></option>
								<option value="random"><?php echo _s('Random'); ?></option>
								<option value="none"><?php echo _s('None'); ?></option>
							</select>
						</label>
					</div>
				</div>
			</div>
		</div>
	</div>
</script>
