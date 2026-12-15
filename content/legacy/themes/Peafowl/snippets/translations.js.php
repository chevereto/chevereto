<?php

use Chevereto\Legacy\Classes\L10n;
use function Chevereto\Legacy\G\get_base_url;

if (! defined('ACCESS') || ! ACCESS) {
    exit('This file cannot be directly accessed.');
} ?>
<script data-cfasync="false">
document.addEventListener("DOMContentLoaded", async function() {
    try {
        const translationResponse = await fetch(<?php echo json_encode(get_base_url('api/translations/' . rawurlencode(L10n::locale()))); ?>);
        if (translationResponse.ok) {
            PF.obj.l10n = await translationResponse.json();
        }
    } catch (e) {}
});
</script>
