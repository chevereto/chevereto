<?php

use function Chevereto\Legacy\arr_printer;
use function Chevereto\Legacy\G\get_base_url;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\G\require_theme_file;
use function Chevereto\Legacy\G\require_theme_file_return;
use function Chevereto\Legacy\G\require_theme_footer;
use function Chevereto\Legacy\G\require_theme_header;
use function Chevereto\Legacy\G\safe_html;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\isShowEmbedContent;
use function Chevereto\Legacy\show_banner;
use function Chevereto\Legacy\show_theme_inline_code;
use function Chevereto\Legacy\time_elapsed_string;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
?>
<?php require_theme_header(); ?>
<div id="image-viewer" class="image-viewer full-viewer<?php echo isset(Handler::var('image')['album'], Handler::var('image_album_slice')['images']) ? ' --thumbs' : '';?>">
    <?php
    if (Handler::var('image')['is_approved']) {
        show_banner('image_image-viewer_top', !Handler::var('image')['nsfw']);
    }
    ?>
    <?php
    $image_url = Handler::var('image')['medium']['url']
        ?? Handler::var('image')['frame']['url']
        ?? Handler::var('image')['url'];
    ?>
        <img draggable="false" data-media="<?php echo  Handler::var('image')['type']; ?>" class="media" src="<?php echo $image_url; ?>" <?php if (!getSetting('theme_download_button')) {
        ?> class="no-select" <?php
    } ?> alt="<?php echo Handler::var('image')['alt']; ?>" width="<?php echo Handler::var('image')['width']; ?>" height="<?php echo Handler::var('image')['height']; ?>" data-is360="<?php echo (int) Handler::var('image')['is_360']; ?>" <?php if (isset(Handler::var('image')['medium']) || isset(Handler::var('image')['frame'])) {
        ?> data-load="full"<?php
    } ?>>
        <?php if (Handler::var('image')['is_use_loader']) {
        ?>
        <div id="image-viewer-loader" class="glass-button" data-size="<?php echo Handler::var('image')['size']; ?>"><?php if (Handler::var('image')['is_animated'] || Handler::var('image')['type'] === 'video') {
            ?><span class="icon fas fa-play-circle margin-right-5"></span><?php
        } ?><span><?php
            switch (true) {
                case Handler::var('image')['is_animated']:
                    echo _s('Play %s', 'GIF');

                break;
                case Handler::var('image')['type'] === 'video':
                    echo _s('Play %s', 'video');

                break;
                case Handler::var('image')['is_360']:
                    echo _s('Load 360° view');

                break;
                default:
                    echo '<i class="fas fa-cloud-download-alt"></i> ' . Handler::var('image')['size_formatted'];

                break;
            } ?></span></div>
    <?php
    } if (Handler::var('image')['is_360']) { ?>
    <div id="image-viewer-360" class="soft-hidden"></div>
    <?php } ?>
    <?php
    if (Handler::var('image')['is_approved']) {
        show_banner('image_image-viewer_foot', !Handler::var('image')['nsfw']);
    }
    ?>
    <div id="image-viewer-resizer" class="image-viewer-resizer" role="separator" aria-orientation="horizontal" tabindex="0" title="<?php echo _s('Drag to resize'); ?>"></div>
