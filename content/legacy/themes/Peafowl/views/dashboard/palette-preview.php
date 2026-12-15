<?php

use Chevereto\Legacy\Classes\Palettes;
use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\G\require_theme_file;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
/** @var Palettes $palettes */
$palettes = Handler::var('palettes');
$paletteHandles = [];
foreach (array_keys($palettes->get()) as $id) {
    $paletteHandles[$palettes->getHandle($id)] = $palettes->getName($id);
}
$tokenGroups = [
    'Body' => ['bodyBackground', 'bodyEmpty', 'bodySeparator', 'bodyText', 'bodyTextSubtle', 'bodyTextDisabled', 'linkText'],
    'Accent' => ['colorAccent', 'colorAccentStrong'],
    'Accent button' => ['buttonAccentBackground', 'buttonAccentText', 'buttonAccentHoverBackground', 'buttonAccentHoverText'],
    'Default button' => ['buttonDefaultBackground', 'buttonDefaultBorder', 'buttonDefaultText', 'buttonDefaultHoverBackground', 'buttonDefaultHoverBorder', 'buttonDefaultHoverText'],
    'Inputs' => ['inputBackground', 'inputText', 'inputPlaceholderText'],
    'Menus' => ['menuBackground', 'menuBorder', 'menuSeparator', 'menuText', 'menuItemText', 'menuItemHoverBackground', 'menuItemHoverText'],
    'Surfaces' => ['topBarBackground', 'topBarText', 'topSubBarBackground', 'modalBackground', 'modalText', 'viewerBackground', 'listItemText', 'backgroundDarkAlpha', 'backgroundLightAlpha'],
    'Alerts' => ['alertBackground', 'alertText', 'alertAccent'],
    'Status' => ['colorSuccess', 'colorFail'],
    'Named colors' => ['colorBlue', 'colorBlueHover', 'colorGreen', 'colorGreenHover', 'colorOrange', 'colorOrangeHover', 'colorPurple', 'colorPurpleHover', 'colorRed', 'colorRedHover'],
];
// [foreground, background, label]
$contrastPairs = [
    ['bodyText', 'bodyBackground', 'Body text'],
    ['bodyTextSubtle', 'bodyBackground', 'Subtle text'],
    ['bodyTextDisabled', 'bodyBackground', 'Disabled text'],
    ['linkText', 'bodyBackground', 'Link'],
    ['colorAccent', 'bodyBackground', 'Accent as text'],
    ['bodyText', 'bodyEmpty', 'Text on empty'],
    ['buttonAccentText', 'buttonAccentBackground', 'Accent button'],
    ['buttonAccentHoverText', 'buttonAccentHoverBackground', 'Accent button :hover'],
    ['buttonDefaultText', 'buttonDefaultBackground', 'Default button'],
    ['buttonDefaultHoverText', 'buttonDefaultHoverBackground', 'Default button :hover'],
    ['inputText', 'inputBackground', 'Input'],
    ['inputPlaceholderText', 'inputBackground', 'Input placeholder'],
    ['menuItemText', 'menuBackground', 'Menu item'],
    ['menuItemHoverText', 'menuItemHoverBackground', 'Menu item :hover'],
    ['topBarText', 'topBarBackground', 'Top bar'],
    ['modalText', 'modalBackground', 'Modal'],
    ['alertText', 'alertBackground', 'Growl / highlight'],
    ['listItemText', 'backgroundDarkAlpha', 'List item overlay'],
];
$buttonColors = ['default', 'accent', 'blue', 'green', 'orange', 'purple', 'red', 'grey', 'black', 'white'];
$buttonVariants = [
    '' => 'Normal',
    'outline' => 'Outline',
    'off' => 'Off',
    'disabled' => 'Disabled',
];
$sections = [
    'pp-tokens' => ['Tokens', 'fas fa-swatchbook'],
    'pp-contrast' => ['Contrast', 'fas fa-circle-half-stroke'],
    'pp-matrix' => ['All palettes', 'fas fa-table-cells'],
    'pp-typography' => ['Typography', 'fas fa-font'],
    'pp-buttons' => ['Buttons', 'fas fa-hand-pointer'],
    'pp-tags' => ['Tags & badges', 'fas fa-tags'],
    'pp-menus' => ['Menus', 'fas fa-bars'],
    'pp-tabs' => ['Tabs & navigation', 'fas fa-folder'],
    'pp-forms' => ['Forms', 'fas fa-pen-to-square'],
    'pp-feedback' => ['Growls & modals', 'fas fa-bell'],
    'pp-lists' => ['Lists & code', 'fas fa-list'],
    'pp-listing' => ['Listing', 'fas fa-photo-film'],
];
$sampleMenuItems = [
    ['fas fa-id-card', 'My Profile', ''],
    ['fas fa-photo-film', 'Files', 'current'],
    ['fas fa-heart', 'Liked', ''],
    ['fas fa-user-cog', 'Settings', ''],
    ['fas fa-route', 'Routing', 'paid'],
];
$renderMenu = function () use ($sampleMenuItems): string {
    $html = '<div class="pop-box-label">Section label</div><ul>';
    foreach ($sampleMenuItems as [$icon, $label, $class]) {
        $html .= '<li class="with-icon ' . $class . '"><a><span class="btn-icon ' . $icon . '"></span><span class="btn-text">' . $label . ($class !== '' ? ' <i class="color-body-text-subtle">(' . $class . ')</i>' : '') . '</span></a></li>';
    }
    $html .= '<li class="with-icon pp-force-hover"><a><span class="btn-icon fas fa-hand-pointer"></span><span class="btn-text">Forced :hover</span></a></li>';
    $html .= '</ul>';
    $html .= '<div class="or-separator margin-top-5 margin-bottom-5"></div>';
    $html .= '<div class="pop-box-label">Palette</div><div class="pop-box-block" data-content="palettes"><a class="current">Current</a><a>Light</a><a>Dark</a><a>Lush</a></div>';
    $html .= '<div class="or-separator margin-top-5 margin-bottom-5"></div>';
    $html .= '<div class="pop-box-label pop-box-label--edition"><span>Pro edition</span><span class="badge badge--paid">pro</span></div>';
    $html .= '<ul><li><a>Item without icon</a></li><li class="current"><a>Current without icon</a></li></ul>';

    return $html;
};
?>
<style>
.pp-section { margin-bottom: 40px; scroll-margin-top: 140px; }
.pp-section > .header { margin-bottom: 15px; }
.pp-hint { color: var(--bodyTextSubtle); margin: 0 0 15px; }
.pp-grid { display: grid; gap: 20px; grid-template-columns: repeat(auto-fill, minmax(280px, 1fr)); }
.pp-grid--wide { grid-template-columns: repeat(auto-fill, minmax(380px, 1fr)); }
.pp-box { border: 1px solid var(--bodySeparator); border-radius: 6px; padding: 15px; min-width: 0; }
.pp-box-title { font-size: 0.85em; text-transform: uppercase; letter-spacing: .05em; color: var(--bodyTextSubtle); margin: 0 0 10px; font-weight: 600; }
.pp-group-title { font-weight: 600; margin: 15px 0 8px; }
.pp-swatches { display: grid; gap: 8px; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); }
.pp-swatch { display: flex; gap: 10px; align-items: center; min-width: 0; }
.pp-chip { flex: 0 0 auto; width: 36px; height: 36px; border-radius: 6px; border: 1px solid var(--bodySeparator); background-image: linear-gradient(45deg, #ccc 25%, transparent 25%), linear-gradient(-45deg, #ccc 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #ccc 75%), linear-gradient(-45deg, transparent 75%, #ccc 75%); background-size: 10px 10px; background-position: 0 0, 0 5px, 5px -5px, -5px 0; position: relative; overflow: hidden; }
.pp-chip > i { position: absolute; inset: 0; }
.pp-swatch-meta { min-width: 0; line-height: 1.3; }
.pp-swatch-name { font-family: monospace; font-size: 0.9em; }
.pp-swatch-value { font-family: monospace; font-size: 0.8em; color: var(--bodyTextSubtle); white-space: nowrap; overflow: hidden; text-overflow: ellipsis; display: block; }
.pp-scroll { overflow-x: auto; }
.pp-table { border-collapse: collapse; width: 100%; font-size: 0.9em; }
.pp-table th, .pp-table td { padding: 6px 8px; border-bottom: 1px solid var(--bodySeparator); text-align: start; vertical-align: middle; white-space: nowrap; }
.pp-table th { font-weight: 600; color: var(--bodyTextSubtle); }
.pp-table code { font-size: 0.9em; }
.pp-sample { display: inline-block; padding: 4px 10px; border-radius: 4px; font-weight: 600; }
.pp-pass, .pp-fail, .pp-warn { display: inline-block; padding: 1px 6px; border-radius: 3px; font-size: 0.8em; font-weight: 700; color: #FFF; }
.pp-pass { background: var(--colorGreenHover); }
.pp-warn { background: var(--colorOrangeHover); }
.pp-fail { background: var(--colorRedHover); }
.pp-matrix th.pp-current, .pp-matrix td.pp-current { box-shadow: inset 2px 0 0 var(--colorAccent), inset -2px 0 0 var(--colorAccent); }
.pp-matrix th.pp-current { color: var(--colorAccent); box-shadow: inset 2px 0 0 var(--colorAccent), inset -2px 0 0 var(--colorAccent), inset 0 2px 0 var(--colorAccent); }
.pp-matrix tbody tr:last-child td.pp-current { box-shadow: inset 2px 0 0 var(--colorAccent), inset -2px 0 0 var(--colorAccent), inset 0 -2px 0 var(--colorAccent); }
.pp-matrix th[data-pp-palette] { cursor: pointer; }
.pp-matrix th[data-pp-palette]:hover { color: var(--linkText); }
.pp-matrix .pp-chip { width: 28px; height: 22px; border-radius: 4px; display: block; margin: auto; }
.pp-matrix td.pp-token { font-family: monospace; }
.pp-matrix td[data-pp-col] { position: relative; }
.pp-matrix .pp-fail-icon { position: absolute; top: 50%; left: calc(50% + 18px); transform: translateY(-50%); color: var(--colorRedHover); font-size: 0.85em; cursor: help; }
.pp-matrix [data-pp-fails] .pp-fail { cursor: help; }
.pp-btn-matrix td { padding: 8px; }
.pp-btn-matrix .btn { margin: 0; }
.pp-row { display: flex; flex-wrap: wrap; gap: 8px; align-items: center; margin-bottom: 10px; }
.pp-row .btn { margin: 0; }
.pp-live-menus { position: relative; z-index: 2; }
.pp-live-menus-row { position: relative; display: flex; flex-wrap: wrap; gap: 15px; align-items: center; }
.pp-static-menu { position: relative; min-width: 0; }
.pp-static-menu .pop-box { display: block !important; position: relative; top: auto; left: auto; right: auto; inset: auto; transform: none; opacity: 1; z-index: 1; }
.pp-static-menu .pop-box::before, .pp-static-menu .pop-box::after { display: none; }
.pp-force-hover > a { background: var(--menuItemHoverBackground); color: var(--menuItemHoverText) !important; }
.pp-surface { border-radius: 6px; padding: 15px; margin-bottom: 10px; border: 1px solid var(--bodySeparator); }
.pp-surface--topbar { background: var(--topBarBackground); color: var(--topBarText); }
.pp-surface--subbar { background: var(--topSubBarBackground); color: var(--topBarText); }
[data-content=pp-inline-loader]:empty { display: none; }
.pp-static-topbar { position: relative; z-index: auto; border-radius: 6px; overflow: hidden; }
.pp-static-topbar ul { margin: 0; padding: 0; height: 100%; position: relative; }
.pp-static-topbar li.top-bar-search-input { float: none; height: 100%; }
.pp-static-topbar .input-search { width: 100%; }
.pp-surface--modal { background: var(--modalBackground); color: var(--modalText); }
.pp-surface--viewer { background: var(--viewerBackground); color: #FFF; }
.pp-surface--empty { background: var(--bodyEmpty); color: var(--bodyText); }
.pp-surface--dark-alpha { background: var(--backgroundDarkAlpha); color: var(--listItemText); }
.pp-surface--light-alpha { background: var(--backgroundLightAlpha); color: var(--bodyText); }
.pp-growl-host .growl { position: static; width: auto; margin: 0 0 10px; transform: none; }
</style>

<div class="settings-layout">
<nav class="settings-nav no-select" aria-label="Palette preview">
    <ul class="settings-nav-list">
        <?php foreach ($sections as $anchor => [$label, $icon]) { ?>
        <li data-pp-nav="<?php echo $anchor; ?>">
            <a href="#<?php echo $anchor; ?>"><span class="btn-icon <?php echo $icon; ?>"></span><span class="btn-text"><?php echo $label; ?></span></a>
        </li>
        <?php } ?>
    </ul>
</nav>
<div class="settings-layout-main">

<?php /* ---------------------------------------------------------------- TOKENS */ ?>
<section id="pp-tokens" class="pp-section">
    <div class="header header-tabs no-select">
        <h2 class="header-title"><span class="header-icon fas fa-swatchbook"></span><span>Tokens</span> <span class="color-body-text-subtle" data-content="pp-current-palette"></span></h2>
    </div>
    <p class="pp-hint">Live CSS custom properties on <code class="code">:root</code> for the previewed palette. Chips paint <code class="code">var(--token)</code> directly; values are the resolved computed values.</p>
    <?php foreach ($tokenGroups as $group => $tokens) { ?>
        <div class="pp-group-title"><?php echo $group; ?></div>
        <div class="pp-swatches">
            <?php foreach ($tokens as $token) { ?>
                <div class="pp-swatch">
                    <span class="pp-chip"><i style="background: var(--<?php echo $token; ?>);"></i></span>
                    <span class="pp-swatch-meta">
                        <span class="pp-swatch-name">--<?php echo $token; ?></span>
                        <span class="pp-swatch-value" data-pp-token-value="<?php echo $token; ?>"></span>
                    </span>
                </div>
            <?php } ?>
        </div>
    <?php } ?>
</section>

<?php /* ---------------------------------------------------------------- CONTRAST */ ?>
<section id="pp-contrast" class="pp-section">
    <div class="header header-tabs no-select">
        <h2 class="header-title"><span class="header-icon fas fa-circle-half-stroke"></span><span>Contrast</span></h2>
    </div>
    <p class="pp-hint">WCAG 2 contrast ratio for the foreground/background pairs the theme actually uses. Translucent colors are composited over <code class="code">--bodyBackground</code>. AA ≥ 4.5, AA large ≥ 3.</p>
    <div class="pp-scroll">
        <table class="pp-table" data-content="pp-contrast">
            <thead>
                <tr><th>Pair</th><th>Sample</th><th>Foreground</th><th>Background</th><th>Ratio</th><th>Result</th></tr>
            </thead>
            <tbody>
                <?php foreach ($contrastPairs as [$fg, $bg, $label]) { ?>
                    <tr data-pp-fg="<?php echo $fg; ?>" data-pp-bg="<?php echo $bg; ?>">
                        <td><?php echo $label; ?></td>
                        <td><span class="pp-sample" style="color: var(--<?php echo $fg; ?>); background: var(--<?php echo $bg; ?>);">Aa Sample</span></td>
                        <td><code class="code">--<?php echo $fg; ?></code></td>
                        <td><code class="code">--<?php echo $bg; ?></code></td>
                        <td data-content="ratio"></td>
                        <td data-content="result"></td>
                    </tr>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<?php /* ---------------------------------------------------------------- MATRIX */ ?>
<section id="pp-matrix" class="pp-section">
    <div class="header header-tabs no-select">
        <h2 class="header-title"><span class="header-icon fas fa-table-cells"></span><span>All palettes</span></h2>
    </div>
    <p class="pp-hint">Every token across every palette, side by side. Hover a chip for its value, click a column header to preview that palette. The <b>Fails</b> row counts contrast pairs below 4.5 (hover it for the list); an alert icon marks each token in a failing pair (hover it for details).</p>
    <div class="pp-scroll">
        <table class="pp-table pp-matrix" data-content="pp-matrix">
            <thead>
                <tr>
                    <th>Token</th>
                    <?php foreach ($paletteHandles as $handle => $name) { ?>
                        <th data-pp-palette="<?php echo $handle; ?>" data-pp-col="<?php echo $handle; ?>"><?php echo $name; ?></th>
                    <?php } ?>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td class="pp-token"><b>Fails</b></td>
                    <?php foreach (array_keys($paletteHandles) as $handle) { ?>
                        <td data-pp-col="<?php echo $handle; ?>" data-pp-fails="<?php echo $handle; ?>"></td>
                    <?php } ?>
                </tr>
                <?php foreach ($tokenGroups as $group => $tokens) { ?>
                    <?php foreach ($tokens as $token) { ?>
                        <tr>
                            <td class="pp-token">--<?php echo $token; ?></td>
                            <?php foreach (array_keys($paletteHandles) as $handle) { ?>
                                <td data-pp-col="<?php echo $handle; ?>"><span class="pp-chip" data-pp-cell="<?php echo $handle . ':' . $token; ?>"><i></i></span></td>
                            <?php } ?>
                        </tr>
                    <?php } ?>
                <?php } ?>
            </tbody>
        </table>
    </div>
</section>

<?php /* ---------------------------------------------------------------- TYPOGRAPHY */ ?>
<section id="pp-typography" class="pp-section">
    <div class="header header-tabs no-select">
        <h2 class="header-title"><span class="header-icon fas fa-font"></span><span>Typography</span></h2>
    </div>
    <div class="pp-grid pp-grid--wide">
        <div class="pp-box">
            <div class="pp-box-title">Headings & body</div>
            <h1>Heading 1</h1>
            <h2>Heading 2</h2>
            <h3>Heading 3</h3>
            <h4>Heading 4</h4>
            <p>Body text with a <a href="#pp-typography">regular link</a>, <b>bold</b>, <i>italic</i>, <code class="code">inline code</code> and <span class="highlight">highlighted text</span>.</p>
            <p class="color-body-text-subtle">Subtle text (.color-body-text-subtle) for secondary information.</p>
            <p style="color: var(--bodyTextDisabled);">Disabled text (--bodyTextDisabled).</p>
            <p class="font-size-small">Small text (.font-size-small).</p>
        </div>
        <div class="pp-box">
            <div class="pp-box-title">Color utilities</div>
            <?php foreach (['color-accent', 'color-success', 'color-fail', 'color-blue', 'color-green', 'color-orange', 'color-purple', 'color-red', 'color-grey', 'color-body-text-subtle'] as $class) { ?>
                <div class="<?php echo $class; ?>"><span class="fas fa-circle margin-right-5"></span>.<?php echo $class; ?></div>
            <?php } ?>
            <div class="red-warning margin-top-10"><span class="fas fa-exclamation-triangle"></span> .red-warning</div>
        </div>
        <div class="pp-box">
            <div class="pp-box-title">Surfaces</div>
            <div class="pp-surface pp-surface--topbar">--topBarBackground / --topBarText</div>
            <div class="pp-surface pp-surface--subbar">--topSubBarBackground</div>
            <div class="pp-surface pp-surface--modal">--modalBackground / --modalText</div>
            <div class="pp-surface pp-surface--empty">--bodyEmpty</div>
            <div class="pp-surface pp-surface--viewer">--viewerBackground</div>
            <div class="pp-surface pp-surface--dark-alpha">--backgroundDarkAlpha / --listItemText</div>
            <div class="pp-surface pp-surface--light-alpha">--backgroundLightAlpha</div>
            <hr class="line-separator">
            <div class="or-separator margin-top-10 margin-bottom-10"></div>
        </div>
    </div>
</section>

<?php /* ---------------------------------------------------------------- BUTTONS */ ?>
<section id="pp-buttons" class="pp-section">
    <div class="header header-tabs no-select">
        <h2 class="header-title"><span class="header-icon fas fa-hand-pointer"></span><span>Buttons</span></h2>
    </div>
    <div class="pp-scroll pp-box margin-bottom-20">
        <table class="pp-table pp-btn-matrix">
            <thead>
                <tr>
                    <th>Color</th>
                    <?php foreach ($buttonVariants as $label) { ?>
                        <th><?php echo $label; ?></th>
                    <?php } ?>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($buttonColors as $color) { ?>
                    <tr>
                        <td><code class="code">.<?php echo $color; ?></code></td>
                        <?php foreach (array_keys($buttonVariants) as $variant) { ?>
                            <td><a class="btn btn-small <?php echo trim($color . ' ' . $variant); ?>"><span class="btn-icon fas fa-check"></span><span class="btn-text"><?php echo ucfirst($color); ?></span></a></td>
                        <?php } ?>
                    </tr>
                <?php } ?>
                <tr>
                    <td><code class="code">.default--hover</code></td>
                    <td><a class="btn btn-small default default--hover"><span class="btn-text">Forced hover</span></a></td>
                    <td colspan="3"></td>
                </tr>
                <tr>
                    <td><code class="code">.plain</code></td>
                    <td><a class="btn btn-small plain"><span class="btn-icon fas fa-ellipsis"></span><span class="btn-text">Plain</span></a></td>
                    <td colspan="3"></td>
                </tr>
            </tbody>
        </table>
    </div>
    <div class="pp-grid">
        <div class="pp-box">
            <div class="pp-box-title">Sizes</div>
            <div class="pp-row">
                <a class="btn btn-small accent">Small</a>
                <a class="btn accent">Regular</a>
                <a class="btn btn-big accent">Big</a>
            </div>
            <div class="pp-row">
                <a class="btn btn-small default">Small</a>
                <a class="btn default">Regular</a>
                <a class="btn btn-big default">Big</a>
            </div>
            <div class="pp-row">
                <a class="btn btn-capsule default">Capsule</a>
                <a class="btn btn-capsule accent">Capsule</a>
                <a class="btn btn-capsule accent outline">Capsule</a>
            </div>
        </div>
        <div class="pp-box">
            <div class="pp-box-title">Social / toggles</div>
            <div class="pp-row">
                <a class="btn btn-small default btn-like btn-unliked"><span class="btn-icon far fa-heart"></span><span class="btn-text">Like</span></a>
                <a class="btn btn-small default btn-like btn-liked"><span class="btn-icon fas fa-heart"></span><span class="btn-text">Liked</span></a>
            </div>
            <div class="pp-row">
                <a class="btn btn-small default btn-follow btn-unfollowed"><span class="btn-icon fas fa-user-plus"></span><span class="btn-text">Follow</span></a>
                <a class="btn btn-small default btn-follow btn-followed"><span class="btn-icon fas fa-user-check"></span><span class="btn-text">Following</span></a>
            </div>
            <div class="pp-row">
                <a class="btn btn-small default btn-album-not-cover"><span class="btn-icon far fa-star"></span><span class="btn-text">Not cover</span></a>
                <a class="btn btn-small default btn-album-is-cover"><span class="btn-icon fas fa-star"></span><span class="btn-text">Is cover</span></a>
            </div>
        </div>
        <div class="pp-box">
            <div class="pp-box-title">Form buttons</div>
            <div class="btn-container">
                <button class="btn btn-input accent" type="button"><span class="btn-icon fas fa-check-circle"></span><span class="btn-text">Submit</span></button>
                <span class="btn-alt">or <a href="#pp-buttons">cancel</a></span>
            </div>
            <div class="btn-container margin-top-10">
                <button class="btn btn-input default" type="button"><span class="btn-icon fas fa-floppy-disk"></span><span class="btn-text">Save changes</span></button>
            </div>
        </div>
    </div>
</section>

<?php /* ---------------------------------------------------------------- TAGS & BADGES */ ?>
<section id="pp-tags" class="pp-section">
    <div class="header header-tabs no-select">
        <h2 class="header-title"><span class="header-icon fas fa-tags"></span><span>Tags & badges</span></h2>
    </div>
    <div class="pp-grid">
        <div class="pp-box">
            <div class="pp-box-title">Tags</div>
            <ul class="content-tags">
                <?php foreach (['default' => 'landscape', 'accent' => 'current-tag', 'default outline' => 'outline', 'blue' => 'blue', 'green' => 'green', 'red' => 'red'] as $color => $name) { ?>
                    <li class="tag-container"><a class="tag btn btn-capsule <?php echo $color; ?>" rel="tag"><?php echo $name; ?></a></li>
                <?php } ?>
            </ul>
            <div class="margin-top-10">
                <a class="tag--pop-box">tag--pop-box</a>
                <a class="tag--pop-box">another</a>
            </div>
        </div>
        <div class="pp-box">
            <div class="pp-box-title">Badges & labels</div>
            <div class="pp-row">
                <span class="badge badge--paid">pro</span>
                <span class="badge badge--paid">lite</span>
            </div>
            <div class="pp-row">
                <span class="label label-flag-safe">safe</span>
                <span class="label label-flag-unsafe">NSFW</span>
            </div>
            <div class="pp-row">
                <div class="top-bar-notifications display-inline-block"><div class="top-btn-text position-relative"><span class="icon fas fa-bell"></span><span class="top-btn-number on">9</span></div></div>
                <span class="color-body-text-subtle font-size-small">.top-btn-number.on</span>
            </div>
        </div>
        <div class="pp-box">
            <div class="pp-box-title">Loaders & empty</div>
            <div class="pp-row">
                <div class="loading-indicator"></div><div class="loading-text">loading</div>
            </div>
            <div class="pp-row position-relative" style="height: 40px;" data-content="pp-inline-loader"></div>
            <div class="content-empty" style="padding: 10px 0; min-block-size: 0;">
                <span class="icon fa-solid fa-ellipsis"></span>
                <h2>There's nothing to show here.</h2>
            </div>
        </div>
    </div>
</section>

<?php /* ---------------------------------------------------------------- MENUS */ ?>
<section id="pp-menus" class="pp-section">
    <div class="header header-tabs no-select">
        <h2 class="header-title"><span class="header-icon fas fa-bars"></span><span>Menus</span></h2>
    </div>
    <p class="pp-hint">The static copies below are always open (forced <code class="code">display: block</code>) so they can be compared while switching palettes. The live buttons open the real pop boxes.</p>
    <div class="pp-grid">
        <div class="pp-box pp-live-menus">
            <div class="pp-box-title">.pop-btn (live)</div>
            <div class="pp-live-menus-row">
                <div data-content="pop-selection" class="pop-btn pop-keep-click">
                    <div class="pop-btn-text">
                        <span class="icon fas fa-bars"></span>
                        <span class="btn-text">Live menu</span>
                        <span class="fas fa-angle-down"></span>
                    </div>
                    <div class="pop-box anchor-left arrow-box arrow-box-top margin-top-10">
                        <div class="pop-box-inner pop-box-menu"><?php echo $renderMenu(); ?></div>
                    </div>
                </div>
                <div data-content="pop-selection" class="pop-btn pop-keep-click">
                    <div class="pop-btn-text">
                        <span class="icon fas fa-table-columns"></span>
                        <span class="btn-text">Live columns menu</span>
                        <span class="fas fa-angle-down"></span>
                    </div>
                    <div class="pop-box --auto-cols pbcols3 anchor-left arrow-box arrow-box-top margin-top-10">
                        <div class="pop-box-inner pop-box-menu pop-box-menucols">
                            <ul>
                                <?php foreach (['Website','Content', 'Listings', 'File uploads', 'Semantics', 'Categories', 'Theme', 'System', 'Languages', 'Email', 'Tools', 'Logo'] as $i => $label) { ?>
                                    <li class="with-icon<?php echo $i === 6 ? ' current' : ''; ?>"><a><span class="btn-icon fas fa-circle"></span><span class="btn-text"><?php echo $label; ?></span></a></li>
                                <?php } ?>
                            </ul>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        <div class="pp-static-menu">
            <div class="pp-box-title">.pop-box .pop-box-menu</div>
            <div class="pop-box">
                <div class="pop-box-inner pop-box-menu"><?php echo $renderMenu(); ?></div>
            </div>
        </div>
        <div class="pp-static-menu">
            <div class="pp-box-title">.top-bar-notifications-container</div>
            <div class="top-bar-notifications-container c9 pop-box">
                <div class="pop-box-inner">
                    <div class="top-bar-notifications-header">
                        <span class="pop-box-label margin-0"><i class="fas fa-bell"></i> Notifications</span>
                    </div>
                    <div class="top-bar-notifications-list">
                        <ul>
                            <li class="new"><a><span class="user-image default-user-image"><span class="icon fas fa-user-circle"></span></span></a><span class="notification-text"><a>NASA</a> liked your image <a>1X98</a></span><span class="how-long-ago">moments ago</span></li>
                            <li><a><span class="user-image default-user-image"><span class="icon fas fa-user-circle"></span></span></a><span class="notification-text"><a>NASA</a> is now following you</span><span class="how-long-ago">4 days ago</span></li>
                            <li><span class="user-image default-user-image"><span class="icon fas fa-user-circle"></span></span><span class="notification-text">A private user liked your image <a>3PW</a></span><span class="how-long-ago">4 days ago</span></li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </div>
</section>

<?php /* ---------------------------------------------------------------- TABS & NAVIGATION */ ?>
<section id="pp-tabs" class="pp-section">
    <div class="header header-tabs no-select">
        <h2 class="header-title"><span class="header-icon fas fa-folder"></span><span>Tabs & navigation</span></h2>
    </div>
    <div class="pp-box margin-bottom-20">
        <div class="pp-box-title">.header-tabs .content-tabs</div>
        <div class="header header-tabs no-select pp-demo-tabs">
            <h2 class="header-title"><span class="header-icon fas fa-images"></span><span class="phone-hide">Title</span></h2>
            <div class="content-tabs-container">
                <div class="content-tabs-wrap">
                    <ul class="content-tabs">
                        <li class="current"><a href="#pp-tabs"><span>Current</span></a></li>
                        <li><a href="#pp-tabs"><span>Tab</span></a></li>
                        <li><a href="#pp-tabs"><span>Another tab</span></a></li>
                    </ul>
                </div>
            </div>
            <div class="header-content-right header--centering">
                <a class="btn btn-small default"><span class="btn-icon fas fa-plus"></span><span class="btn-text">Header action</span></a>
            </div>
        </div>
    </div>
    <div class="pp-grid">
        <div class="pp-box">
            <div class="pp-box-title">Breadcrumb</div>
            <nav aria-label="Breadcrumb" class="breadcrumb">
                <ol>
                    <li><a href="#pp-tabs">Home</a></li>
                    <li><a href="#pp-tabs">Album</a></li>
                    <li><span aria-current="page">Current item</span></li>
                </ol>
            </nav>
        </div>
        <div class="pp-box">
            <div class="pp-box-title">Pagination</div>
            <ul class="content-listing-pagination visible" data-type="classic">
                <li class="pagination-prev pagination-disabled"><a><span class="icon fas fa-angle-left"></span></a></li>
                <li class="pagination-page pagination-current"><a>1</a></li>
                <li class="pagination-next"><a href="#pp-tabs"><span class="icon fas fa-angle-right"></span></a></li>
            </ul>
            <div class="content-listing-more margin-top-10">
                <button class="btn default" type="button"><i class="fas fa-plus-circle margin-right-5"></i>Load more</button>
            </div>
        </div>
    </div>
</section>

<?php /* ---------------------------------------------------------------- FORMS */ ?>
<section id="pp-forms" class="pp-section">
    <div class="header header-tabs no-select">
        <h2 class="header-title"><span class="header-icon fas fa-pen-to-square"></span><span>Forms</span></h2>
    </div>
    <form class="pp-grid pp-grid--wide" onsubmit="return false;" autocomplete="off">
        <div class="pp-box">
            <div class="pp-box-title">Text inputs</div>
            <div class="input-label">
                <label for="pp-text">Text input</label>
                <input type="text" id="pp-text" class="text-input" placeholder="Placeholder text">
                <div class="input-below">Helper text below the input (.input-below).</div>
            </div>
            <div class="input-label">
                <label for="pp-text-filled">Filled</label>
                <input type="text" id="pp-text-filled" class="text-input" value="Some value">
            </div>
            <div class="input-label">
                <label for="pp-text-error">With error</label>
                <input type="text" id="pp-text-error" class="text-input" value="Invalid value">
                <div class="input-below input-warning red-warning">This field has an error.</div>
            </div>
            <div class="input-label">
                <label for="pp-text-disabled">Disabled</label>
                <input type="text" id="pp-text-disabled" class="text-input" value="Disabled value" disabled>
            </div>
            <div class="input-label">
                <label for="pp-text-readonly">Read only</label>
                <input type="text" id="pp-text-readonly" class="text-input" value="Read only value" readonly>
            </div>
            <div class="input-label">
                <label for="pp-number">Number</label>
                <div class="c4"><input type="number" id="pp-number" class="text-input" value="10" min="0"></div>
            </div>
        </div>
        <div class="pp-box">
            <div class="pp-box-title">Selects & textarea</div>
            <div class="input-label">
                <label for="pp-select">Select</label>
                <select id="pp-select" class="text-input">
                    <option value="1" selected>Enabled</option>
                    <option value="0">Disabled</option>
                </select>
                <div class="input-below">Selects use the same .text-input styles.</div>
            </div>
            <div class="input-label">
                <label for="pp-select-disabled">Select disabled</label>
                <select id="pp-select-disabled" class="text-input" disabled>
                    <option>Disabled select</option>
                </select>
            </div>
            <div class="input-label">
                <label for="pp-textarea">Textarea</label>
                <textarea id="pp-textarea" class="text-input r3 resize-vertical" placeholder="Write something..."></textarea>
            </div>
            <div class="input-label">
                <label for="pp-copy">Copy input</label>
                <div class="position-relative">
                    <input type="text" id="pp-copy" class="text-input" value="https://example.com/image.jpg" readonly data-focus="select-all">
                    <button type="button" class="input-action" data-action="copy" data-action-target="#pp-copy"><i class="far fa-copy"></i> copy</button>
                </div>
            </div>
        </div>
        <div class="pp-box">
            <div class="pp-box-title">Checkboxes & radios</div>
            <div class="checkbox-label"><label for="pp-check-1"><input type="checkbox" id="pp-check-1" checked> Checked checkbox</label></div>
            <div class="checkbox-label"><label for="pp-check-2"><input type="checkbox" id="pp-check-2"> Unchecked checkbox</label></div>
            <div class="checkbox-label"><label for="pp-check-3"><input type="checkbox" id="pp-check-3" disabled> Disabled checkbox</label></div>
            <div class="checkbox-label"><label for="pp-radio-1"><input type="radio" name="pp-radio" id="pp-radio-1" checked> Radio option A</label></div>
            <div class="checkbox-label"><label for="pp-radio-2"><input type="radio" name="pp-radio" id="pp-radio-2"> Radio option B</label></div>
        </div>
        <div class="pp-box">
            <div class="pp-box-title">Login-style inputs</div>
            <fieldset class="fancy-fieldset">
                <div class="input-with-button margin-bottom-10">
                    <input type="text" class="input" placeholder="Username or Email address">
                </div>
                <div class="input-with-button">
                    <input type="password" class="input" placeholder="Password" value="secret-password">
                    <button type="button" class="input-action-icon cursor-pointer --hide-password" data-action="toggle-password">
                        <span data-show-if="--hide-password" class="fas fa-eye-slash"></span>
                        <span data-show-if="--show-password" class="fas fa-eye"></span>
                    </button>
                </div>
            </fieldset>
        </div>
        <div class="pp-box">
            <div class="pp-box-title">Search input (top bar)</div>
            <div class="top-bar pp-static-topbar">
                <ul>
                    <li class="top-bar-search-input pop-btn pop-keep-click">
                        <div class="input-search">
                            <input class="search" type="text" placeholder="<?php echo _s('Search'); ?>" autocomplete="off" spellcheck="false">
                            <span class="fas fa-search icon--search"></span><span class="icon--close fas fa-times" title="<?php echo _s('Close'); ?>"></span><span class="icon--settings fa-solid fa-sliders" title="<?php echo _s('Advanced search'); ?>"></span>
                        </div>
                    </li>
                </ul>
            </div>
            <div class="pp-box-title margin-top-20">Search input (user profile)</div>
            <div class="input-search">
                <input class="search two-icon-padding" type="text" placeholder="User name" autocomplete="off" spellcheck="false">
                <span class="icon fas fa-search icon--search"></span><span class="icon icon--close fas fa-times hidden"></span>
            </div>
        </div>
    </form>
</section>

<?php /* ---------------------------------------------------------------- FEEDBACK */ ?>
<section id="pp-feedback" class="pp-section">
    <div class="header header-tabs no-select">
        <h2 class="header-title"><span class="header-icon fas fa-bell"></span><span>Growls & modals</span></h2>
    </div>
    <div class="pp-grid">
        <div class="pp-box">
            <div class="pp-box-title">Growl (live)</div>
            <div class="pp-row">
                <a class="btn btn-small default" data-action="pp-growl">Growl</a>
                <a class="btn btn-small default" data-action="pp-growl-expirable">Expirable growl</a>
                <a class="btn btn-small default" data-action="pp-growl-long">Long growl</a>
            </div>
            <div class="pp-box-title margin-top-20">Growl (static)</div>
            <div class="pp-growl-host">
                <div class="growl static">Static growl message (.growl.static)<span class="icon fas fa-times"></span></div>
            </div>
            <div class="growl static inline font-size-small">Learn about <i class="fas fa-palette"></i> <b>Palettes</b> at Chevereto <a>documentation</a>.</div>
        </div>
        <div class="pp-box">
            <div class="pp-box-title">Modals (live)</div>
            <div class="pp-row">
                <a class="btn btn-small default" data-action="pp-modal-simple">Simple modal</a>
                <a class="btn btn-small default" data-action="pp-modal-confirm">Confirm modal</a>
                <a class="btn btn-small default" data-action="pp-modal-form">Form modal</a>
            </div>
            <div class="pp-box-title margin-top-20">Loaders (live)</div>
            <div class="pp-row">
                <a class="btn btn-small default" data-action="pp-loading-fullscreen">Fullscreen loader (2s)</a>
                <a class="btn btn-small default" data-action="pp-loading-inline">Inline spinner</a>
            </div>
            <div class="pp-box-title margin-top-20">Other overlays (live)</div>
            <div class="pp-row">
                <a class="btn btn-small default" data-action="pp-upload-box">Toggle upload box</a>
                <a class="btn btn-small default" rel="tooltip" data-tiptip="top" title="Tooltip content">Hover for tooltip</a>
            </div>
        </div>
    </div>
    <div data-modal="pp-modal-form-template" class="hidden">
        <span class="modal-box-title"><i class="fas fa-pen-to-square"></i> Form modal</span>
        <p>Modal body text with a <a>link</a> and <span class="color-body-text-subtle">subtle text</span>.</p>
        <div class="modal-form">
            <div class="input-label c8">
                <label for="pp-modal-select">Role</label>
                <select name="pp-modal-select" id="pp-modal-select" class="text-input">
                    <option value="user" selected>User</option>
                    <option value="admin">Administrator</option>
                </select>
            </div>
            <div class="input-label c11">
                <label for="pp-modal-name">Name</label>
                <input type="text" name="pp-modal-name" id="pp-modal-name" class="text-input" placeholder="Placeholder text">
                <div class="input-below">Submitting shows a growl inside the modal.</div>
            </div>
            <div class="checkbox-label"><label for="pp-modal-check"><input type="checkbox" id="pp-modal-check" checked> Checkbox inside modal</label></div>
        </div>
    </div>
</section>

<?php /* ---------------------------------------------------------------- LISTS & CODE */ ?>
<section id="pp-lists" class="pp-section">
    <div class="header header-tabs no-select">
        <h2 class="header-title"><span class="header-icon fas fa-list"></span><span>Lists & code</span></h2>
    </div>
    <div class="pp-grid pp-grid--wide">
        <div class="pp-box">
            <div class="pp-box-title">.tabbed-content-list .table-li</div>
            <ul class="tabbed-content-list table-li">
                <li><div class="c4 display-table-cell padding-right-10 font-weight-bold">Width</div> <div class="display-table-cell">1920 pixels</div></li>
                <li><div class="c4 display-table-cell padding-right-10 font-weight-bold">Height</div> <div class="display-table-cell">1080 pixels</div></li>
                <li><div class="c4 display-table-cell padding-right-10 font-weight-bold">Size</div> <div class="display-table-cell">2.4 MB</div></li>
                <li><div class="c4 display-table-cell padding-right-10 font-weight-bold">Uploaded</div> <div class="display-table-cell"><a>2 days ago</a></div></li>
            </ul>
        </div>
        <div class="pp-box">
            <div class="pp-box-title">Code</div>
            <p>Response contains the <code class="code code--inline-background">status_txt</code> and <code class="code code--inline-background">status_code</code> properties.</p>
            <div class="input-label">
                <code id="pp-code-command" class="code code--command code--snippet" data-click="select-all">curl -X POST -H "X-API-Key: chv_key_here" https://example.com/api/1/upload</code>
                <button type="button" class="input-action" data-action="copy" data-action-target="#pp-code-command"><i class="far fa-copy"></i> <?php echo _s('copy'); ?></button>
            </div>
<pre><code class="code code--snippet">{
  "status_code": 200,
  "status_txt": "OK"
}</code></pre>
            <div class="input-label">
                <textarea id="pp-code-snippet" data-focus="select-all" class="code code--snippet code--inline-auto resize-vertical" autocomplete="off" spellcheck="false" readonly>&lt;script async src="https://example.com/sdk/pup.js" data-url="https://example.com/upload"&gt;&lt;/script&gt;</textarea>
                <button type="button" class="input-action" data-action="copy" data-action-target="#pp-code-snippet"><i class="far fa-copy"></i> <?php echo _s('copy'); ?></button>
            </div>
            <div class="position-relative">
                <textarea id="pp-code-embed" class="r2 resize-vertical" data-focus="select-all" readonly>[url=https://example.com][img]https://example.com/image.jpg[/img][/url]</textarea>
                <button type="button" class="input-action" data-action="copy" data-action-target="#pp-code-embed"><i class="far fa-copy"></i> <?php echo _s('copy'); ?></button>
            </div>
        </div>
    </div>
</section>

<?php /* ---------------------------------------------------------------- LISTING */ ?>
<section id="pp-listing" class="pp-section">
    <?php Handler::setVar('tabs', Handler::var('sub_tabs')); ?>
    <div class="header header-tabs no-select">
        <h2 class="header-title">
            <span class="header-icon fas fa-photo-film"></span>
            <span class="phone-hide">Listing</span>
        </h2>
        <?php require_theme_file('snippets/tabs'); ?>
        <?php
            Handler::setVar('user_items_editor', false);
            require_theme_file('snippets/user_items_editor');
        ?>
        <div class="header-content-right header--centering">
            <?php require_theme_file('snippets/listing_slideshow'); ?>
            <?php require_theme_file('snippets/listing_tools_editor'); ?>
        </div>
    </div>
    <p class="pp-hint">Real listing (latest 12 items) with selection tools, hover states, viewer and empty state. Switch tabs to see albums, tags and users.</p>
    <div id="content-listing-tabs" class="tabbed-listing">
        <div id="tabbed-content-group">
            <?php require_theme_file('snippets/listing'); ?>
        </div>
    </div>
</section>
</div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function () {
    var palettes = <?php echo json_encode(array_keys($paletteHandles)); ?>;
    var paletteNames = <?php echo json_encode($paletteHandles); ?>;
    var tokens = <?php echo json_encode(array_merge(...array_values($tokenGroups))); ?>;
    var pairs = <?php echo json_encode($contrastPairs); ?>;
    var html = document.documentElement;
    var probe = document.createElement("span");
    probe.style.display = "none";
    document.body.appendChild(probe);

    var currentHandle = function () {
        var match = html.className.match(/(?:^|\s)palette-(\S+)/);
        return match ? match[1] : "";
    };
    var readTokens = function () {
        var style = getComputedStyle(html);
        var out = {};
        tokens.forEach(function (token) {
            out[token] = style.getPropertyValue("--" + token).trim();
        });
        return out;
    };
    // Resolve any CSS color string to [r, g, b, a]
    var toRgba = function (value) {
        if (!value) {
            return null;
        }
        probe.style.color = "";
        probe.style.color = value;
        var m = getComputedStyle(probe).color.match(/rgba?\(([^)]+)\)/);
        if (!m) {
            return null;
        }
        var p = m[1].split(/[\s,\/]+/).filter(Boolean).map(parseFloat);
        return [p[0], p[1], p[2], p.length > 3 ? p[3] : 1];
    };
    var over = function (top, bottom) {
        var a = top[3];
        return [0, 1, 2].map(function (i) {
            return top[i] * a + bottom[i] * (1 - a);
        }).concat([1]);
    };
    var luminance = function (c) {
        var v = [0, 1, 2].map(function (i) {
            var s = c[i] / 255;
            return s <= 0.03928 ? s / 12.92 : Math.pow((s + 0.055) / 1.055, 2.4);
        });
        return 0.2126 * v[0] + 0.7152 * v[1] + 0.0722 * v[2];
    };
    var contrast = function (values, fg, bg) {
        var white = [255, 255, 255, 1];
        var base = toRgba(values.bodyBackground) || white;
        base = over(base, white);
        var b = toRgba(values[bg]);
        var f = toRgba(values[fg]);
        if (!b || !f) {
            return null;
        }
        b = over(b, base);
        f = over(f, b);
        var l1 = luminance(f), l2 = luminance(b);
        return (Math.max(l1, l2) + 0.05) / (Math.min(l1, l2) + 0.05);
    };
    var verdict = function (ratio) {
        if (ratio === null) {
            return '<span class="pp-warn">n/a</span>';
        }
        if (ratio >= 7) {
            return '<span class="pp-pass">AAA</span>';
        }
        if (ratio >= 4.5) {
            return '<span class="pp-pass">AA</span>';
        }
        if (ratio >= 3) {
            return '<span class="pp-warn">AA large</span>';
        }
        return '<span class="pp-fail">Fail</span>';
    };
    // [{fg, bg, label, ratio}] for every pair below AA
    var failingPairs = function (values) {
        var out = [];
        pairs.forEach(function (pair) {
            var r = contrast(values, pair[0], pair[1]);
            if (r !== null && r < 4.5) {
                out.push({ fg: pair[0], bg: pair[1], label: pair[2], ratio: r });
            }
        });
        return out;
    };
    var describeFail = function (f) {
        return f.label + ": --" + f.fg + " on --" + f.bg + " " + f.ratio.toFixed(2) + ":1";
    };

    var lastRendered = null;
    var renderCurrent = function () {
        var handle = currentHandle();
        lastRendered = handle;
        var values = readTokens();
        document.querySelectorAll("[data-pp-token-value]").forEach(function (el) {
            var value = values[el.getAttribute("data-pp-token-value")] || "(not set)";
            el.textContent = value;
            el.title = value;
        });
        document.querySelectorAll("[data-content=pp-contrast] tr[data-pp-fg]").forEach(function (row) {
            var ratio = contrast(values, row.getAttribute("data-pp-fg"), row.getAttribute("data-pp-bg"));
            row.querySelector("[data-content=ratio]").textContent = ratio === null ? "—" : ratio.toFixed(2) + ":1";
            row.querySelector("[data-content=result]").innerHTML = verdict(ratio);
        });
        document.querySelectorAll("[data-pp-menu]").forEach(function (el) {
            el.classList.toggle("current", el.getAttribute("data-pp-menu") === handle);
        });
        var menuLabel = document.querySelector("[data-content=pp-palette-label]");
        if (menuLabel) {
            menuLabel.textContent = paletteNames[handle] || handle;
        }
        document.querySelectorAll("[data-pp-col]").forEach(function (el) {
            el.classList.toggle("pp-current", el.getAttribute("data-pp-col") === handle);
        });
        var label = document.querySelector("[data-content=pp-current-palette]");
        if (label) {
            label.textContent = "— " + (paletteNames[handle] || handle) + " (palette-" + handle + ")";
        }
    };
    var renderMatrix = function () {
        var original = html.className;
        var originalData = html.getAttribute("data-palette");
        var base = original.replace(/(?:^|\s)palette-\S+/g, " ").trim();
        palettes.forEach(function (handle) {
            html.className = (base + " palette-" + handle).trim();
            var values = readTokens();
            tokens.forEach(function (token) {
                var cell = document.querySelector('[data-pp-cell="' + handle + ':' + token + '"]');
                if (!cell) {
                    return;
                }
                var value = values[token];
                cell.title = "--" + token + ": " + (value || "(not set)");
                cell.firstElementChild.style.background = value || "transparent";
                var oldIcon = cell.parentNode.querySelector(".pp-fail-icon");
                if (oldIcon) {
                    oldIcon.remove();
                }
            });
            var failed = failingPairs(values);
            failed.forEach(function (f) {
                [f.fg, f.bg].forEach(function (token) {
                    var cell = document.querySelector('[data-pp-cell="' + handle + ':' + token + '"]');
                    if (!cell) {
                        return;
                    }
                    var icon = cell.parentNode.querySelector(".pp-fail-icon");
                    if (!icon) {
                        icon = document.createElement("span");
                        icon.className = "pp-fail-icon fas fa-triangle-exclamation";
                        cell.parentNode.appendChild(icon);
                    }
                    icon.title = (icon.title ? icon.title + "\n" : "") + describeFail(f);
                });
            });
            var fails = document.querySelector('[data-pp-fails="' + handle + '"]');
            if (fails) {
                fails.innerHTML = failed.length === 0
                    ? '<span class="pp-pass">0</span>'
                    : '<span class="pp-fail">' + failed.length + "</span>";
                fails.title = failed.map(describeFail).join("\n");
            }
        });
        html.className = original;
        if (originalData !== null) {
            html.setAttribute("data-palette", originalData);
        }
    };
    var setPalette = function (handle) {
        CHV.fn.Palettes.set(handle);
        renderCurrent();
    };

    renderCurrent();
    renderMatrix();
    // Vertical nav: highlight the section in view
    var navItems = document.querySelectorAll("[data-pp-nav]");
    var setNav = function (anchor) {
        navItems.forEach(function (li) {
            li.classList.toggle("current", li.getAttribute("data-pp-nav") === anchor);
        });
    };
    var spy = function () {
        var anchor = null;
        document.querySelectorAll(".pp-section").forEach(function (section) {
            if (section.getBoundingClientRect().top <= 150) {
                anchor = section.id;
            }
        });
        setNav(anchor || (navItems[0] && navItems[0].getAttribute("data-pp-nav")));
    };
    window.addEventListener("scroll", spy, { passive: true });
    spy();
    // React to palette changes from anywhere (top bar menu, hover preview, etc.)
    new MutationObserver(function () {
        if (currentHandle() !== lastRendered) {
            renderCurrent();
        }
    }).observe(html, { attributes: true, attributeFilter: ["class"] });
    // "system" depends on prefers-color-scheme
    if (window.matchMedia) {
        window.matchMedia("(prefers-color-scheme: dark)").addEventListener("change", function () {
            renderCurrent();
            renderMatrix();
        });
    }

    $(document).on("click", "[data-pp-palette]", function (e) {
        e.preventDefault();
        setPalette($(this).attr("data-pp-palette"));
    });
    $(document).on("click", ".pp-demo-tabs .content-tabs a", function (e) {
        e.preventDefault();
        var $li = $(this).closest("li");
        $li.addClass("current").siblings().removeClass("current");
    });

    // Growls
    $(document).on("click", "[data-action=pp-growl]", function () {
        PF.fn.growl.call("This is a growl notification.");
    });
    $(document).on("click", "[data-action=pp-growl-expirable]", function () {
        PF.fn.growl.expirable("This growl expires in 3 seconds.", 3000);
    });
    $(document).on("click", "[data-action=pp-growl-long]", function () {
        PF.fn.growl.call("This is a much longer growl notification used to check wrapping, line height and how the close icon sits next to multiple lines of text in the alert background color.");
    });
    // Modals
    $(document).on("click", "[data-action=pp-modal-simple]", function () {
        PF.fn.modal.simple({
            title: "Simple modal",
            message: "<p>Information modal without buttons. Press Esc or click outside to close.</p>"
        });
    });
    $(document).on("click", "[data-action=pp-modal-confirm]", function () {
        PF.fn.modal.confirm({
            message: "Do you really want to do this? Nothing will happen, this is a preview.",
            confirm: function () {
                PF.fn.modal.close(function () {
                    PF.fn.growl.expirable("Confirmed (preview only).");
                });
                return false;
            }
        });
    });
    $(document).on("click", "[data-action=pp-modal-form]", function () {
        PF.fn.modal.call({
            type: "html",
            template: $("[data-modal=pp-modal-form-template]").html(),
            forced: true,
            confirm: function () {
                PF.fn.growl.call("Growl shown inside a modal (preview only).");
                return false;
            }
        });
    });
    // Loaders
    $(document).on("click", "[data-action=pp-loading-fullscreen]", function () {
        PF.fn.loading.fullscreen();
        setTimeout(function () {
            PF.fn.loading.destroy("fullscreen");
        }, 2000);
    });
    $(document).on("click", "[data-action=pp-loading-inline]", function () {
        var $target = $("[data-content=pp-inline-loader]");
        if ($target.children().length) {
            $target.empty();
            return;
        }
        // Spinner color is taken from body text at creation time
        PF.fn.loading.inline($target, { size: "small", message: "loading" });
    });
    $(document).on("click", "[data-action=pp-upload-box]", function () {
        $("[data-action=top-bar-upload]", "#top-bar").trigger("click");
    });
});
</script>
