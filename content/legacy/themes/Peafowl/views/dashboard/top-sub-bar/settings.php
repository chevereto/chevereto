<?php

use function Chevereto\Legacy\badgePaid;
use function Chevereto\Legacy\G\get_base_url;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\G\require_theme_file;
use function Chevereto\Vars\server;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
?>
<div class="header header-tabs no-select header--centering default-margin-bottom">
    <h2 class="header-title">
        <span class="header-icon fas fa-cog"></span>
        <span class="phone-hide"><?php echo Handler::var('dashboard_menu')[Handler::var('dashboard')]['label']; ?></span>
    </h2>
    <div data-content="pop-selection" class="pop-btn pop-keep-click header-link float-left margin-left-5" data-action="settings-switch">
        <div class="pop-btn-text">
            <span class="icon <?php echo Handler::var('settings')['icon']; ?>"></span>
            <span class="btn-text"><?php echo Handler::var('settings')['label']; ?></span>
            <span class="fas fa-angle-down"></span>
        </div>
        <div class="pop-box --auto-cols pbcols3 anchor-left arrow-box arrow-box-top margin-top-10">
            <div class="pop-box-inner pop-box-menu pop-box-menucols">
                <?php
                $settingsMenuGroups = [];
                foreach (Handler::var('settings_menu') as $item) {
                    $settingsMenuGroups[$item['edition'] ?? ''][] = $item;
                }
                $settingsMenuLabels = [
                    'lite' => _s('%s edition', 'Lite'),
                    'pro' => _s('%s edition', 'Pro'),
                ];
                foreach ($settingsMenuGroups as $edition => $items) {
                    if ($edition !== '') {
                        echo '<div class="or-separator margin-top-5 margin-bottom-5"></div>';
                        echo '<div class="pop-box-label pop-box-label--edition"><span>' . ($settingsMenuLabels[$edition] ?? ucfirst($edition)) . '</span>' . badgePaid($edition) . '</div>';
                    }
                    echo '<ul>';
                    foreach ($items as $item) {
                        $class = $item['current'] ? ' current' : '';
                        $class .= $item['isPaid'] ? ' paid' : '';
                        $aHref = $item['url']
                            ? (' href="' . $item['url'] . '"')
                            : '';
                        echo <<<TPL
                            <li class="with-icon$class">
                                <a{$aHref}><span class="btn-icon {$item['icon']}"></span><span class="btn-text">{$item['label']}</span></a>
                            </li>
                        TPL;
                    }
                    echo '</ul>';
                }
                ?>
            </div>
        </div>
    </div>
    <button type="button" class="header-link settings-search-button float-left margin-left-10" data-action="settings-search" title="<?php echo _s('Search settings'); ?>" aria-label="<?php echo _s('Search settings'); ?>" aria-keyshortcuts="Control+K Meta+K">
        <span class="fas fa-search"></span>
        <span class="settings-search-button-text phone-hide phablet-hide"><?php echo _s('Search'); ?></span>
        <kbd class="settings-search-button-kbd phone-hide phablet-hide" data-content="settings-search-shortcut"><?php echo preg_match('/Macintosh|iPhone|iPad/', server()['HTTP_USER_AGENT'] ?? '') ? '⌘ K' : 'Ctrl K'; ?></kbd>
    </button>
    <script type="application/json" id="settings-search-data"><?php echo json_encode(
        Handler::var('settings_search') + [
            'badges' => [
                'lite' => badgePaid('lite'),
                'pro' => badgePaid('pro'),
            ],
            'strings' => [
                'placeholder' => _s('Search settings'),
                'noResults' => _s('No results for %s'),
                'sections' => _s('Settings'),
                'navigate' => _s('Navigate'),
                'select' => _s('Select'),
                'close' => _s('Close'),
                'clear' => _s('Clear'),
            ],
        ],
        JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    ); ?></script>
    <?php if (Handler::var('settings')['key'] == 'categories') { ?>
        <div class="header-content-right">
            <div class="header--height header--centering">
                <a class="btn btn-small default" data-modal="form" data-target="modal-add-category"><i class="fas fa-columns"></i><span class="margin-left-5 phone-hide"><?php echo _s('Create %s', _s('category')); ?></span></a>
            </div>
        </div>
        <div data-modal="modal-add-category" class="hidden" data-submit-fn="CHV.fn.category.add.submit" data-before-fn="CHV.fn.category.add.before" data-ajax-deferred="CHV.fn.category.add.complete" data-ajax-method="POST" data-ajax-content-type="application/json" data-ajax-url="<?php echo get_base_url('api/categories'); ?>">
            <span class="modal-box-title"><i class="fas fa-columns"></i> <?php echo _s('Create %s', _s('category')); ?></span>
            <div class="modal-form">
                <?php require_theme_file('snippets/form_category_edit'); ?>
            </div>
        </div>
    <?php
                        } ?>
    <?php if (Handler::var('settings')['key'] == 'ip-bans') { ?>
        <div class="header-content-right">
            <div class="header--height header--centering">
                <?php if (Handler::cond('settings_paid')) { ?>
                <a class="btn btn-small default" href="https://chevereto.com/pricing"><i class="fas fa-plus"></i><span class="margin-left-5 phone-hide"><?php echo _s('Add'); ?></span><?php echo badgePaid('pro'); ?></a>
                <?php } else { ?>
                <a class="btn btn-small default" data-modal="form" data-target="modal-add-ip_ban"><i class="fas fa-plus"></i><span class="margin-left-5 phone-hide"><?php echo _s('Add'); ?></span></a>
                <?php } ?>
            </div>
        </div>
        <?php if (!Handler::cond('settings_paid')) { ?>
        <div data-modal="modal-add-ip_ban" class="hidden" data-submit-fn="CHV.fn.ip_ban.add.submit" data-before-fn="CHV.fn.ip_ban.add.before" data-ajax-deferred="CHV.fn.ip_ban.add.complete">
            <span class="modal-box-title"><i class="fas fa-ban"></i> <?php echo _s('Add IP ban'); ?></span>
            <div class="modal-form">
                <?php require_theme_file('snippets/form_ip_ban_edit'); ?>
            </div>
        </div>
        <?php } ?>
    <?php
                        } ?>
    <?php if (Handler::var('settings')['key'] == 'upload-storage') { ?>
        <div class="header-content-right">
            <div class="header--height header--centering">
                <a class="btn btn-small default" data-modal="form" data-target="modal-add-storage"><i class="fas fa-hdd"></i><span class="margin-left-5 phone-hide"><?php echo _s('Add %s', _s('storage')); ?></span></a>
            </div>
        </div>
        <div data-modal="modal-add-storage" class="hidden" data-submit-fn="CHV.fn.storage.add.submit" data-before-fn="CHV.fn.storage.add.before" data-ajax-deferred="CHV.fn.storage.add.complete" data-ajax-method="POST" data-ajax-content-type="application/json" data-ajax-url="<?php echo get_base_url('api/upload-storages'); ?>">
            <span class="modal-box-title"><i class="fas fa-hdd"></i> <?php echo _s('Add storage'); ?></span>
            <div class="modal-form">
                <?php require_theme_file('snippets/form_storage_edit'); ?>
            </div>
        </div>
    <?php
                        } ?>
    <?php if (Handler::var('settings')['key'] == 'pages') {
                            switch (Handler::var('settings_pages')['doing']) {
            case 'add':
            case 'edit':
                $pages_top_link = [
                    'href' => get_base_url('dashboard/settings/pages'),
                    'text' => '<i class="fas fa-chevron-left margin-right-5"></i>' . _s('Return to pages'),
                ];

                break;
            default:
                $pages_top_link = [
                    'href' => get_base_url('dashboard/settings/pages/add'),
                    'text' => '<i class="fas fa-plus"></i><span class="margin-left-5 phone-hide">' . _s('Add') . '</span>',
                ];
                if (Handler::cond('settings_paid')) {
                    $pages_top_link['href'] = 'https://chevereto.com/pricing';
                    $pages_top_link['text'] .= badgePaid('lite');
                }

                break;
        } ?>
        <div class="header-content-right">
            <div class="header--height header--centering">
                <a class="btn btn-small default" href="<?php echo $pages_top_link['href']; ?>"><?php echo $pages_top_link['text']; ?></a>
            </div>
        </div>
    <?php
                        } ?>
</div>
