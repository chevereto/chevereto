<?php

use Chevereto\Legacy\Classes\Palettes;
use Chevereto\Legacy\G\Handler;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
/** @var Palettes $palettes */
$palettes = Handler::var('palettes');
$currentHandle = Handler::var('theme_palette_handle');
$currentName = '';
foreach (array_keys($palettes->get()) as $id) {
    if ($palettes->getHandle($id) === $currentHandle) {
        $currentName = $palettes->getName($id);

        break;
    }
}
?>
<div class="header header-tabs no-select header--centering default-margin-bottom">
    <h2 class="header-title">
        <span class="header-icon fas fa-palette"></span>
        <span class="phone-hide"><?php echo _s('Palette preview'); ?></span>
    </h2>
    <div data-content="pop-selection" class="pop-btn header-link float-left margin-left-5" data-action="pp-palette-switch">
        <div class="pop-btn-text">
            <span class="icon fas fa-swatchbook"></span>
            <span class="btn-text" data-text-change data-content="pp-palette-label"><?php echo $currentName; ?></span>
            <span class="fas fa-angle-down"></span>
        </div>
        <div class="pop-box --auto-cols pbcols3 anchor-left arrow-box arrow-box-top margin-top-10">
            <div class="pop-box-inner pop-box-menu pop-box-menucols">
                <ul>
                    <?php foreach (array_keys($palettes->get()) as $id) {
                        $handle = $palettes->getHandle($id);
                        echo strtr('<li class="with-icon%class" data-pp-menu="%handle"><a data-change data-pp-palette="%handle" title="palette-%handle"><span class="btn-icon fas fa-palette"></span><span class="btn-text">%name</span></a></li>', [
                            '%class' => $handle === $currentHandle ? ' current' : '',
                            '%handle' => $handle,
                            '%name' => $palettes->getName($id),
                        ]);
                    } ?>
                </ul>
            </div>
        </div>
    </div>
</div>
