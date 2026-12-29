<?php
use Chevereto\Legacy\G\Handler;

?>
<div class="list-item-image-tools" data-action="list-tools">
	<div class="list-tool tool-menu pop-btn">
		<span class="btn-icon fas fa-ellipsis-vertical" title="<?php echo _s('Options'); ?>"></span>
		<span class="pop-btn-text no-select hidden" data-content="label"><?php echo _s('Options'); ?></span>
		<div class="pop-box anchor-right arrow-box arrow-box-top margin-top-0 margin-right-10">
			<div class="pop-box-inner pop-box-menu">
				<ul>
					<li class="with-icon"><a data-action="edit"><span class="btn-icon fas fa-edit"></span><?php echo _s('Edit'); ?></a></li>
					<li class="with-icon"><a data-action="move"><span class="btn-icon fas fa-exchange-alt"></span><?php echo _s('Move to %s', _n('album', 'albums', 1)); ?></a></li>
					<li class="with-icon"><a data-action="create-album"><span class="btn-icon fas fa-images"></span><?php echo _s('Create %s', _n('album', 'albums', 1)); ?></a></li>
					<li class="with-icon btn-album-cover %IMAGE_ALBUM_COVER_CLASS%" data-cover="%IMAGE_IS_ALBUM_COVER%"><a data-action="album-cover"><span class="btn-icon fas fa-circle-check btn-album-is-cover"></span><span class="btn-icon fas fa-thumbtack btn-album-not-cover"></span><span class="btn-album-is-cover"><?php echo _s('Cover'); ?></span><span class="btn-album-not-cover"><?php echo _s('Set as cover'); ?></span></a></li>
					<?php
                        if (Handler::cond('allowed_nsfw_flagging')) {
                            ?>
					<li class="with-icon"><a data-action="flag"><span class="label-flag-unsafe"><span class="btn-icon fas fa-flag"></span><?php echo _s('Flag as unsafe'); ?></span><span class="label-flag-safe"><span class="btn-icon far fa-flag"></span><?php echo _s('Flag as safe'); ?></span></a></li>
					<?php
                        }
                    ?>
					<li class="with-icon"><a data-action="slideshow"><span class="btn-icon fas fa-play-circle"></span><?php echo _s('Start slideshow'); ?></a></li>
					%tpl_list_item/item_image_download%
					%tpl_list_item/item_share%
				</ul>
				<?php if (Handler::cond('allowed_to_delete_content')) { ?>
				<div class="or-separator margin-top-5 margin-bottom-5"></div>
				<ul>
					<li class="with-icon"><a data-action="delete"><span class="btn-icon fas fa-trash-alt"></span><?php echo _s('Delete'); ?></a></li>
				</ul>
				<?php
					}
				?>
			</div>
		</div>
	</div>
	<div class="list-tool tool-select" data-action="select" title="<?php echo _s('Select'); ?>">
		<span data-icon-selected="fa-check-square" data-icon-unselected="fa-square" class="btn-icon far fa-square"></span>
	</div>
</div>
