<?php
use function Chevereto\Legacy\getSetting;

?>
<div class="list-item-image-tools" data-action="list-tools">
	<div class="list-tool tool-menu pop-btn">
		<span class="btn-icon fas fa-ellipsis-vertical" title="<?php echo _s('Options'); ?>"></span>
		<span class="pop-btn-text no-select hidden" data-content="label"><?php echo _s('Options'); ?></span>
		<div class="pop-box anchor-right arrow-box arrow-box-top margin-top-0 margin-right-10">
			<div class="pop-box-inner pop-box-menu">
				<?php if (getSetting('theme_show_social_share')) { ?>
				<ul>
					%tpl_list_item/item_share%
				</ul>
				<div class="or-separator margin-top-5 margin-bottom-5"></div>
				<?php } ?>
				<ul>
					<li class="with-icon"><a data-action="delete"><span class="btn-icon fas fa-trash-alt"></span><?php echo _s('Delete'); ?></a></li>
				</ul>
			</div>
		</div>
	</div>
	<div class="list-tool tool-select" data-action="select" title="<?php echo _s('Select'); ?>">
		<span data-icon-selected="fa-check-square" data-icon-unselected="fa-square" class="btn-icon far fa-square"></span>
	</div>
</div>