</div>
<?php
if (isset(Handler::var('image')['album'], Handler::var('image_album_slice')['images'])) {
    ?>
<div class="panel-thumbs">
    <div class="content-width">
        <ul id="panel-thumb-list" class="panel-thumb-list" data-content="album-slice"><?php require_theme_file('snippets/image_album_slice'); ?></ul>
        <div class="image-viewer-navigation arrow-navigator">
            <?php
            if (isset(Handler::var('image_album_slice')['prev'])) {
                ?>
                <a class="left-0" data-action="prev" title="◄" href="<?php echo Handler::var('image_album_slice')['prev']['path_viewer']; ?>" title="<?php echo _s('%s image', _s('Previous')); ?>"><span class="fas fa-angle-left"></span></a>
            <?php
            }
    if (isset(Handler::var('image_album_slice')['next'])) {
        ?>
                <a class="right-0" data-action="next" title="►" href="<?php echo Handler::var('image_album_slice')['next']['path_viewer']; ?>" title="<?php echo _s('%s image', _s('Next')); ?>"><span class="fas fa-angle-right"></span></a>
            <?php
    } ?>
        </div>
    </div>
</div>
<?php
}
?>
<?php
show_banner('image_after_image-viewer', !Handler::var('image')['nsfw']);
?>
<?php show_theme_inline_code('snippets/image.js'); ?>
<div class="content-width margin-top-10">
    <div class="header header-content margin-bottom-10 margin-top-10">
        <div class="header-content-left">
            <div class="header-content-breadcrum">
            <?php if (isset(Handler::var('image')['user']['id'])) {
    require_theme_file('snippets/breadcrum_owner_card');
} ?>
                <div class="breadcrum-item buttons" data-contains="cta-album">
                    <?php echo Handler::var('image')['album']['cta_html'] ?? ''; ?>
                </div>
            </div>
        </div>
        <div class="header-content-right breaks-ui buttons">
        <?php
            $canEdit = Handler::cond('owner') || Handler::cond('content_manager');
            $menuItems = [];
            if ($canEdit) {
                $menuItems[] = '<li class="with-icon"><a data-action="edit" data-modal="edit"><span class="btn-icon fas fa-edit"></span>' . _s('Edit') . '<kbd>E</kbd></a></li>';
                if (!Handler::var('image')['is_approved'] && Handler::cond('content_manager')) {
                    $menuItems[] = '<li class="with-icon"><a data-confirm="' . _s("Do you really want to approve this image? The image will go public if you approve it.") . '" data-submit-fn="CHV.fn.submit_resource_approve" data-ajax-deferred="CHV.fn.complete_resource_approve" data-ajax-url="' . get_base_url('json') . '"><span class="btn-icon fas fa-check-double"></span>' . _s('Approve') . '</a></li>';
                }
            }
            if (getSetting('theme_download_button')) {
                $menuItems[] = '<li class="with-icon"><a data-action="download" href="' . Handler::var('image')['url'] . '" download="' . Handler::var('image')['filename'] . '"><span class="btn-icon fas fa-download"></span>' . _s('Download') . '</a></li>';
            }
            if (isset(Handler::var('image')['album']['id']) && $canEdit) {
                $menuItems[] = '<li class="with-icon btn-album-cover" data-album-id="' . Handler::var('image')['album']['id_encoded'] . '" data-id="' . Handler::var('image')['id_encoded'] . '" data-cover="' . (int) Handler::cond('album_cover') . '">'
                    . '<a data-action="album-cover">'
                    . '<span class="btn-icon fas fa-circle-check btn-album-is-cover"></span><span class="btn-icon fas fa-thumbtack btn-album-not-cover"></span>'
                    . '<span class="btn-album-is-cover">' . _s('Cover') . '</span><span class="btn-album-not-cover">' . _s('Set as cover') . '</span><kbd>H</kbd>'
                    . '</a>'
                    . '</li>';
            }
            if (getSetting('theme_show_social_share')) {
                $menuItems[] = '<li class="with-icon"><a data-action="share"><span class="btn-icon fa-solid fa-share"></span>' . _s('Share') . '<kbd>S</kbd></a></li>';
            }
            $deleteItem = $canEdit && Handler::cond('allowed_to_delete_content')
                ? '<li class="with-icon"><a data-action="delete" data-confirm="' . _s("Do you really want to delete this %s?", _s('file')) . ' ' . _s("This can't be undone.") . '" data-submit-fn="CHV.fn.submit_resource_delete" data-ajax-deferred="CHV.fn.complete_resource_delete" data-ajax-url="' . get_base_url('json') . '"><span class="btn-icon fas fa-trash-alt"></span>' . _s('Delete') . '<kbd>Del</kbd></a></li>'
                : '';
            ?>
            <?php if (getSetting('enable_likes')) {
                ?>
                <a class="btn-like" title="<?php echo _s('Like'); ?> (L)" data-type="image" data-id="<?php echo Handler::var('image')['id_encoded']; ?>" data-liked="<?php echo (int) (Handler::var('image')['liked'] ?? false); ?>">
                    <span data-action="like" class="btn btn-small default btn-liked" rel="tooltip" title="<?php echo _s('You like this'); ?>"><span class="btn-icon fas fa-heart"></span><span class="btn-text" data-text="likes-count"><?php echo (int) (Handler::var('image')['likes'] ?? false); ?></span></span>
                    <span data-action="like" class="btn btn-small default btn-unliked"><span class="btn-icon far fa-heart"></span><span class="btn-text" data-text="likes-count"><?php echo (int) (Handler::var('image')['likes'] ?? false); ?></span></span>
                </a>
            <?php
            }
            if ($menuItems !== [] || $deleteItem !== '') {
                ?>
            <div class="pop-btn" data-content="resource-menu">
                <span class="btn btn-small default" title="<?php echo _s('Options'); ?>"><span class="btn-icon fas fa-ellipsis-vertical"></span></span>
                <span class="pop-btn-text no-select hidden" data-content="label"><?php echo _s('Options'); ?></span>
                <div class="pop-box anchor-right arrow-box arrow-box-top margin-top-20">
                    <div class="pop-box-inner pop-box-menu">
                        <?php if ($menuItems !== []) { ?>
                        <ul><?php echo implode('', $menuItems); ?></ul>
                        <?php } ?>
                        <?php if ($deleteItem !== '') { ?>
                            <?php if ($menuItems !== []) { ?>
                        <div class="or-separator margin-top-5 margin-bottom-5"></div>
                            <?php } ?>
                        <ul><?php echo $deleteItem; ?></ul>
                        <?php } ?>
                    </div>
                </div>
            </div>
            <?php
            } ?>
        </div>
    </div>
    <?php
    if (Handler::var('image')['is_approved']) {
        show_banner('image_before_header', !Handler::var('image')['nsfw']);
    }
    ?>
    <div class="header margin-bottom-10">
    <?php
    if (!Handler::var('image')['title']) {
        ?>
        <h1 class="header-title phone-float-none viewer-title soft-hidden">
            <a data-text="image-title" href="<?php echo Handler::var('image')['path_viewer']; ?>"><?php echo Handler::var('pre_doctitle'); ?></a>
        </h1>
    <?php
    } else { ?>
        <h1 class="header-title phone-float-none viewer-title">
            <a data-text="image-title" href="<?php echo Handler::var('image')['path_viewer']; ?>"><?php echo nl2br(Handler::var('image_safe_html')['title'] ?? ''); ?></a>
        </h1>
    <?php } ?>
    </div>
    <p class="description-meta margin-bottom-10">
        <span class="icon far fa-eye-slash <?php if (Handler::var('privacy') == 'public') {
        echo 'soft-hidden';
    } ?>" data-content="privacy-private" title="<?php echo _s('This content is private'); ?>" rel="tooltip"></span>
        <?php
         echo sprintf('<span class="fas fa-%s"></span>', Handler::var('image')['type'])
            . ' ' . Handler::var('image')['width'] . ' × ' . Handler::var('image')['height']
            . (
                Handler::var('image')['type'] === 'video'
                ? (' — <i class="far fa-clock"></i> ' . Handler::var('image')['duration_time'])
                : ''
            )
            . ' — ' . strtoupper(Handler::var('image')['extension'])
            . ' ' . Handler::var('image')['size_formatted']; ?>
    </p>
    <p class="description-meta margin-bottom-10">
        <?php
        if (isset(Handler::var('image')['category_id'])) {
            $category = Handler::var('categories')[Handler::var('image')['category_id']] ?? null;
        }
        if (isset($category)) {
            $category_link = '<a href="'
                . $category['url']
                . '" rel="tag"><i class="fas fa-columns margin-right-5"></i>'
                . safe_html($category['name']) . '</a>';
        }
        $time_elapsed_string = '<span title="' . Handler::var('image')['date_fixed_peer'] . '">' . time_elapsed_string(Handler::var('image')['date_gmt']) . '</span>';
        if (isset(Handler::var('image')['album']['id']) && (Handler::var('image')['album']['privacy'] !== 'private_but_link' || Handler::cond('owner') || Handler::cond('content_manager'))) {
            $album_link = '<a href="' . Handler::var('image')['album']['url'] . '"' . (Handler::var('image')['album']['name'] !== Handler::var('image')['album']['name_truncated'] ? (' title="' . Handler::var('image')['album']['name_html'] . '"') : null) . '><i class="fas fa-images margin-right-5"></i>' . Handler::var('image')['album']['name_truncated_html'] . '</a>';
            if (isset($category_link)) {
                echo _s('Added to %a under %s %t', ['%a' => $album_link, '%s' => $category_link, '%t' => _s('category')]);
            } else {
                echo _s('Added to %s', $album_link);
            }
            echo ' — ' . $time_elapsed_string;
        } else {
            if (isset($category_link)) {
                echo _s('Uploaded to %s', $category_link) . ' — ' . $time_elapsed_string;
            } else {
                echo _s('Uploaded %s', $time_elapsed_string);
            }
        }
        echo ' — ' . Handler::var('image')['views'] . ' ' . Handler::var('image')['views_label'];
    if (Handler::var('image')['expiration_date_gmt'] ?? false) { ?>
    <span class="user-select-none" rel="tooltip" data-tipTip="top" title="<?php echo _s('This content will be removed on %s', Handler::var('image')['expiration_date_gmt'] . ' UTC'); ?>" data-text="image-expiration"><i class="fas fa-bomb"></i> <?php echo _s('Expires'); ?></span>
    <?php
    } ?>
    </p>
    <?php
    $tagTemplate = require_theme_file_return('snippets/tag', '--tags-icon');
    $tagTemplate = $tagTemplate('default', '%url', '%tag');
    ?>
    <div data-template="tag" class="hidden">
        <?php echo $tagTemplate; ?>
    </div>
