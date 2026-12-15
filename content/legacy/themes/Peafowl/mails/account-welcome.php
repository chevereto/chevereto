<?php
use function Chevereto\Legacy\G\get_global;
use function Chevereto\Legacy\G\require_theme_file;
use function Chevereto\Legacy\G\safe_html;
use function Chevereto\Legacy\getSetting;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
}
require_theme_file('mails/header');
echo _s(
    'Hi %n, welcome to %w',
    [
        '%n' => get_global('theme_mail')['user']['name'],
        '%w' => getSetting('website_name', true)
    ]
); ?>
<br><br>
<?php echo _s('Now that your account is ready you can enjoy uploading your images, creating albums and setting the privacy of your content as well as many more cool things that you will discover.'); ?>
<br><br>
<?php echo _s('By the way, here is you very own awesome profile page: <a href="%u">%n</a>. Go ahead and customize it, its yours!.', ['%u' => get_global('theme_mail')['user']['public_url'], '%n' => get_global('theme_mail')['user']['username']]); ?>
<br><br>
<?php echo _s('Thank you for joining'); ?>,
<br>
<?php echo getSetting('website_name', true); ?>
<?php require_theme_file('mails/footer'); ?>
