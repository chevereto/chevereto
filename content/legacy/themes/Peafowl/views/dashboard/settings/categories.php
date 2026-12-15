<?php

use function Chevereto\Legacy\G\get_base_url;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\G\require_theme_file;
use function Chevereto\Legacy\G\safe_html;
use function Chevereto\Legacy\getSetting;
use function Chevereto\Legacy\rich_text_plain;
use function Safe\json_encode;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
echo read_the_docs_settings('categories', _s('Categories')); ?>
<?php if (!getSetting('website_explore_page')) { ?>
    <div class="input-label growl static font-size-small margin-top-20"><i class="fa-solid fa-triangle-exclamation"></i> <?php echo _s("%s won't work when the explorer feature is turned off.", _s('Categories')); ?> <?php echo _s('To revert this setting go to %s.', '<a href="' . get_base_url('dashboard/settings/website') . '">' . _s('Dashboard > Settings > Website') . '</a>'); ?></div>
<?php
} ?>
<script>
document.addEventListener("DOMContentLoaded", function() {
    CHV.obj.categories = <?php echo json_encode(Handler::var('categories')); ?>;
});
</script>
<ul data-content="dashboard-categories-list" class="tabbed-content-list table-li-hover table-li margin-top-20 margin-bottom-20">
    <li class="table-li-header phone-hide">
        <span class="c5 display-table-cell padding-right-10"><?php echo _s('Name'); ?></span>
        <span class="c4 display-table-cell padding-right-10 phone-hide phablet-hide"><?php echo _s('URL key'); ?></span>
        <span class="c13 display-table-cell phone-hide"><?php echo _s('Description'); ?></span>
    </li>
    <?php
    $li_template = '<li data-content="category" data-category-id="%ID%">
<span class="c5 display-table-cell padding-right-10"><a data-modal="edit" data-target="form-modal" data-category-id="%ID%" data-content="category-name" data-ajax-url="' . get_base_url('api/categories/%ID%') . '">%NAME%</a></span>
<span class="c4 display-table-cell padding-right-10 phone-hide phablet-hide" data-content="category-url_key">%URL_KEY%</span>
<span class="c13 display-table-cell padding-right-10 phone-display-block" data-content="category-description">%DESCRIPTION%</span>
<span class="display-table-cell"><a class="btn btn-small default" data-category-id="%ID%" data-args="%ID%" data-confirm="' . _s("Do you really want to delete %s?") . ' ' . _s("This can't be undone.") . '" data-submit-fn="CHV.fn.category.delete.submit" data-before-fn="CHV.fn.category.delete.before" data-ajax-deferred="CHV.fn.category.delete.complete" data-ajax-method="DELETE" data-ajax-content-type="application/json" data-ajax-url="'.get_base_url('api/categories/{id}').'"><i class="fas fa-trash-alt margin-right-5"></i>' . _s('Delete') . '</a></span>
</li>';
if (Handler::var('categories')) {
    foreach (Handler::var('categories') as $category) {
        $replaces = [];
        foreach ($category as $k => $v) {
            if ($k === 'description') {
                $v = safe_html(rich_text_plain($v));
            } elseif ($k === 'name') {
                $v = safe_html($v);
            }
            $replaces['%' . strtoupper($k) . '%'] = $v;
            $replaces['{' . $k . '}'] = $v;
        }
        echo strtr($li_template, $replaces);
    }
} ?>
</ul>
<div class="hidden" data-content="category-dashboard-template">
    <?php echo $li_template; ?>
</div>
<div data-modal="form-modal" class="hidden" data-submit-fn="CHV.fn.category.edit.submit" data-before-fn="CHV.fn.category.edit.before" data-ajax-deferred="CHV.fn.category.edit.complete" data-ajax-method="PATCH" data-ajax-content-type="application/json">
    <span class="modal-box-title"><i class="fas fa-edit"></i> <?php echo _s('Edit %s', _s('category')); ?></span>
    <div class="modal-form">
        <?php require_theme_file('snippets/form_category_edit'); ?>
    </div>
</div>