<?php
$tags = require_theme_file_return('snippets/tags');
echo $tags(Handler::var('image')['tags']);
?>
    <div class="header margin-bottom-10 no-select">
        <?php require_theme_file('snippets/tabs'); ?>
    </div>
    <?php
    if (Handler::var('image')['is_approved']) {
        show_banner('image_after_header', !Handler::var('image')['nsfw']);
    }
    ?>
    <div id="tabbed-content-group">
        <div id="tab-about" class="tabbed-content<?php echo Handler::var('current_tab') == 'about' ? ' visible' : ''; ?>">
            <div class="c24 phone-c1 phablet-c1 grid-columns margin-right-10">
                <div class="panel-description default-margin-bottom">
                    <div class="description-text rich-text margin-bottom-5" data-text="image-description"><?php echo Handler::var('image_description_html') ?: _s('No description provided.'); ?></div>
                </div>
                <?php
                if (Handler::cond('content_manager')) {
                    ?>
                    <div class="tabbed-content-section">
                        <ul class="tabbed-content-list table-li">
                            <?php
                            $image_admin_list_values = Handler::var('image_admin_list_values');
                    if (isset(Handler::var('image')['album']['id'])) {
                        $album_values = [
                                    'label' => _s('%s ID', _s('Album')),
                                    'content' => Handler::var('image')['album']['id'] . ' (' . Handler::var('image')['album']['id_encoded'] . ')',
                                ];
                        $image_admin_list_values = array_slice($image_admin_list_values, 0, 1, true) +
                                    [
                                        'album' => [
                                            'label' => _s('%s ID', _s('Album')),
                                            'content' => Handler::var('image')['album']['id'] . ' (' . Handler::var('image')['album']['id_encoded'] . ')',
                                        ],
                                    ] +
                                    array_slice($image_admin_list_values, 1, count($image_admin_list_values) - 1, true);
                    }
                    foreach ($image_admin_list_values as $v) {
                        ?>
                                <li><span class="c5 display-table-cell padding-right-10 phone-display-block font-weight-bold"><?php echo $v['label']; ?></span><span class="display-table-cell phone-display-block word-break-break-all"><?php echo $v['content']; ?></span></li>
                            <?php
                    } ?>
                        </ul>
                        <div data-modal="modal-add-ip_ban" class="hidden" data-submit-fn="CHV.fn.ip_ban.add.submit" data-before-fn="CHV.fn.ip_ban.add.before" data-ajax-deferred="CHV.fn.ip_ban.add.complete">
                            <span class="modal-box-title"><i class="fas fa-ban"></i> <?php echo _s('Add IP ban'); ?></span>
                            <div class="modal-form">
                                <?php require_theme_file('snippets/form_ip_ban_edit'); ?>
                            </div>
                        </div>
                    </div>
                <?php
                }
                ?>
            </div>
            <div class="c8 phablet-c1 fluid-column grid-columns margin-left-10 phablet-margin-left-0">
                <?php
                if (Handler::var('image')['is_approved']) {
                    show_banner('content_tab-about_column', !Handler::var('image')['nsfw']);
                }
                ?>
            </div>
        </div>
        <div id="tab-comments" class="tabbed-content<?php echo Handler::var('current_tab') == 'comments' ? ' visible' : ''; ?>">
            <?php
            if (Handler::var('image')['is_approved']) {
                show_banner('content_before_comments', !Handler::var('image')['nsfw']);
            }
            ?>
            <div class="comments c24 phone-c1 phablet-c1 grid-columns margin-right-10">
                <?php echo Handler::var('comments'); ?>
            </div>
        </div>
        <?php if (isShowEmbedContent()) {
                ?>
            <div id="tab-embeds" class="tabbed-content<?php echo Handler::var('current_tab') == 'embeds' ? ' visible' : ''; ?>">
                <div class="c24 margin-left-auto margin-right-auto">
                    <div class="margin-bottom-30 growl static text-align-center clear-both" data-content="privacy-private"><?php echo Handler::var('image')['album']['privacy_notes'] ?? ''; ?></div>
                </div>
                <div class="panel-share c24 phone-c1 phablet-c1 grid-columns margin-right-10">
                    <?php
                    foreach (Handler::var('embed') as $embed) {
                        ?>
                        <div class="panel-share-item">
                            <h4 class="pre-title"><?php echo $embed['label']; ?></h4>
                            <?php foreach ($embed['entries'] as $entry) {
                                $entryHtml = $entry['label'];
                                if(getSetting('theme_download_button')
                                    && isset($entry['url_download'])
                                ) {
                                    $entryHtml = '<a download href="' . $entry['url_download'] . '">' . $entry['label'] . '<span class="fas fa-download padding-left-5"></span></a>';
                                }
                            ?>
                                <div class="panel-share-input-label">
                                    <div class="title c5 grid-columns"><?php echo $entryHtml; ?></div>
                                    <div class="c19 phablet-c1 grid-columns">
                                        <input id="<?php echo $entry['id']; ?>" type="text" class="text-input" value="<?php echo $entry['value']; ?>" data-focus="select-all" readonly>
                                        <button type="button" class="input-action" data-action="copy" data-action-target="#<?php echo $entry['id']; ?>"><i class="far fa-copy"></i> <?php echo _s('copy'); ?></button>
                                    </div>
                                </div>
                            <?php } ?>
                        </div>
                    <?php
                    } ?>
                </div>
            </div>
        <?php
            } ?>
        <?php
        if (Handler::var('image_exif')) {
        ?>
        <div id="tab-exif" class="tabbed-content<?php echo Handler::var('current_tab') == 'exif' ? ' visible' : ''; ?>">
            <div data-content="exif-data" class="c24 phone-c1 phablet-c1 grid-columns margin-right-10">
                <ul class="tabbed-content-list table-li">
                    <?php
                    foreach (Handler::var('image_exif')->Full as $k => $v) {
                        $label = preg_replace('/(?<=\\w)(?=[A-Z])/', ' $1', $k);
                        if (ctype_upper(preg_replace('/\s+/', '', $label))) {
                            $label = $k;
                        } ?>
                        <li><span class="c5 display-table-cell padding-right-10 font-weight-bold"><?php echo $label; ?></span> <span class="display-table-cell"><?php echo $v; ?></span></li>
                    <?php
                    } ?>
                </ul>
            </div>
        </div>
        <?php
            } // $image_exif
        ?>
        <?php
        if (Handler::cond('admin')) {
            ?>
            <div id="tab-info" class="tabbed-content<?php echo Handler::var('current_tab') == 'info' ? ' visible' : ''; ?>">
                <?php echo arr_printer(Handler::var('image_safe_html'), '<li><div class="c4 display-table-cell padding-right-10 font-weight-bold">%K</div> <div class="display-table-cell">%V</div></li>', ['<ul class="tabbed-content-list table-li">', '</ul>']); ?>
            </div>
        <?php
        }
        ?>
    </div>
    <?php
    if (Handler::var('image')['is_approved']) {
        show_banner('image_footer', !Handler::var('image')['nsfw']);
    }
    ?>
</div>
<?php
if (Handler::cond('owner') || Handler::cond('content_manager')) {
        ?>
    <div data-modal="form-modal" class="hidden" data-submit-fn="CHV.fn.submit_image_edit" data-before-fn="CHV.fn.before_image_edit" data-ajax-deferred="CHV.fn.complete_image_edit" data-ajax-url="<?php echo get_base_url('json'); ?>">
        <span class="modal-box-title"><i class="fas fa-edit"></i> <?php echo _s('Edit %s', _n('image', 'images', 1)); ?></span>
        <div class="modal-form">
            <?php
            require_theme_file('snippets/form_image'); ?>
        </div>
    </div>
<?php
    }
require_theme_footer(); ?>
