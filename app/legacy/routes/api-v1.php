<?php

/*
 * This file is part of Chevereto.
 *
 * (c) Rodolfo Berrios <rodolfo@chevereto.com>
 *
 * For the full copyright and license information, please view the LICENSE
 * file that was distributed with this source code.
 */

use Chevereto\Legacy\G\Handler;
use function Chevereto\Legacy\G\redirect;

return function (Handler $handler) {
    if (! $handler::cond('api_enabled') || $handler->isRequestLevel(2)) {
        $handler->issueError(404);

        return;
    }
    redirect('/api.html');
};
