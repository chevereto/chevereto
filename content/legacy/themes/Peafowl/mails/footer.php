<?php

use Chevereto\Legacy\G\Handler;

use function Chevereto\Legacy\G\get_public_url;
use function Chevereto\Legacy\getSetting;

// @phpstan-ignore-next-line
if (!defined('ACCESS') || !ACCESS) {
    die('This file cannot be directly accessed.');
} ?>
<br><br>--<br>
<?php
echo _s(
    'This email was sent from %w %u',
    [
        '%w' => getSetting('website_name', true),
        '%u' => get_public_url()
    ]
);
?>
<?php if (Handler::cond('show_powered_by_footer')) {
    echo '<br>' .
    _s('Powered by %s', '<a href="https://chevereto.com">Chevereto</a>');
} ?>
</body>
</html>
